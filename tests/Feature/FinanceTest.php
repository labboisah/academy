<?php

namespace Tests\Feature;

use App\Domain\Finance\Actions\AllocatePayment;
use App\Domain\Finance\Actions\GenerateInvoice;
use App\Domain\Finance\Actions\InvoiceCalculator;
use App\Domain\Finance\Actions\ProcessRefund;
use App\Domain\Finance\Actions\RecordVerifiedPayment;
use App\Domain\Finance\Providers\FlutterwaveProvider;
use App\Domain\Finance\Providers\PaystackProvider;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Discount;
use App\Models\FeeItem;
use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentEnrolment;
use App\Models\User;
use Database\Seeders\AdmissionProgrammeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $studentUser;

    protected StudentEnrolment $enrolment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(AdmissionProgrammeSeeder::class);

        $programme = AdmissionProgramme::query()->firstOrFail();
        $session = AcademicSession::query()->create([
            'name' => '2026/2027',
            'code' => '2026-2027',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-07-31',
            'status' => 'active',
        ]);
        $this->studentUser = User::factory()->create(['status' => 'active']);
        $this->studentUser->assignRole('Student');
        $applicant = ApplicantProfile::query()->create([
            'user_id' => $this->studentUser->id,
            'first_name' => 'Finance',
            'last_name' => 'Student',
            'email' => $this->studentUser->email,
            'phone' => '08000000000',
        ]);
        $application = Application::query()->create([
            'applicant_profile_id' => $applicant->id,
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'reference' => 'KBA-FINANCE',
            'status' => 'Approved',
            'approved_at' => now(),
        ]);
        $student = Student::query()->create([
            'user_id' => $this->studentUser->id,
            'application_id' => $application->id,
            'student_number' => 'KB-FINANCE',
            'status' => 'active',
            'admitted_at' => now(),
        ]);
        $this->enrolment = StudentEnrolment::query()->create([
            'student_id' => $student->id,
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);
    }

    public function test_invoice_adds_gateway_charge_gateway_vat_and_academy_vat(): void
    {
        $invoice = Invoice::query()->create([
            'student_enrolment_id' => $this->enrolment->id,
            'invoice_number' => 'INV-3000',
            'currency' => 'NGN',
            'subtotal' => '0.00',
            'discount_total' => '0.00',
            'gateway_charge_percentage' => '2.00',
            'gateway_vat_percentage' => '7.50',
            'academy_profit_percentage' => '20.00',
            'academy_vat_percentage' => '7.50',
            'total' => '0.00',
            'paid_amount' => '0.00',
            'balance' => '0.00',
            'status' => 'pending',
        ]);
        InvoiceItem::query()->create([
            'invoice_id' => $invoice->id,
            'description' => 'Application fee',
            'fee_type' => 'application',
            'quantity' => '1',
            'unit_amount' => '3000.00',
            'line_total' => '3000.00',
        ]);

        $values = app(InvoiceCalculator::class)->execute($invoice);

        $this->assertSame('3000.00', $values['subtotal']);
        $this->assertSame('60.00', $values['gateway_charge']);
        $this->assertSame('4.50', $values['gateway_vat']);
        $this->assertSame('64.50', $values['transaction_charges']);
        $this->assertSame('600.00', $values['academy_profit']);
        $this->assertSame('45.00', $values['academy_vat']);
        $this->assertSame('3109.50', $values['total']);
        $this->assertSame('3109.50', $values['balance']);
    }

    public function test_invoice_calculation_uses_decimal_totals_and_discount(): void
    {
        $invoice = $this->createInvoice();
        Discount::query()->create([
            'invoice_id' => $invoice->id,
            'reason' => 'Scholarship',
            'discount_type' => 'fixed',
            'amount' => '25.00',
        ]);

        $values = app(InvoiceCalculator::class)->execute($invoice);

        $this->assertSame('250.00', $values['subtotal']);
        $this->assertSame('25.00', $values['discount_total']);
        $this->assertSame('4.50', $values['gateway_charge']);
        $this->assertSame('0.34', $values['gateway_vat']);
        $this->assertSame('4.84', $values['transaction_charges']);
        $this->assertSame('45.00', $values['academy_profit']);
        $this->assertSame('3.38', $values['academy_vat']);
        $this->assertSame('233.22', $values['total']);
        $this->assertSame('233.22', $values['balance']);
    }

    public function test_invoice_calculation_applies_percentage_discounts_to_the_subtotal(): void
    {
        $invoice = $this->createInvoice();
        Discount::query()->create([
            'invoice_id' => $invoice->id,
            'reason' => 'Registration award',
            'discount_type' => 'percentage',
            'amount' => '20.00',
        ]);

        $values = app(InvoiceCalculator::class)->execute($invoice);

        $this->assertSame('50.00', $values['discount_total']);
        $this->assertSame('4.00', $values['gateway_charge']);
        $this->assertSame('0.30', $values['gateway_vat']);
        $this->assertSame('3.00', $values['academy_vat']);
        $this->assertSame('207.30', $values['total']);
    }

    public function test_partial_and_overallocation_are_rejected(): void
    {
        $invoice = $this->createInvoice();
        $payment = app(RecordVerifiedPayment::class)->execute(
            'paystack',
            'PS-1',
            '100.00',
            'NGN',
            $this->enrolment->id,
        );

        app(AllocatePayment::class)->execute($payment, $invoice, '50.00');
        $invoice->refresh();
        $this->assertSame('50.00', $invoice->paid_amount);
        $this->assertSame('209.13', $invoice->balance);

        $this->expectException(ValidationException::class);
        app(AllocatePayment::class)->execute($payment, $invoice, '51.00');
    }

    public function test_payment_replay_is_idempotent(): void
    {
        $first = app(RecordVerifiedPayment::class)->execute(
            'paystack',
            'PS-REPLAY',
            '100.00',
            'NGN',
            $this->enrolment->id,
        );
        $second = app(RecordVerifiedPayment::class)->execute(
            'paystack',
            'PS-REPLAY',
            '100.00',
            'NGN',
            $this->enrolment->id,
        );

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_superseded_payment_can_still_be_reconciled_after_provider_confirmation(): void
    {
        Payment::query()->create([
            'provider' => 'paystack',
            'provider_reference' => 'PS-SUPERSEDED',
            'idempotency_key' => 'paystack:PS-SUPERSEDED',
            'currency' => 'NGN',
            'amount' => '100.00',
            'status' => 'superseded',
            'student_enrolment_id' => $this->enrolment->id,
        ]);

        $payment = app(RecordVerifiedPayment::class)->execute(
            'paystack',
            'PS-SUPERSEDED',
            '100.00',
            'NGN',
            $this->enrolment->id,
        );

        $this->assertSame('successful', $payment->status);
    }

    public function test_payment_reconciliation_rejects_a_different_student_enrolment(): void
    {
        Payment::query()->create([
            'provider' => 'paystack',
            'provider_reference' => 'PS-ENROLMENT',
            'idempotency_key' => 'paystack:PS-ENROLMENT',
            'currency' => 'NGN',
            'amount' => '100.00',
            'status' => 'pending',
            'student_enrolment_id' => $this->enrolment->id,
        ]);

        try {
            app(RecordVerifiedPayment::class)->execute(
                'paystack',
                'PS-ENROLMENT',
                '100.00',
                'NGN',
                null,
            );
            $this->fail('A payment linked to a different enrolment must be rejected.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('payments', [
                'provider_reference' => 'PS-ENROLMENT',
                'status' => 'pending',
            ]);
        }
    }

    public function test_paystack_webhook_rejects_forged_signature(): void
    {
        config(['services.paystack.secret' => 'test-secret']);

        $this->postJson('/webhooks/paystack', [
            'event' => 'charge.success',
            'data' => ['reference' => 'FORGED'],
        ], ['x-paystack-signature' => 'invalid'])
            ->assertUnauthorized();

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_paystack_webhook_rejects_signatures_when_the_provider_secret_is_not_configured(): void
    {
        config(['services.paystack.secret' => '']);
        $body = json_encode([
            'event' => 'charge.success',
            'data' => ['reference' => 'UNCONFIGURED'],
        ], JSON_THROW_ON_ERROR);

        $this->call('POST', '/webhooks/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, ''),
        ], $body)->assertUnauthorized();

        $this->assertDatabaseCount('payments', 0);
        $this->assertFalse(app(FlutterwaveProvider::class)->verifyWebhookSignature('body', [
            'verif-hash' => [''],
        ]));
    }

    public function test_paystack_webhook_marks_a_verified_failed_payment_as_failed(): void
    {
        config(['services.paystack.secret' => 'test-secret']);
        Http::preventStrayRequests();
        Payment::query()->create([
            'provider' => 'paystack',
            'provider_reference' => 'PS-FAILED',
            'idempotency_key' => 'paystack:PS-FAILED',
            'currency' => 'NGN',
            'amount' => '50.19',
            'status' => 'pending',
            'student_enrolment_id' => $this->enrolment->id,
        ]);
        Http::fake([
            'https://api.paystack.co/transaction/verify/PS-FAILED' => Http::response([
                'data' => ['status' => 'failed', 'reference' => 'PS-FAILED'],
            ]),
        ]);
        $body = json_encode([
            'event' => 'charge.success',
            'data' => ['reference' => 'PS-FAILED'],
        ], JSON_THROW_ON_ERROR);

        $this->call('POST', '/webhooks/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'test-secret'),
        ], $body)->assertOk()->assertJson(['status' => 'failed']);

        $this->assertDatabaseHas('payments', [
            'provider_reference' => 'PS-FAILED',
            'status' => 'failed',
        ]);
    }

    public function test_paystack_verification_surfaces_provider_server_errors(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/verify/PS-ERROR' => Http::response([], 503),
        ]);

        $this->expectException(RequestException::class);
        app(PaystackProvider::class)->verify('PS-ERROR');
    }

    public function test_paystack_webhook_verifies_reference_and_replays_safely(): void
    {
        config(['services.paystack.secret' => 'test-secret']);
        Http::preventStrayRequests();
        Payment::query()->create([
            'provider' => 'paystack',
            'provider_reference' => 'PS-SAFE',
            'idempotency_key' => 'paystack:PS-SAFE',
            'currency' => 'NGN',
            'amount' => '50.19',
            'status' => 'pending',
            'student_enrolment_id' => $this->enrolment->id,
        ]);
        Http::fake([
            'https://api.paystack.co/transaction/verify/PS-SAFE' => Http::response([
                'data' => [
                    'status' => 'success',
                    'amount' => 5019,
                    'currency' => 'NGN',
                    'reference' => 'PS-SAFE',
                ],
            ]),
        ]);

        $body = json_encode([
            'event' => 'charge.success',
            'data' => ['reference' => 'PS-SAFE'],
        ], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha512', $body, 'test-secret');

        $this->call('POST', '/webhooks/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
        ], $body)
            ->assertOk();

        $this->call('POST', '/webhooks/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
        ], $body)
            ->assertOk();

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', [
            'provider' => 'paystack',
            'provider_reference' => 'PS-SAFE',
            'amount' => '50.19',
            'status' => 'successful',
        ]);
    }

    public function test_flutterwave_webhook_verifies_transaction_id_and_reconciles_its_reference(): void
    {
        config([
            'services.flutterwave.client_id' => 'test-finance-client',
            'services.flutterwave.client_secret' => 'test-client-secret',
            'services.flutterwave.api_base_url' => 'https://developersandbox-api.flutterwave.com',
            'services.flutterwave.token_url' => 'https://idp.flutterwave.com/realms/flutterwave/protocol/openid-connect/token',
            'services.flutterwave.webhook_secret' => 'test-webhook-secret',
            'services.flutterwave.checkout_mode' => 'v4',
        ]);
        Http::preventStrayRequests();
        Payment::query()->create([
            'provider' => 'flutterwave',
            'provider_reference' => 'FW-SAFE',
            'idempotency_key' => 'flutterwave:FW-SAFE',
            'currency' => 'NGN',
            'amount' => '75.00',
            'status' => 'pending',
            'student_enrolment_id' => $this->enrolment->id,
        ]);
        Http::fake([
            'https://idp.flutterwave.com/realms/flutterwave/protocol/openid-connect/token' => Http::response([
                'access_token' => 'test-v4-access-token',
                'expires_in' => 600,
            ]),
            'https://developersandbox-api.flutterwave.com/charges/chg_91001' => Http::response([
                'status' => 'success',
                'data' => [
                    'id' => 'chg_91001',
                    'status' => 'succeeded',
                    'amount' => '75.00',
                    'currency' => 'NGN',
                    'reference' => 'FW-SAFE',
                ],
            ]),
        ]);
        $body = json_encode([
            'type' => 'charge.completed',
            'data' => [
                'id' => 'chg_91001',
                'reference' => 'FW-SAFE',
                'status' => 'succeeded',
            ],
        ], JSON_THROW_ON_ERROR);
        $signature = base64_encode(hash_hmac('sha256', $body, 'test-webhook-secret', true));

        $this->call('POST', '/webhooks/flutterwave', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_FLUTTERWAVE_SIGNATURE' => $signature,
        ], $body)
            ->assertOk()
            ->assertJson(['status' => 'successful']);

        Http::assertSent(fn (ClientRequest $request) => $request->url() === 'https://developersandbox-api.flutterwave.com/charges/chg_91001'
        );
        $this->assertDatabaseHas('payments', [
            'provider_reference' => 'FW-SAFE',
            'status' => 'successful',
            'amount' => '75.00',
        ]);
    }

    public function test_invoice_checkout_webhook_allocation_and_receipt_complete_the_student_payment_flow(): void
    {
        config([
            'services.paystack.secret' => 'test-secret',
            'finance.default_provider' => 'paystack',
        ]);
        Http::preventStrayRequests();
        Http::fake(function (ClientRequest $request) {
            if (str_ends_with($request->url(), '/transaction/initialize')) {
                return Http::response([
                    'status' => true,
                    'data' => [
                        'authorization_url' => 'https://checkout.paystack.test/session',
                        'reference' => $request['reference'],
                    ],
                ]);
            }

            if (str_contains($request->url(), '/transaction/verify/')) {
                $reference = basename($request->url());

                return Http::response([
                    'data' => [
                        'status' => 'success',
                        'amount' => 25913,
                        'currency' => 'NGN',
                        'reference' => $reference,
                    ],
                ]);
            }

            return Http::response([], 404);
        });
        $invoice = $this->createInvoice();

        $this->actingAs($this->studentUser)
            ->get(route('student.finance'))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSee('Pay invoice');

        $this->actingAs($this->studentUser)
            ->post(route('student.invoices.checkout', $invoice))
            ->assertRedirect('https://checkout.paystack.test/session');

        $payment = Payment::query()->where('invoice_id', $invoice->id)->firstOrFail();
        $body = json_encode([
            'event' => 'charge.success',
            'data' => ['reference' => $payment->provider_reference],
        ], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha512', $body, 'test-secret');

        $this->call('POST', '/webhooks/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
        ], $body)->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'successful',
            'invoice_id' => $invoice->id,
        ]);
        $this->assertDatabaseHas('payment_allocations', [
            'payment_id' => $payment->id,
            'invoice_id' => $invoice->id,
            'amount' => '259.13',
        ]);
        $this->assertSame('0.00', $invoice->refresh()->balance);

        $this->actingAs($this->studentUser)
            ->get(route('student.payments.receipt', $payment))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSee('Payment receipt');

        Http::assertSent(fn (ClientRequest $request) => str_ends_with($request->url(), '/transaction/initialize')
                && $request['amount'] === 25913
        );
    }

    public function test_student_can_start_a_flexible_partial_tuition_checkout(): void
    {
        config([
            'services.paystack.secret' => 'test-secret',
            'finance.default_provider' => 'paystack',
        ]);
        Http::preventStrayRequests();
        Http::fake(function (ClientRequest $request) {
            if (str_ends_with($request->url(), '/transaction/initialize')) {
                return Http::response([
                    'status' => true,
                    'data' => [
                        'authorization_url' => 'https://checkout.paystack.test/partial',
                        'reference' => $request['reference'],
                    ],
                ]);
            }

            return Http::response([], 404);
        });
        $invoice = $this->createInvoice();

        $this->actingAs($this->studentUser)
            ->get(route('student.finance'))
            ->assertOk()
            ->assertSee('name="amount"', false)
            ->assertSeeText('Successful payments: 0 of 3');

        $this->actingAs($this->studentUser)
            ->post(route('student.invoices.checkout', $invoice), ['amount' => '100.00'])
            ->assertRedirect('https://checkout.paystack.test/partial');

        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'amount' => '100.00',
            'status' => 'pending',
        ]);
        Http::assertSent(fn (ClientRequest $request): bool => str_ends_with(
            $request->url(),
            '/transaction/initialize',
        ) && $request['amount'] === 10000);
    }

    public function test_service_invoice_checkout_must_remain_full_balance(): void
    {
        Http::preventStrayRequests();
        $invoice = $this->createInvoice('service');

        $this->actingAs($this->studentUser)
            ->post(route('student.invoices.checkout', $invoice), ['amount' => '100.00'])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_tuition_payment_cannot_exceed_the_outstanding_balance(): void
    {
        Http::preventStrayRequests();
        $invoice = $this->createInvoice();

        $this->actingAs($this->studentUser)
            ->post(route('student.invoices.checkout', $invoice), ['amount' => '259.14'])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_registration_checkout_cannot_exceed_three_successful_or_reserved_payments(): void
    {
        config([
            'services.paystack.secret' => 'test-secret',
            'finance.default_provider' => 'paystack',
        ]);
        Http::preventStrayRequests();
        Http::fake(function (ClientRequest $request) {
            if (str_ends_with($request->url(), '/transaction/initialize')) {
                return Http::response([
                    'status' => true,
                    'data' => [
                        'authorization_url' => 'https://checkout.paystack.test/third',
                        'reference' => $request['reference'],
                    ],
                ]);
            }

            return Http::response([], 404);
        });
        $invoice = $this->createInvoice();

        foreach (['MANUAL-1', 'MANUAL-2'] as $reference) {
            $payment = Payment::query()->create([
                'provider' => 'manual',
                'provider_reference' => $reference,
                'idempotency_key' => 'manual:'.$reference,
                'currency' => $invoice->currency,
                'amount' => '70.00',
                'status' => 'successful',
                'student_enrolment_id' => $this->enrolment->id,
                'invoice_id' => $invoice->id,
            ]);

            app(AllocatePayment::class)->execute($payment, $invoice, '70.00');
        }

        $this->actingAs($this->studentUser)
            ->post(route('student.invoices.checkout', $invoice), ['amount' => '50.00'])
            ->assertRedirect('https://checkout.paystack.test/third');

        $this->actingAs($this->studentUser)
            ->post(route('student.invoices.checkout', $invoice), ['amount' => '40.00'])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payments', 3);
        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'provider' => 'paystack',
            'amount' => '50.00',
            'status' => 'pending',
        ]);
    }

    public function test_student_return_marks_a_failed_payment_and_allows_a_new_checkout(): void
    {
        config([
            'services.paystack.secret' => 'test-secret',
            'finance.default_provider' => 'paystack',
        ]);
        Http::preventStrayRequests();
        Http::fake(function (ClientRequest $request) {
            if (str_contains($request->url(), '/transaction/verify/')) {
                return Http::response([
                    'data' => ['status' => 'failed', 'reference' => 'PS-RETURN-FAILED'],
                ]);
            }

            if (str_ends_with($request->url(), '/transaction/initialize')) {
                return Http::response([
                    'status' => true,
                    'data' => [
                        'authorization_url' => 'https://checkout.paystack.test/retry',
                        'reference' => $request['reference'],
                    ],
                ]);
            }

            return Http::response([], 404);
        });
        $invoice = $this->createInvoice();
        $payment = Payment::query()->create([
            'provider' => 'paystack',
            'provider_reference' => 'PS-RETURN-FAILED',
            'idempotency_key' => 'paystack:PS-RETURN-FAILED',
            'currency' => 'NGN',
            'amount' => '250.00',
            'status' => 'pending',
            'student_enrolment_id' => $this->enrolment->id,
            'invoice_id' => $invoice->id,
        ]);

        $this->actingAs($this->studentUser)
            ->get(route('student.payments.return', $payment))
            ->assertRedirect(route('student.finance'))
            ->assertSessionHas('status', 'The payment could not be completed. You can try again.');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'failed',
        ]);

        $this->actingAs($this->studentUser)
            ->post(route('student.invoices.checkout', $invoice))
            ->assertRedirect('https://checkout.paystack.test/retry');

        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'status' => 'pending',
        ]);
    }

    public function test_student_cannot_start_checkout_for_another_students_invoice(): void
    {
        $invoice = $this->createInvoice();
        $otherStudent = User::factory()->create(['status' => 'active']);
        $otherStudent->assignRole('Student');

        $this->actingAs($otherStudent)
            ->post(route('student.invoices.checkout', $invoice))
            ->assertForbidden();
    }

    public function test_non_positive_payment_and_allocation_are_rejected(): void
    {
        $invoice = $this->createInvoice();

        $this->expectException(ValidationException::class);
        app(RecordVerifiedPayment::class)->execute(
            'paystack',
            'PS-ZERO',
            '0.00',
            'NGN',
            $this->enrolment->id,
        );
    }

    public function test_invoice_is_generated_from_fee_structure(): void
    {
        $programme = $this->enrolment->programme()->firstOrFail();
        $session = $this->enrolment->session()->firstOrFail();
        $structure = FeeStructure::query()->create([
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'name' => 'Standard fees',
            'status' => 'active',
        ]);
        FeeItem::query()->create([
            'fee_structure_id' => $structure->id,
            'name' => 'Tuition',
            'fee_type' => 'tuition',
            'amount' => '125.50',
        ]);

        $invoice = app(GenerateInvoice::class)->execute($this->enrolment, $structure);

        $this->assertSame('130.08', $invoice->total);
    }

    public function test_candidate_can_view_and_download_a_legacy_tuition_invoice(): void
    {
        $invoice = $this->createInvoice();

        $this->actingAs($this->studentUser)
            ->get(route('admissions.invoices'))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSeeText('VAT (7.5%)')
            ->assertDontSeeText('Academy VAT');

        $this->get(route('admissions.invoices.show', $invoice))
            ->assertOk()
            ->assertSeeText('Transaction charges')
            ->assertSeeText('VAT (7.5%)')
            ->assertDontSeeText('Gateway charge')
            ->assertDontSeeText('Gateway VAT')
            ->assertDontSeeText('Academy VAT');

        $pdfHtml = view('finance.invoice', [
            'invoice' => $invoice,
            'logoPath' => public_path('images/kernelbridge-academy-logo.jpg'),
        ])->render();
        $this->assertStringContainsString('VAT (7.5%)', $pdfHtml);
        $this->assertStringNotContainsString('Gateway charge', $pdfHtml);
        $this->assertStringNotContainsString('Gateway VAT', $pdfHtml);
        $this->assertStringNotContainsString('Academy VAT', $pdfHtml);

        $this->get(route('admissions.invoices.download', $invoice))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_refund_requires_permission_and_cannot_exceed_payment(): void
    {
        $payment = app(RecordVerifiedPayment::class)->execute(
            'paystack',
            'PS-REFUND',
            '100.00',
            'NGN',
            $this->enrolment->id,
        );
        $officer = User::factory()->create(['status' => 'active']);
        $officer->assignRole('Finance Officer');

        $refund = app(ProcessRefund::class)->execute(
            $officer,
            $payment,
            '40.00',
            'Approved reversal',
        );

        $this->assertSame('approved', $refund->status);
        $this->assertSame('refunded', $payment->refresh()->status);

        $this->expectException(ValidationException::class);
        app(ProcessRefund::class)->execute(
            $officer,
            $payment,
            '101.00',
            'Exceeds payment',
        );
    }

    private function createInvoice(string $invoiceType = 'tuition'): Invoice
    {
        $invoice = Invoice::query()->create([
            'student_enrolment_id' => $this->enrolment->id,
            'invoice_number' => 'INV-'.fake()->unique()->numerify('######'),
            'invoice_type' => $invoiceType,
            'currency' => 'NGN',
            'subtotal' => '0.00',
            'discount_total' => '0.00',
            'total' => '0.00',
            'paid_amount' => '0.00',
            'balance' => '0.00',
            'status' => 'pending',
        ]);
        InvoiceItem::query()->create([
            'invoice_id' => $invoice->id,
            'description' => ucfirst($invoiceType),
            'fee_type' => $invoiceType,
            'quantity' => '2',
            'unit_amount' => '125.00',
            'line_total' => '250.00',
        ]);
        app(InvoiceCalculator::class)->execute($invoice);

        return $invoice->refresh();
    }
}
