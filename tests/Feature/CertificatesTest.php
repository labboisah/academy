<?php

namespace Tests\Feature;

use App\Domain\Certificates\Actions\AssessCertificateEligibility;
use App\Domain\Certificates\Actions\IssueCertificate;
use App\Domain\Certificates\Actions\RevokeCertificate;
use App\Domain\Certificates\Actions\WaiveFinancialObligation;
use App\Models\AcademicBatch;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Assignment;
use App\Models\AssignmentFeedback;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\CourseResult;
use App\Models\ExamAttempt;
use App\Models\ExamDefinition;
use App\Models\ExamQuestion;
use App\Models\Invoice;
use App\Models\ProgrammeCourse;
use App\Models\Student;
use App\Models\StudentCourseEnrolment;
use App\Models\StudentEnrolment;
use App\Models\User;
use Database\Seeders\AdmissionProgrammeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CertificatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_certificate_is_issued_as_private_pdf_after_every_configured_requirement_passes(): void
    {
        Storage::fake('private');
        $context = $this->eligibleContext();
        $eligibility = app(AssessCertificateEligibility::class)->execute(
            $context['enrolment'],
            $context['template'],
        );

        $certificate = app(IssueCertificate::class)->execute(
            $context['issuer'],
            $context['enrolment'],
            $context['template'],
        );

        $this->assertSame(true, $eligibility['eligible']);
        $this->assertSame('issued', $certificate->status);
        $this->assertSame($context['enrolment']->id, $certificate->active_student_enrolment_id);
        Storage::disk('private')->assertExists($certificate->pdf_path);
        $pdfContents = Storage::disk('private')->get($certificate->pdf_path);
        $this->assertStringStartsWith('%PDF-', $pdfContents);
        $this->assertStringContainsString('/Subtype /Image', $pdfContents);
    }

    public function test_certificate_eligibility_fails_when_exam_assignment_attendance_or_finance_requirements_are_missing(): void
    {
        $context = $this->eligibleContext(false);
        $context['template']->update(['attendance_minimum' => '80.00']);
        Invoice::query()->create([
            'student_enrolment_id' => $context['enrolment']->id,
            'invoice_number' => 'INV-CERT-OUTSTANDING',
            'currency' => 'NGN',
            'subtotal' => '100.00',
            'discount_total' => '0.00',
            'total' => '100.00',
            'paid_amount' => '0.00',
            'balance' => '100.00',
            'status' => 'pending',
        ]);

        $eligibility = app(AssessCertificateEligibility::class)->execute(
            $context['enrolment'],
            $context['template'],
        );

        $this->assertSame(false, $eligibility['eligible']);
        $this->assertCount(4, $eligibility['issues']);
    }

    public function test_active_certificate_cannot_be_duplicated_and_revoked_certificate_can_be_reissued(): void
    {
        Storage::fake('private');
        $context = $this->eligibleContext();
        $issuer = $context['issuer'];
        $first = app(IssueCertificate::class)->execute($issuer, $context['enrolment'], $context['template']);

        try {
            app(IssueCertificate::class)->execute($issuer, $context['enrolment'], $context['template']);
            $this->fail('A second active certificate should be rejected.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('certificates', 1);
        }

        app(RevokeCertificate::class)->execute($issuer, $first, 'Issued in error');
        $reissued = app(IssueCertificate::class)->execute($issuer, $context['enrolment'], $context['template']);

        $this->assertSame('revoked', $first->refresh()->status);
        $this->assertSame($first->id, $reissued->reissued_from_id);
        $this->assertSame($context['enrolment']->id, $reissued->active_student_enrolment_id);
        $this->assertDatabaseCount('certificates', 2);
    }

    public function test_authorized_financial_waiver_clears_the_financial_eligibility_requirement(): void
    {
        $context = $this->eligibleContext();
        Invoice::query()->create([
            'student_enrolment_id' => $context['enrolment']->id,
            'invoice_number' => 'INV-CERT-WAIVER',
            'currency' => 'NGN',
            'subtotal' => '100.00',
            'discount_total' => '0.00',
            'total' => '100.00',
            'paid_amount' => '0.00',
            'balance' => '100.00',
            'status' => 'pending',
        ]);
        $eligibility = app(AssessCertificateEligibility::class)->execute(
            $context['enrolment'],
            $context['template'],
        );

        $waiver = app(WaiveFinancialObligation::class)->execute(
            $context['issuer'],
            $context['enrolment'],
            'Approved by the finance committee',
        );
        $eligibilityAfterWaiver = app(AssessCertificateEligibility::class)->execute(
            $context['enrolment'],
            $context['template'],
        );

        $this->assertSame(false, $eligibility['eligible']);
        $this->assertCount(1, $eligibility['issues']);
        $this->assertSame(true, $eligibilityAfterWaiver['eligible']);
        $this->assertSame($context['issuer']->id, $waiver->authorized_by);
        $this->assertDatabaseHas('certificate_financial_waivers', [
            'student_enrolment_id' => $context['enrolment']->id,
            'reason' => 'Approved by the finance committee',
        ]);
    }

    public function test_certificate_pdf_download_is_limited_to_the_owner_or_certificate_view_permission(): void
    {
        Storage::fake('private');
        $context = $this->eligibleContext();
        $certificate = app(IssueCertificate::class)->execute(
            $context['issuer'],
            $context['enrolment'],
            $context['template'],
        );
        $otherUser = User::factory()->create(['status' => 'active']);

        $this->actingAs($context['studentUser'])
            ->get(route('certificates.download', $certificate))
            ->assertDownload($certificate->certificate_number.'.pdf');
        $this->actingAs($otherUser)
            ->get(route('certificates.download', $certificate))
            ->assertForbidden();
    }

    public function test_student_certificate_register_remains_available_after_staff_navigation_changes(): void
    {
        $context = $this->eligibleContext();
        $certificate = $this->certificateRecord($context, str_repeat('b', 64), 'issued');

        $this->actingAs($context['studentUser'])
            ->get(route('student.certificates'))
            ->assertOk()
            ->assertSeeText($certificate->certificate_number);
    }

    public function test_public_verification_shows_validity_without_exposing_personal_details_after_revocation(): void
    {
        $context = $this->eligibleContext();
        $token = str_repeat('a', 64);
        $certificate = $this->certificateRecord($context, $token, 'revoked');

        $this->get(route('certificates.verify', ['token' => $token]))
            ->assertOk()
            ->assertSee('Certificate is not valid')
            ->assertDontSee($context['studentUser']->name)
            ->assertDontSee($context['student']->student_number);

        $certificate->update(['status' => 'issued', 'active_student_enrolment_id' => $context['enrolment']->id]);
        $this->get(route('certificates.verify', ['token' => $token]))
            ->assertOk()
            ->assertSee('Certificate verified')
            ->assertSee($context['studentUser']->name)
            ->assertDontSee($context['student']->student_number)
            ->assertDontSee($context['studentUser']->email);
    }

    public function test_student_cannot_issue_certificate_without_issuance_permission(): void
    {
        $context = $this->eligibleContext();

        $this->expectException(AuthorizationException::class);
        app(IssueCertificate::class)->execute(
            $context['studentUser'],
            $context['enrolment'],
            $context['template'],
        );
    }

    /**
     * @return array{issuer: User, studentUser: User, student: Student, enrolment: StudentEnrolment, courseEnrolment: StudentCourseEnrolment, template: CertificateTemplate}
     */
    private function eligibleContext(bool $withRequirements = true): array
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(AdmissionProgrammeSeeder::class);
        $programme = AdmissionProgramme::query()->firstOrFail();
        $session = AcademicSession::query()->create([
            'name' => 'Certificate Session',
            'code' => 'CERT-SESSION',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-07-31',
            'status' => 'active',
        ]);
        $course = Course::query()->create([
            'name' => 'Certificate Course',
            'code' => 'CERT-COURSE',
            'status' => 'active',
        ]);
        ProgrammeCourse::query()->create([
            'admission_programme_id' => $programme->id,
            'course_id' => $course->id,
            'sequence' => 1,
            'is_mandatory' => true,
        ]);
        $batch = AcademicBatch::query()->create([
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'name' => 'Certificate Batch',
            'code' => 'CERT-BATCH',
            'capacity' => 20,
            'status' => 'active',
        ]);
        $offering = CourseOffering::query()->create([
            'course_id' => $course->id,
            'academic_batch_id' => $batch->id,
            'delivery_mode' => 'physical',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-07-31',
            'status' => 'active',
        ]);
        $issuer = User::factory()->create(['status' => 'active']);
        $issuer->assignRole('Academy Admin');
        $studentUser = User::factory()->create(['status' => 'active']);
        $studentUser->assignRole('Student');
        $applicant = ApplicantProfile::query()->create([
            'user_id' => $studentUser->id,
            'first_name' => 'Certificate',
            'last_name' => 'Learner',
            'email' => $studentUser->email,
            'phone' => '08000000000',
        ]);
        $application = Application::query()->create([
            'applicant_profile_id' => $applicant->id,
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'reference' => 'KBA-CERT-APP',
            'status' => 'Approved',
            'approved_at' => now(),
        ]);
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'application_id' => $application->id,
            'student_number' => 'KB-CERT-001',
            'status' => 'active',
            'admitted_at' => now(),
        ]);
        $enrolment = StudentEnrolment::query()->create([
            'student_id' => $student->id,
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);
        $courseEnrolment = StudentCourseEnrolment::query()->create([
            'student_enrolment_id' => $enrolment->id,
            'course_offering_id' => $offering->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);
        if ($withRequirements) {
            $exam = ExamDefinition::query()->create([
                'course_offering_id' => $offering->id,
                'title' => 'Certificate Exam',
                'duration_minutes' => 60,
                'starts_at' => now()->subHour(),
                'ends_at' => now()->addHour(),
                'attempt_limit' => 1,
                'status' => 'published',
            ]);
            ExamQuestion::query()->create([
                'exam_definition_id' => $exam->id,
                'question_type' => 'multiple_choice',
                'prompt' => 'Certificate exam question',
                'marks' => '100.00',
                'sort_order' => 1,
            ]);
            ExamAttempt::query()->create([
                'exam_definition_id' => $exam->id,
                'student_course_enrolment_id' => $courseEnrolment->id,
                'started_at' => now()->subMinutes(30),
                'submitted_at' => now(),
                'expires_at' => now()->addMinutes(30),
                'status' => 'submitted',
                'score' => '80.00',
                'alignex_result' => ['result_status' => 'passed'],
            ]);
            CourseResult::query()->create([
                'student_course_enrolment_id' => $courseEnrolment->id,
                'raw_score' => '80.00',
                'maximum_score' => '100.00',
                'grade' => 'B',
                'status' => 'published',
                'published_at' => now(),
            ]);
            $assignment = Assignment::query()->create([
                'course_offering_id' => $offering->id,
                'title' => 'Certificate practical',
                'instructions' => 'Complete the practical.',
                'status' => 'active',
            ]);
            $submission = AssignmentSubmission::query()->create([
                'assignment_id' => $assignment->id,
                'student_course_enrolment_id' => $courseEnrolment->id,
                'answer_text' => 'Completed',
                'submitted_at' => now(),
                'status' => 'submitted',
            ]);
            AssignmentFeedback::query()->create([
                'assignment_submission_id' => $submission->id,
                'instructor_id' => $issuer->id,
                'grade' => '90.00',
                'maximum_grade' => '100.00',
            ]);
            $attendanceSession = AttendanceSession::query()->create([
                'course_offering_id' => $offering->id,
                'delivery_type' => 'physical',
                'session_date' => now()->toDateString(),
                'created_by' => $issuer->id,
                'status' => 'closed',
            ]);
            AttendanceRecord::query()->create([
                'attendance_session_id' => $attendanceSession->id,
                'student_course_enrolment_id' => $courseEnrolment->id,
                'status' => 'Present',
                'marked_by' => $issuer->id,
                'marked_at' => now(),
            ]);
        }
        $template = CertificateTemplate::query()->create([
            'admission_programme_id' => $programme->id,
            'name' => 'Completion certificate',
            'title' => 'Certificate of Completion',
            'body_text' => 'Awarded to {student_name} for completing {programme}.',
            'signatory_name' => 'Academy Director',
            'signatory_title' => 'Director',
            'passing_score' => '50.00',
            'attendance_minimum' => $withRequirements ? '80.00' : null,
            'requires_financial_clearance' => true,
            'requires_graded_assignments' => $withRequirements,
            'status' => 'active',
        ]);

        return compact('issuer', 'studentUser', 'student', 'enrolment', 'courseEnrolment', 'template');
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function certificateRecord(array $context, string $token, string $status): Certificate
    {
        return Certificate::query()->create([
            'certificate_template_id' => $context['template']->id,
            'student_enrolment_id' => $context['enrolment']->id,
            'active_student_enrolment_id' => $status === 'issued' ? $context['enrolment']->id : null,
            'certificate_number' => 'KBA-VERIFY-001',
            'verification_token_hash' => hash('sha256', $token),
            'status' => $status,
            'issued_by' => $context['issuer']->id,
            'issued_at' => now(),
            'revoked_by' => $status === 'revoked' ? $context['issuer']->id : null,
            'revoked_at' => $status === 'revoked' ? now() : null,
            'revocation_reason' => $status === 'revoked' ? 'Revoked for verification test' : null,
            'pdf_disk' => 'private',
            'pdf_path' => 'certificates/test.pdf',
        ]);
    }
}
