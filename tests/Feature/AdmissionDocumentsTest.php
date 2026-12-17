<?php

namespace Tests\Feature;

use App\Domain\Finance\Actions\SummarizeRegistrationInvoices;
use App\Livewire\Admin\AdmissionDocumentTemplates;
use App\Models\AcademicSession;
use App\Models\AdmissionDocumentTemplate;
use App\Models\AdmissionDocumentVerification;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Invoice;
use App\Models\ProgrammeFamily;
use App\Models\Student;
use App\Models\StudentEnrolment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class AdmissionDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_approved_applicant_can_download_all_four_admission_documents_with_unique_verification_codes(): void
    {
        $owner = User::factory()->create([
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $application = $this->approvedApplication($owner);

        foreach (array_keys(AdmissionDocumentTemplate::DOCUMENTS) as $documentKey) {
            $response = $this->actingAs($owner)->get(route(
                'admissions.application.documents.download',
                ['application' => $application, 'document' => $documentKey],
            ));

            $response->assertOk()
                ->assertHeader('content-type', 'application/pdf')
                ->assertHeader(
                    'content-disposition',
                    'attachment; filename="admission-'.$documentKey.'-'.$application->reference.'.pdf"',
                );
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }

        $this->assertDatabaseCount('admission_document_verifications', 4);
        $tokenHashes = AdmissionDocumentVerification::query()->pluck('token_hash')->all();
        $this->assertCount(4, array_unique($tokenHashes));

        $this->actingAs($owner)
            ->get(route('admissions.application-status', $application->reference))
            ->assertOk()
            ->assertSeeText('Admission documents')
            ->assertSee(route('admissions.application.documents.download', [
                'application' => $application,
                'document' => 'biodata',
            ]));
    }

    public function test_admission_documents_are_not_available_before_approval_or_to_another_account(): void
    {
        $owner = User::factory()->create([
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $application = $this->approvedApplication($owner);
        $application->update(['status' => 'Submitted']);

        $this->actingAs($owner)
            ->get(route('admissions.application.documents.download', [
                'application' => $application,
                'document' => 'biodata',
            ]))
            ->assertNotFound();

        $application->update(['status' => 'Approved']);
        $otherUser = User::factory()->create([
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($otherUser)
            ->get(route('admissions.application.documents.download', [
                'application' => $application,
                'document' => 'biodata',
            ]))
            ->assertNotFound();

        $this->assertDatabaseCount('admission_document_verifications', 0);
    }

    public function test_converted_student_can_download_their_approved_application_documents(): void
    {
        $owner = User::factory()->create([
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $application = $this->approvedApplication($owner);
        $studentUser = User::factory()->create([
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'applicant_profile_id' => $application->applicant_profile_id,
            'application_id' => $application->id,
            'student_number' => 'KB-2026-123456',
            'status' => 'active',
            'admitted_at' => now(),
        ]);
        $application->update(['student_id' => $student->id]);
        $this->assertSame($studentUser->id, $application->refresh()->convertedStudent?->user_id);

        $this->actingAs($studentUser)
            ->get(route('admissions.application.documents.download', [
                'application' => $application,
                'document' => 'admission-letter',
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admissions_configuration_admin_can_edit_template_copy_and_the_change_is_audited(): void
    {
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $customBody = '<script>alert(1)</script>';

        Livewire::actingAs($admin)
            ->test(AdmissionDocumentTemplates::class)
            ->set('templateDrafts.consent.title', 'Updated consent')
            ->set('templateDrafts.consent.body_text', $customBody)
            ->call('save', 'consent')
            ->assertHasNoErrors()
            ->assertSeeText('Consent form template saved.');

        $template = AdmissionDocumentTemplate::query()
            ->where('document_key', 'consent')
            ->firstOrFail();
        $this->assertSame('Updated consent', $template->title);
        $this->assertSame($customBody, $template->body_text);
        $this->assertSame($admin->id, $template->updated_by);
        $this->assertDatabaseHas('activity_audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'admission_document_template.updated',
            'subject_type' => AdmissionDocumentTemplate::class,
            'subject_id' => $template->id,
        ]);
    }

    public function test_user_without_admissions_configuration_permission_cannot_edit_templates(): void
    {
        $officer = User::factory()->create(['status' => 'active']);
        $officer->assignRole('Admissions Officer');

        $this->actingAs($officer)
            ->get(route('admin.admissions.document-templates'))
            ->assertForbidden();
    }

    public function test_payment_evidence_template_copy_is_limited_to_keep_its_statement_compact(): void
    {
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');

        Livewire::actingAs($admin)
            ->test(AdmissionDocumentTemplates::class)
            ->set('templateDrafts.payment-evidence.body_text', str_repeat('x', 501))
            ->call('save', 'payment-evidence')
            ->assertHasErrors('templateDrafts.payment-evidence.body_text');
    }

    public function test_registration_payment_evidence_summarizes_non_void_tuition_invoice_amounts_only(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $application = $this->approvedApplication($owner);
        $student = Student::query()->create([
            'user_id' => $owner->id,
            'applicant_profile_id' => $application->applicant_profile_id,
            'application_id' => $application->id,
            'student_number' => 'KB-2026-654321',
            'status' => 'active',
            'admitted_at' => now(),
        ]);
        $application->update(['student_id' => $student->id]);
        $enrolment = StudentEnrolment::query()->create([
            'student_id' => $student->id,
            'admission_programme_id' => $application->admission_programme_id,
            'academic_session_id' => $application->academic_session_id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        $this->createInvoice($enrolment, 'INV-REG-ONE', 'tuition', '1000.00', '250.00', '750.00');
        $this->createInvoice($enrolment, 'INV-REG-TWO', 'tuition', '500.00', '200.00', '300.00');
        $this->createInvoice($enrolment, 'INV-SERVICE', 'service', '80.00', '0.00', '80.00');
        $this->createInvoice($enrolment, 'INV-VOID', 'tuition', '900.00', '0.00', '0.00', 'void');

        $invoiceTotals = app(SummarizeRegistrationInvoices::class)->execute($enrolment);

        $this->assertCount(1, $invoiceTotals);
        $this->assertSame('NGN', $invoiceTotals->first()->currency);
        $this->assertSame(2, $invoiceTotals->first()->invoice_count);
        $this->assertSame('1500.00', $invoiceTotals->first()->total);
        $this->assertSame('450.00', $invoiceTotals->first()->paid_amount);
        $this->assertSame('1050.00', $invoiceTotals->first()->balance);

        $this->view('admissions.documents.payment-evidence', $this->documentViewData(
            $application,
            $invoiceTotals,
        ))
            ->assertSeeText('1500.00')
            ->assertSeeText('450.00')
            ->assertSeeText('1050.00');
    }

    public function test_registration_payment_evidence_does_not_invent_a_balance_before_invoicing(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $application = $this->approvedApplication($owner);
        $invoiceTotals = app(SummarizeRegistrationInvoices::class)->execute(null);

        $this->view('admissions.documents.payment-evidence', $this->documentViewData(
            $application,
            $invoiceTotals,
        ))
            ->assertSeeText('The registration balance has not yet been assessed.')
            ->assertDontSeeText('0.00');
    }

    public function test_admission_letter_includes_programme_courses_and_duration(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $application = $this->approvedApplication($owner);
        $template = AdmissionDocumentTemplate::query()
            ->where('document_key', 'admission-letter')
            ->firstOrFail();

        $this->view('admissions.documents.admission-letter', array_replace(
            $this->documentViewData($application),
            [
                'template' => $template,
                'courses' => collect(['Introduction to Computing', 'Data Structures']),
                'duration' => '12 weeks',
            ],
        ))
            ->assertSeeText('Computer Studies')
            ->assertSeeText('2026/2027')
            ->assertSeeText('12 weeks')
            ->assertSeeText('Introduction to Computing')
            ->assertSeeText('Data Structures');
    }

    public function test_public_document_verification_does_not_expose_candidate_information(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $application = $this->approvedApplication($owner);
        $token = str_repeat('a', 64);
        AdmissionDocumentVerification::query()->create([
            'application_id' => $application->id,
            'document_key' => 'biodata',
            'token_hash' => hash('sha256', $token),
            'requested_by' => $owner->id,
        ]);

        $this->get(route('admissions.documents.verify', ['token' => $token]))
            ->assertOk()
            ->assertSeeText('Document verified')
            ->assertSeeText('Biodata')
            ->assertDontSee($owner->email)
            ->assertDontSee($application->reference);
    }

    public function test_document_templates_escape_custom_text_in_generated_views(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $application = $this->approvedApplication($owner);
        $template = AdmissionDocumentTemplate::query()
            ->where('document_key', 'consent')
            ->firstOrFail();
        $template->update(['body_text' => '<script>alert(1)</script>']);

        $this->view('admissions.documents.consent', array_merge(
            $this->documentViewData($application),
            [
                'template' => $template,
                'candidateName' => '<script>alert(2)</script>',
            ],
        ))
            ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
            ->assertSeeHtml('&lt;script&gt;alert(2)&lt;/script&gt;')
            ->assertDontSeeHtml('<script>alert(1)</script>')
            ->assertDontSeeHtml('<script>alert(2)</script>');
    }

    public function test_document_migration_can_resume_after_its_composite_index_was_not_created(): void
    {
        Schema::table('admission_document_verifications', function (Blueprint $table): void {
            $table->dropIndex('admission_doc_verify_app_doc_idx');
        });
        $migration = require database_path(
            'migrations/2026_12_17_202228_create_admission_document_templates_and_verifications_tables.php',
        );

        $migration->up();

        $this->assertTrue(Schema::hasIndex(
            'admission_document_verifications',
            ['application_id', 'document_key'],
        ));
        $this->assertDatabaseCount('admission_document_templates', 4);
    }

    private function approvedApplication(User $owner): Application
    {
        $family = ProgrammeFamily::factory()->create();
        $programme = AdmissionProgramme::query()->create([
            'name' => 'Computer Studies',
            'code' => fake()->unique()->bothify('DOC-####'),
            'programme_family_id' => $family->id,
            'duration_months' => 6,
            'status' => 'active',
        ]);
        $session = AcademicSession::query()->create([
            'name' => '2026/2027',
            'code' => fake()->unique()->bothify('DOC-####'),
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-07-31',
            'is_current' => true,
            'status' => 'active',
        ]);
        $applicant = ApplicantProfile::query()->create([
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => $owner->email,
            'phone' => '08000000000',
            'user_id' => $owner->id,
        ]);

        return Application::query()->create([
            'user_id' => $owner->id,
            'applicant_profile_id' => $applicant->id,
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'reference' => 'KBA-DOC-'.fake()->unique()->bothify('??????'),
            'status' => 'Approved',
            'submitted_at' => now(),
            'approved_at' => now(),
            'personal_information' => [
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
                'date_of_birth' => '1990-12-10',
                'gender' => 'Female',
                'nationality' => 'Nigerian',
            ],
            'contact_information' => [
                'phone' => '08000000000',
                'address' => '12 Academy Road',
                'state' => 'Lagos',
                'local_government_area' => 'Ikeja',
            ],
            'education_background' => [
                'highest_qualification' => 'Diploma',
                'institution' => 'Example College',
            ],
            'experience_interest_outcome' => [
                'experience' => 'Three years',
                'interests' => 'Computing',
                'expected_outcome' => 'Professional development',
            ],
            'guardian_information' => [],
            'student_consent' => true,
            'guardian_consent' => false,
            'consented_at' => now(),
        ]);
    }

    /**
     * @param  Collection<int, object>|null  $invoiceTotals
     * @return array<string, mixed>
     */
    private function documentViewData(Application $application, ?Collection $invoiceTotals = null): array
    {
        return [
            'application' => $application,
            'template' => AdmissionDocumentTemplate::query()
                ->where('document_key', 'payment-evidence')
                ->firstOrFail(),
            'academyProfile' => null,
            'academyName' => 'KernelBridge Computer Academy',
            'logoPath' => public_path('images/kernelbridge-academy-logo.jpg'),
            'candidateName' => 'Ada Lovelace',
            'personalInformation' => $application->personal_information ?? [],
            'contactInformation' => $application->contact_information ?? [],
            'educationBackground' => $application->education_background ?? [],
            'experience' => $application->experience_interest_outcome ?? [],
            'guardianInformation' => $application->guardian_information ?? [],
            'courses' => collect(),
            'duration' => '6 months',
            'invoiceTotals' => $invoiceTotals ?? collect(),
            'qrSvg' => '<svg></svg>',
        ];
    }

    private function createInvoice(
        StudentEnrolment $enrolment,
        string $number,
        string $type,
        string $total,
        string $paidAmount,
        string $balance,
        string $status = 'partial',
    ): void {
        Invoice::query()->create([
            'student_enrolment_id' => $enrolment->id,
            'invoice_number' => $number,
            'invoice_type' => $type,
            'currency' => 'NGN',
            'subtotal' => $total,
            'discount_total' => '0.00',
            'total' => $total,
            'paid_amount' => $paidAmount,
            'balance' => $balance,
            'status' => $status,
        ]);
    }
}
