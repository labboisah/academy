<?php

namespace Tests\Feature;

use App\Livewire\Admin\InvoiceManagement;
use App\Livewire\Admin\PaymentManagement;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\Student;
use App\Models\StudentEnrolment;
use App\Models\User;
use Database\Seeders\AdmissionProgrammeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminFinanceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_officer_can_view_all_payments_and_record_a_manual_payment(): void
    {
        $enrolment = $this->createEnrolment();
        $invoice = $this->createInvoice($enrolment);
        Payment::query()->create([
            'provider' => 'paystack',
            'provider_reference' => 'PAY-PENDING',
            'idempotency_key' => 'paystack:PAY-PENDING',
            'currency' => 'NGN',
            'amount' => '259.13',
            'status' => 'pending',
            'student_enrolment_id' => $enrolment->id,
            'invoice_id' => $invoice->id,
        ]);
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(PaymentManagement::class)
            ->assertSeeText('PAY-PENDING')
            ->set('invoiceSearch', $invoice->invoice_number)
            ->assertSeeText($invoice->invoice_number)
            ->set('invoiceId', $invoice->id)
            ->set('amount', '100.00')
            ->set('method', 'cash')
            ->set('reference', 'RECEIPT-100')
            ->set('receivedAt', now()->toDateString())
            ->set('notes', 'Cash received at reception')
            ->call('recordManualPayment')
            ->assertHasNoErrors()
            ->set('invoiceId', $invoice->id)
            ->set('amount', '50.00')
            ->set('method', 'cash')
            ->set('reference', 'RECEIPT-100')
            ->set('receivedAt', now()->toDateString())
            ->call('recordManualPayment')
            ->assertHasErrors('reference');

        $this->assertDatabaseHas('payments', [
            'provider' => 'manual',
            'provider_reference' => 'RECEIPT-100',
            'invoice_id' => $invoice->id,
            'amount' => '100.00',
            'status' => 'successful',
        ]);
        $this->assertDatabaseHas('payment_allocations', [
            'invoice_id' => $invoice->id,
            'amount' => '100.00',
        ]);
        $this->assertDatabaseHas('activity_audit_logs', [
            'actor_id' => $financeOfficer->id,
            'action' => 'manual_payment.recorded',
        ]);
        $this->assertSame('100.00', $invoice->refresh()->paid_amount);
        $this->assertSame('159.13', $invoice->balance);
        $this->get(route('admin.finance.payments'))->assertOk()->assertSeeText('Payment register');
    }

    public function test_manual_payment_cannot_exceed_the_calculated_invoice_balance(): void
    {
        $invoice = $this->createInvoice($this->createEnrolment());
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(PaymentManagement::class)
            ->set('invoiceId', $invoice->id)
            ->set('amount', '259.14')
            ->set('method', 'bank_transfer')
            ->set('reference', 'OVERPAY-1')
            ->set('receivedAt', now()->toDateString())
            ->call('recordManualPayment')
            ->assertHasErrors('amount');

        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('payment_allocations', 0);
        $this->assertSame('pending', $invoice->refresh()->status);
    }

    public function test_finance_officer_can_search_and_discount_a_partially_paid_registration_invoice(): void
    {
        $enrolment = $this->createEnrolment();
        $invoice = $this->createInvoice($enrolment);
        $otherInvoice = $this->createInvoice($enrolment);
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(PaymentManagement::class)
            ->set('invoiceId', $invoice->id)
            ->set('amount', '100.00')
            ->set('method', 'cash')
            ->set('reference', 'REG-INITIAL-100')
            ->set('receivedAt', now()->toDateString())
            ->call('recordManualPayment')
            ->assertHasNoErrors();

        Livewire::actingAs($financeOfficer)
            ->test(InvoiceManagement::class)
            ->set('invoiceSearch', $invoice->invoice_number)
            ->assertSeeText($invoice->invoice_number)
            ->assertDontSeeText($otherInvoice->invoice_number)
            ->set('discountInvoiceId', $invoice->id)
            ->set('discountPercentage', '20.00')
            ->set('discountReason', 'Registration award')
            ->call('applyDiscount')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('discounts', [
            'invoice_id' => $invoice->id,
            'discount_type' => 'percentage',
            'amount' => '20.00',
            'reason' => 'Registration award',
            'approved_by' => $financeOfficer->id,
        ]);
        $this->assertDatabaseHas('activity_audit_logs', [
            'actor_id' => $financeOfficer->id,
            'action' => 'tuition_invoice.discount_applied',
        ]);
        $this->assertSame('207.30', $invoice->refresh()->total);
        $this->assertSame('100.00', $invoice->paid_amount);
        $this->assertSame('107.30', $invoice->balance);
    }

    public function test_discount_is_rejected_for_non_registration_invoices(): void
    {
        $invoice = $this->createInvoice($this->createEnrolment(), 'service');
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(InvoiceManagement::class)
            ->set('discountInvoiceId', $invoice->id)
            ->set('discountPercentage', '10.00')
            ->set('discountReason', 'Service discount')
            ->call('applyDiscount')
            ->assertHasErrors('invoice');

        $this->assertDatabaseCount('discounts', 0);
    }

    public function test_discount_percentage_cannot_exceed_one_hundred(): void
    {
        $invoice = $this->createInvoice($this->createEnrolment());
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(InvoiceManagement::class)
            ->set('discountInvoiceId', $invoice->id)
            ->set('discountPercentage', '100.01')
            ->set('discountReason', 'Invalid percentage')
            ->call('applyDiscount')
            ->assertHasErrors('discountPercentage');

        $this->assertDatabaseCount('discounts', 0);
    }

    public function test_discount_is_rejected_for_a_fully_paid_registration_invoice(): void
    {
        $invoice = $this->createInvoice($this->createEnrolment());
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(PaymentManagement::class)
            ->set('invoiceId', $invoice->id)
            ->set('amount', '259.13')
            ->set('method', 'bank_transfer')
            ->set('reference', 'REG-PAID-259')
            ->set('receivedAt', now()->toDateString())
            ->call('recordManualPayment')
            ->assertHasNoErrors();

        Livewire::actingAs($financeOfficer)
            ->test(InvoiceManagement::class)
            ->set('discountInvoiceId', $invoice->id)
            ->set('discountPercentage', '10.00')
            ->set('discountReason', 'Late award')
            ->call('applyDiscount')
            ->assertHasErrors('invoice');

        $this->assertDatabaseCount('discounts', 0);
        $this->assertSame('paid', $invoice->refresh()->status);
    }

    public function test_discount_cannot_reduce_the_total_below_payments_already_made(): void
    {
        $invoice = $this->createInvoice($this->createEnrolment());
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(PaymentManagement::class)
            ->set('invoiceId', $invoice->id)
            ->set('amount', '200.00')
            ->set('method', 'bank_transfer')
            ->set('reference', 'REG-PAID-200')
            ->set('receivedAt', now()->toDateString())
            ->call('recordManualPayment')
            ->assertHasNoErrors();

        Livewire::actingAs($financeOfficer)
            ->test(InvoiceManagement::class)
            ->set('discountInvoiceId', $invoice->id)
            ->set('discountPercentage', '50.00')
            ->set('discountReason', 'Large award')
            ->call('applyDiscount')
            ->assertHasErrors('percentage');

        $this->assertDatabaseCount('discounts', 0);
        $this->assertSame('259.13', $invoice->refresh()->total);
        $this->assertSame('200.00', $invoice->paid_amount);
        $this->assertSame('59.13', $invoice->balance);
    }

    public function test_discount_is_rejected_while_a_provider_checkout_is_unresolved(): void
    {
        $enrolment = $this->createEnrolment();
        $invoice = $this->createInvoice($enrolment);
        Payment::query()->create([
            'provider' => 'paystack',
            'provider_reference' => 'REG-PENDING-DISCOUNT',
            'idempotency_key' => 'reg-pending-discount',
            'currency' => 'NGN',
            'amount' => '100.00',
            'status' => 'pending',
            'student_enrolment_id' => $enrolment->id,
            'invoice_id' => $invoice->id,
        ]);
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(InvoiceManagement::class)
            ->set('discountInvoiceId', $invoice->id)
            ->set('discountPercentage', '10.00')
            ->set('discountReason', 'Registration award')
            ->call('applyDiscount')
            ->assertHasErrors('invoice');

        $this->assertDatabaseCount('discounts', 0);
    }

    public function test_admin_manual_payments_cannot_split_non_registration_invoices(): void
    {
        $invoice = $this->createInvoice($this->createEnrolment(), 'service');
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(PaymentManagement::class)
            ->set('invoiceId', $invoice->id)
            ->set('amount', '50.00')
            ->set('method', 'cash')
            ->set('reference', 'SERVICE-PARTIAL')
            ->set('receivedAt', now()->toDateString())
            ->call('recordManualPayment')
            ->assertHasErrors('amount');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_admin_manual_payments_cannot_split_application_fees(): void
    {
        $enrolment = $this->createEnrolment();
        $application = $enrolment->student->application;
        $invoice = Invoice::query()->create([
            'application_id' => $application->id,
            'applicant_profile_id' => $application->applicant_profile_id,
            'user_id' => $application->applicant->user_id,
            'invoice_number' => 'INV-APP-'.fake()->unique()->numerify('######'),
            'invoice_type' => 'application',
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
            'description' => 'Application fee',
            'fee_type' => 'application',
            'quantity' => '1.00',
            'unit_amount' => '100.00',
            'line_total' => '100.00',
        ]);
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(PaymentManagement::class)
            ->set('invoiceId', $invoice->id)
            ->set('amount', '50.00')
            ->set('method', 'cash')
            ->set('reference', 'APPLICATION-PARTIAL')
            ->set('receivedAt', now()->toDateString())
            ->call('recordManualPayment')
            ->assertHasErrors('amount');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_admin_manual_registration_payments_stop_after_three_successful_payments(): void
    {
        $invoice = $this->createInvoice($this->createEnrolment());
        $financeOfficer = $this->financeOfficer();
        $payments = Livewire::actingAs($financeOfficer)->test(PaymentManagement::class);

        foreach (['REG-INSTALLMENT-1', 'REG-INSTALLMENT-2', 'REG-INSTALLMENT-3'] as $reference) {
            $payments
                ->set('invoiceId', $invoice->id)
                ->set('amount', '50.00')
                ->set('method', 'cash')
                ->set('reference', $reference)
                ->set('receivedAt', now()->toDateString())
                ->call('recordManualPayment')
                ->assertHasNoErrors();
        }

        $payments
            ->set('invoiceId', $invoice->id)
            ->set('amount', '50.00')
            ->set('method', 'cash')
            ->set('reference', 'REG-INSTALLMENT-4')
            ->set('receivedAt', now()->toDateString())
            ->call('recordManualPayment')
            ->assertHasErrors('amount');

        $this->assertDatabaseCount('payments', 3);
        $this->assertSame('150.00', $invoice->refresh()->paid_amount);
    }

    public function test_finance_officer_can_create_configured_service_invoice_for_active_enrolment(): void
    {
        $enrolment = $this->createEnrolment();
        PaymentSetting::query()->firstOrFail()->update([
            'gateway_charge_percentage' => '1.00',
            'gateway_vat_percentage' => '10.00',
            'academy_profit_percentage' => '10.00',
            'academy_vat_percentage' => '5.00',
        ]);
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(InvoiceManagement::class)
            ->set('studentSearch', 'KB-FINANCE')
            ->assertSeeText('KB-FINANCE')
            ->set('studentEnrolmentId', $enrolment->id)
            ->set('description', 'Laboratory access')
            ->set('amount', '1000.00')
            ->set('dueOn', now()->addDays(14)->toDateString())
            ->call('createServiceInvoice')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('invoices', [
            'student_enrolment_id' => $enrolment->id,
            'invoice_type' => 'service',
            'subtotal' => '1000.00',
            'gateway_charge' => '10.00',
            'gateway_vat' => '1.00',
            'academy_vat' => '5.00',
            'total' => '1016.00',
            'balance' => '1016.00',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('invoice_items', [
            'description' => 'Laboratory access',
            'fee_type' => 'service',
            'unit_amount' => '1000.00',
        ]);
        $this->assertDatabaseHas('activity_audit_logs', [
            'actor_id' => $financeOfficer->id,
            'action' => 'service_invoice.created',
        ]);
        $this->actingAs($enrolment->student->user)
            ->get(route('admissions.invoices'))
            ->assertOk()
            ->assertSeeText('Service fee');
        $this->actingAs($financeOfficer)
            ->get(route('admin.finance.invoices'))
            ->assertOk()
            ->assertSeeText('Invoice register');
    }

    public function test_unpaid_invoice_can_be_voided_and_cannot_be_checked_out(): void
    {
        $enrolment = $this->createEnrolment();
        $invoice = $this->createInvoice($enrolment);
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(InvoiceManagement::class)
            ->set('voidInvoiceId', $invoice->id)
            ->set('voidReason', 'Invoice entered in error')
            ->call('voidInvoice')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'void',
            'balance' => '0.00',
            'voided_by' => $financeOfficer->id,
            'void_reason' => 'Invoice entered in error',
        ]);
        $this->assertDatabaseHas('activity_audit_logs', [
            'actor_id' => $financeOfficer->id,
            'action' => 'invoice.voided',
        ]);

        $this->actingAs($enrolment->student->user)
            ->post(route('student.invoices.checkout', $invoice))
            ->assertSessionHasErrors('invoice');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_invoice_with_a_pending_checkout_cannot_be_voided(): void
    {
        $enrolment = $this->createEnrolment();
        $invoice = $this->createInvoice($enrolment);
        Payment::query()->create([
            'provider' => 'paystack',
            'provider_reference' => 'PAY-ACTIVE',
            'idempotency_key' => 'paystack:PAY-ACTIVE',
            'currency' => 'NGN',
            'amount' => '259.13',
            'status' => 'pending',
            'student_enrolment_id' => $enrolment->id,
            'invoice_id' => $invoice->id,
        ]);
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(InvoiceManagement::class)
            ->set('voidInvoiceId', $invoice->id)
            ->set('voidReason', 'Duplicate invoice')
            ->call('voidInvoice')
            ->assertHasErrors('invoice');

        $this->assertSame('pending', $invoice->refresh()->status);
        $this->assertDatabaseMissing('activity_audit_logs', [
            'actor_id' => $financeOfficer->id,
            'action' => 'invoice.voided',
        ]);
    }

    public function test_application_invoice_cannot_be_voided(): void
    {
        $enrolment = $this->createEnrolment();
        $application = $enrolment->student->application;
        $invoice = Invoice::query()->create([
            'student_enrolment_id' => $enrolment->id,
            'application_id' => $application->id,
            'applicant_profile_id' => $application->applicant->id,
            'user_id' => $application->applicant->user_id,
            'invoice_number' => 'INV-APP-'.fake()->unique()->numerify('######'),
            'invoice_type' => 'application',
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
            'description' => 'Application fee',
            'fee_type' => 'application',
            'quantity' => '1.00',
            'unit_amount' => '100.00',
            'line_total' => '100.00',
        ]);
        $financeOfficer = $this->financeOfficer();

        Livewire::actingAs($financeOfficer)
            ->test(InvoiceManagement::class)
            ->set('voidInvoiceId', $invoice->id)
            ->set('voidReason', 'Duplicate application invoice')
            ->call('voidInvoice')
            ->assertHasErrors('invoice');

        $this->assertSame('pending', $invoice->refresh()->status);
        $this->assertDatabaseMissing('activity_audit_logs', [
            'actor_id' => $financeOfficer->id,
            'action' => 'invoice.voided',
        ]);
    }

    public function test_student_cannot_open_admin_finance_screens(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('Student');

        $this->actingAs($student)
            ->get(route('admin.finance.payments'))
            ->assertForbidden();
        $this->get(route('admin.finance.invoices'))->assertForbidden();
    }

    public function test_finance_officer_sees_the_invoice_menu_link(): void
    {
        $financeOfficer = $this->financeOfficer();

        $this->actingAs($financeOfficer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSeeText('Invoices')
            ->assertSee(route('admin.finance.invoices'));
    }

    private function createEnrolment(): StudentEnrolment
    {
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
        $studentUser = User::factory()->create(['status' => 'active']);
        $studentUser->assignRole('Student');
        $applicant = ApplicantProfile::query()->create([
            'user_id' => $studentUser->id,
            'first_name' => 'Finance',
            'last_name' => 'Student',
            'email' => $studentUser->email,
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
            'user_id' => $studentUser->id,
            'application_id' => $application->id,
            'student_number' => 'KB-FINANCE',
            'status' => 'active',
            'admitted_at' => now(),
        ]);

        return StudentEnrolment::query()->create([
            'student_id' => $student->id,
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);
    }

    private function createInvoice(StudentEnrolment $enrolment, string $invoiceType = 'tuition'): Invoice
    {
        $invoice = Invoice::query()->create([
            'student_enrolment_id' => $enrolment->id,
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
            'quantity' => '1.00',
            'unit_amount' => '250.00',
            'line_total' => '250.00',
        ]);

        return $invoice;
    }

    private function financeOfficer(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $financeOfficer = User::factory()->create(['status' => 'active']);
        $financeOfficer->assignRole('Finance Officer');

        return $financeOfficer;
    }
}
