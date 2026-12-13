<?php

namespace Tests\Feature;

use App\Domain\Admissions\Actions\StartApplication;
use App\Domain\Finance\Actions\ReconcileApplicationPayment;
use App\Domain\Finance\Actions\StartApplicationPayment;
use App\Livewire\Public\ApplicationForm as ApplicationFormComponent;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\Application;
use App\Models\Payment;
use App\Models\ProgrammeFamily;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ApplicationPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_flutterwave_v4_webhook_verifies_and_records_the_application_fee_once(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $application = $this->makeApplicationDraft($user);
        $this->configureFlutterwave('card-webhook');
        Http::preventStrayRequests();
        Http::fake([
            'https://idp.flutterwave.com/realms/flutterwave/protocol/openid-connect/token' => Http::response([
                'access_token' => 'test-v4-access-token',
                'expires_in' => 600,
            ]),
            'https://developersandbox-api.flutterwave.com/orchestration/direct-charges' => function (ClientRequest $request) {
                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'id' => 'chg_application',
                        'status' => 'pending',
                        'reference' => $request['reference'],
                        'next_action' => [
                            'type' => 'redirect_url',
                            'redirect_url' => ['url' => 'https://checkout.example.test/application'],
                        ],
                    ],
                ]);
            },
            'https://developersandbox-api.flutterwave.com/charges/chg_application' => function (ClientRequest $request) use ($application) {
                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'id' => 'chg_application',
                        'status' => 'succeeded',
                        'amount' => '5000.00',
                        'currency' => 'NGN',
                        'reference' => $application->payments()->firstOrFail()->provider_reference,
                    ],
                ]);
            },
        ]);

        $checkout = app(StartApplicationPayment::class)->execute(
            $user,
            $application,
            $this->customerDetails(),
            $this->cardPaymentMethod(),
        );
        $payment = Payment::query()->where('application_id', $application->id)->firstOrFail();
        $body = json_encode([
            'type' => 'charge.completed',
            'data' => [
                'reference' => $payment->provider_reference,
                'id' => 'chg_application',
                'status' => 'succeeded',
            ],
        ], JSON_THROW_ON_ERROR);
        $signature = base64_encode(hash_hmac('sha256', $body, 'test-webhook-secret', true));

        $this->call('POST', route('webhooks.flutterwave'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_FLUTTERWAVE_SIGNATURE' => $signature,
        ], $body)->assertOk()->assertJson(['status' => 'successful']);

        $this->call('POST', route('webhooks.flutterwave'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_FLUTTERWAVE_SIGNATURE' => $signature,
        ], $body)->assertOk()->assertJson(['status' => 'successful']);

        $application->refresh();
        $payment->refresh();
        $this->assertSame('https://checkout.example.test/application', $checkout['checkout_url']);
        $this->assertSame('successful', $payment->status);
        $this->assertSame('NGN', $payment->currency);
        $this->assertSame('5000.00', $payment->amount);
        $this->assertNull($payment->student_enrolment_id);
        $this->assertSame('In Progress', $application->status);
        $this->assertNotNull($application->paid_at);
        $this->assertDatabaseCount('payment_allocations', 0);
        Http::assertSent(fn (ClientRequest $request): bool => str_ends_with(
            $request->url(),
            '/orchestration/direct-charges',
        ) && $request['payment_method']['type'] === 'card'
            && $request['amount'] === 5000
            && isset($request['payment_method']['card']['encrypted_card_number'])
            && $request['currency'] === 'NGN');
        Http::assertSentCount(3);
    }

    public function test_virtual_account_payment_instructions_remain_pending_until_verified(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $application = $this->makeApplicationDraft($user);
        $this->configureFlutterwave('bank-transfer');
        Http::preventStrayRequests();
        Http::fake([
            'https://idp.flutterwave.com/realms/flutterwave/protocol/openid-connect/token' => Http::response([
                'access_token' => 'test-v4-access-token',
                'expires_in' => 600,
            ]),
            'https://developersandbox-api.flutterwave.com/orchestration/direct-charges' => function (ClientRequest $request) {
                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'id' => 'chg_bank_transfer',
                        'status' => 'pending',
                        'reference' => $request['reference'],
                        'next_action' => [
                            'type' => 'payment_instruction',
                            'payment_instruction' => [
                                'note' => 'Transfer the exact amount.',
                                'account_number' => '0123456789',
                                'account_bank_name' => 'Flutterwave MFB',
                                'expires_at' => '2026-12-31T12:00:00Z',
                            ],
                        ],
                    ],
                ]);
            },
            'https://developersandbox-api.flutterwave.com/charges/chg_bank_transfer' => function () use ($application) {
                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'id' => 'chg_bank_transfer',
                        'status' => 'pending',
                        'amount' => '5000.00',
                        'currency' => 'NGN',
                        'reference' => $application->payments()->firstOrFail()->provider_reference,
                    ],
                ]);
            },
        ]);

        $checkout = app(StartApplicationPayment::class)->execute(
            $user,
            $application,
            $this->customerDetails(),
            ['type' => 'bank_transfer'],
        );
        $payment = Payment::query()->where('application_id', $application->id)->firstOrFail();
        $reconciled = app(ReconcileApplicationPayment::class)->execute($payment, 'chg_bank_transfer');

        $this->assertNull($checkout['checkout_url']);
        $this->assertSame('payment_instruction', $checkout['next_action']['type']);
        $this->assertSame('0123456789', $checkout['next_action']['payment_instruction']['account_number']);
        $this->assertSame('pending', $reconciled->status);
        $this->assertSame('Awaiting Payment', $application->refresh()->status);
        $this->assertSame(
            $payment->refresh()->provider_reference,
            $payment->provider_metadata['verification_reference'],
        );
        Http::assertSent(fn (ClientRequest $request): bool => str_ends_with(
            $request->url(),
            '/orchestration/direct-charges',
        ) && $request['payment_method']['type'] === 'bank_transfer'
            && $request['amount'] === 5000
            && $request['reference'] === $payment->provider_reference);
        Http::assertSentCount(3);
    }

    public function test_candidate_starts_card_payment_from_the_application_form_using_encrypted_fields(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $application = $this->makeApplicationDraft($user);
        $this->configureFlutterwave('livewire-card');
        Http::preventStrayRequests();
        Http::fake([
            'https://idp.flutterwave.com/realms/flutterwave/protocol/openid-connect/token' => Http::response([
                'access_token' => 'test-v4-access-token',
                'expires_in' => 600,
            ]),
            'https://developersandbox-api.flutterwave.com/orchestration/direct-charges' => function (ClientRequest $request) {
                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'id' => 'chg_livewire',
                        'status' => 'pending',
                        'reference' => $request['reference'],
                        'next_action' => [],
                    ],
                ]);
            },
        ]);
        $this->actingAs($user);

        Livewire::test(ApplicationFormComponent::class)
            ->assertDontSee('Billing details')
            ->set('programmeFamilyId', $application->programme_family_id)
            ->set('programmeId', $application->admission_programme_id)
            ->set('academicSessionId', $application->academic_session_id)
            ->call('proceedToPayment')
            ->assertSet('paymentDetailsStep', true)
            ->assertSee('Billing details')
            ->set('billing.first_name', 'Test')
            ->set('billing.last_name', 'Applicant')
            ->set('billing.phone_number', '8012345678')
            ->set('encryptedCard', $this->cardPaymentMethod()['card'])
            ->call('start')
            ->assertHasNoErrors()
            ->assertSet('paymentMessage', 'Your payment is awaiting Flutterwave confirmation.')
            ->assertSee('Pay application fee with Flutterwave');

        $this->assertDatabaseCount('payments', 1);
        Http::assertSent(fn (ClientRequest $request): bool => str_ends_with(
            $request->url(),
            '/orchestration/direct-charges',
        ) && $request['payment_method']['card']['encrypted_card_number'] === 'Y2FyZA=='
            && ! isset($request['payment_method']['card']['number']));
    }

    public function test_hosted_checkout_redirects_to_flutterwave_and_accepts_the_v3_callback_reference(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $application = $this->makeApplicationDraft($user);
        config([
            'services.flutterwave.checkout_mode' => 'hosted',
            'services.flutterwave.secret' => 'test-v3-secret',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.flutterwave.com/v3/payments' => function (ClientRequest $request) {
                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'link' => 'https://checkout.flutterwave.test/hosted',
                        'tx_ref' => $request['tx_ref'],
                    ],
                ]);
            },
        ]);

        $checkout = app(StartApplicationPayment::class)->execute(
            $user,
            $application,
            $this->customerDetails(),
            ['type' => 'hosted'],
        );

        $this->assertSame('https://checkout.flutterwave.test/hosted', $checkout['checkout_url']);
        $this->assertSame('pending', $checkout['status']);
        $this->assertSame($checkout['reference'], $checkout['verification_reference'] ?? null);
        Http::assertSent(fn (ClientRequest $request): bool => str_ends_with(
            $request->url(),
            '/v3/payments',
        ) && $request['tx_ref'] === $checkout['reference']
            && $request['amount'] === '5000.00');
    }

    public function test_payment_amount_mismatch_does_not_unlock_the_application_form(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $application = $this->makeApplicationDraft($user);
        $this->configureFlutterwave('amount-mismatch');
        $providerReference = null;
        Http::preventStrayRequests();
        Http::fake([
            'https://idp.flutterwave.com/realms/flutterwave/protocol/openid-connect/token' => Http::response([
                'access_token' => 'test-v4-access-token',
                'expires_in' => 600,
            ]),
            'https://developersandbox-api.flutterwave.com/orchestration/direct-charges' => function (ClientRequest $request) use (&$providerReference) {
                $providerReference = $request['reference'];

                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'id' => 'chg_mismatch',
                        'status' => 'pending',
                        'reference' => $request['reference'],
                        'next_action' => [],
                    ],
                ]);
            },
            'https://developersandbox-api.flutterwave.com/charges/chg_mismatch' => function () use (&$providerReference) {
                return Http::response([
                    'status' => 'success',
                    'data' => [
                        'id' => 'chg_mismatch',
                        'status' => 'succeeded',
                        'amount' => '4999.00',
                        'currency' => 'NGN',
                        'reference' => $providerReference,
                    ],
                ]);
            },
        ]);

        $checkout = app(StartApplicationPayment::class)->execute(
            $user,
            $application,
            $this->customerDetails(),
            $this->cardPaymentMethod(),
        );
        $payment = Payment::query()->where('application_id', $application->id)->firstOrFail();

        $this->actingAs($user)
            ->from(route('admissions.applications'))
            ->get(route('admissions.application-payments.return', [
                'payment' => $payment,
                'transaction_id' => $checkout['transaction_id'],
            ]))
            ->assertRedirect(route('admissions.applications'))
            ->assertSessionHasErrors('payment');

        $this->assertSame('pending', $payment->refresh()->status);
        $this->assertSame('Awaiting Payment', $application->refresh()->status);
    }

    public function test_mobile_money_is_rejected_for_ngn_before_creating_a_payment(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $application = $this->makeApplicationDraft($user);
        $this->configureFlutterwave('unsupported-method');
        Http::preventStrayRequests();

        try {
            app(StartApplicationPayment::class)->execute(
                $user,
                $application,
                $this->customerDetails(),
                [
                    'type' => 'mobile_money',
                    'mobile_money' => [
                        'country_code' => '234',
                        'network' => 'MTN',
                        'phone_number' => '8012345678',
                    ],
                ],
            );
            $this->fail('Mobile money must not be offered for NGN.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('paymentMethod', $exception->errors());
        }

        $this->assertDatabaseCount('payments', 0);
    }

    private function configureFlutterwave(string $suffix): void
    {
        config([
            'services.flutterwave.client_id' => 'test-client-'.$suffix,
            'services.flutterwave.client_secret' => 'test-client-secret',
            'services.flutterwave.encryption_key' => base64_encode(str_repeat('a', 32)),
            'services.flutterwave.api_base_url' => 'https://developersandbox-api.flutterwave.com',
            'services.flutterwave.token_url' => 'https://idp.flutterwave.com/realms/flutterwave/protocol/openid-connect/token',
            'services.flutterwave.webhook_secret' => 'test-webhook-secret',
            'services.flutterwave.checkout_mode' => 'v4',
            'services.flutterwave.secret' => 'test-v3-secret',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function customerDetails(): array
    {
        return [
            'name' => [
                'first' => 'Test',
                'middle' => '',
                'last' => 'Applicant',
            ],
            'address' => [
                'line1' => '1 Example Road',
                'city' => 'Lagos',
                'state' => 'Lagos',
                'postal_code' => '100001',
                'country' => 'NG',
            ],
            'phone' => [
                'country_code' => '234',
                'number' => '8012345678',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cardPaymentMethod(): array
    {
        return [
            'type' => 'card',
            'card' => [
                'nonce' => 'aBcDeFgHiJkL',
                'encrypted_card_number' => 'Y2FyZA==',
                'encrypted_expiry_month' => 'MDE=',
                'encrypted_expiry_year' => 'Mjc=',
                'encrypted_cvv' => 'MTIz',
            ],
        ];
    }

    private function makeApplicationDraft(User $user): Application
    {
        $family = ProgrammeFamily::factory()->create([
            'application_fee' => '5000.00',
            'fee_currency' => 'NGN',
        ]);
        $programme = AdmissionProgramme::query()->create([
            'name' => 'Computer Studies',
            'code' => 'CS-APP',
            'programme_family_id' => $family->id,
            'status' => 'active',
        ]);
        $session = AcademicSession::query()->create([
            'name' => '2026/2027',
            'code' => 'APP-2026-27',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-07-31',
            'is_current' => true,
            'status' => 'active',
        ]);

        return app(StartApplication::class)->execute(
            $user,
            $family->id,
            $programme->id,
            $session->id,
        );
    }
}
