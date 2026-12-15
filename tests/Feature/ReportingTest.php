<?php

namespace Tests\Feature;

use App\Domain\Reporting\EnrolmentReportExport;
use App\Domain\Reporting\ReportDashboardData;
use App\Models\AcademicBatch;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\CourseResult;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ProgrammeCourse;
use App\Models\Student;
use App\Models\StudentCourseEnrolment;
use App\Models\StudentEnrolment;
use App\Models\User;
use Database\Seeders\AdmissionProgrammeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReportingTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_dashboard_and_export_include_only_their_own_records(): void
    {
        $context = $this->reportingContext();
        $dashboard = app(ReportDashboardData::class);

        $report = $dashboard->execute($context['firstStudentUser']);
        $export = $this->actingAs($context['firstStudentUser'])
            ->get(route('reports.enrolments.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertSame(1, $report['student']['courses']);
        $this->assertSame(1, $report['student']['published_results']);
        $this->assertSame(1, $report['student']['certificates']);
        $this->assertSame(25.0, (float) $report['student']['outstanding']);
        $this->assertStringContainsString("'=HYPERLINK", $export);
        $this->assertStringNotContainsString($context['secondStudentUser']->name, $export);
    }

    public function test_instructor_dashboard_and_csv_are_scoped_to_assigned_course_offerings(): void
    {
        $context = $this->reportingContext();
        $instructor = $context['instructor'];
        $report = app(ReportDashboardData::class)->execute($instructor);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $enrolments = app(ReportDashboardData::class)->enrolments($instructor);
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        $export = $this->actingAs($instructor)
            ->get(route('reports.enrolments.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertSame(1, $report['enrolments']['total']);
        $this->assertSame(['active' => 1, 'total' => 1], $report['students']);
        $this->assertSame(1, $report['assessments']['published_results']);
        $this->assertSame(1, $enrolments->total());
        $this->assertSame(1, $enrolments->count());
        $this->assertLessThanOrEqual(7, $queryCount);
        $this->assertSame($context['firstStudentUser']->name, $enrolments->first()->student->user->name);
        $this->assertStringContainsString('REPORT-001', $export);
        $this->assertStringNotContainsString($context['secondStudentUser']->name, $export);
        $this->assertStringNotContainsString('REPORT-002', $export);
    }

    public function test_admin_dashboard_shows_permission_scoped_academy_statistics(): void
    {
        $context = $this->reportingContext();
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Super Admin');
        Classroom::query()->create([
            'name' => 'Reporting Classroom',
            'code' => 'REPORT-ROOM',
            'capacity' => 30,
            'status' => 'active',
        ]);
        Classroom::query()->create([
            'name' => 'Archived Reporting Classroom',
            'code' => 'REPORT-ARCHIVE',
            'status' => 'archived',
        ]);
        Payment::query()->create([
            'provider' => 'manual',
            'provider_reference' => 'REPORT-PAY-1',
            'idempotency_key' => 'reporting-payment-1',
            'currency' => 'NGN',
            'amount' => '75.00',
            'status' => 'successful',
            'student_enrolment_id' => $context['firstEnrolment']->id,
        ]);
        Payment::query()->create([
            'provider' => 'manual',
            'provider_reference' => 'REPORT-PAY-2',
            'idempotency_key' => 'reporting-payment-2',
            'currency' => 'NGN',
            'amount' => '25.00',
            'status' => 'pending',
            'application_id' => Student::query()
                ->where('student_number', 'REPORT-002')
                ->value('application_id'),
        ]);

        $report = app(ReportDashboardData::class)->execute($admin);

        $this->assertSame(['active' => 7, 'total' => 7], $report['programmes']);
        $this->assertSame(['active' => 2, 'total' => 2], $report['courses']);
        $this->assertSame(['active' => 2, 'total' => 2], $report['students']);
        $this->assertSame(2, $report['applications']['Approved']);
        $this->assertSame(['approved' => 2, 'converted_to_students' => 2], $report['admissions']);
        $this->assertSame(['active' => 1, 'total' => 2], $report['classrooms']);
        $this->assertSame(['active' => 1, 'total' => 1], $report['facilitators']);
        $this->assertSame(1, (int) $report['certificates']['issued']);
        $this->assertSame(2, $report['payments']['total']);
        $this->assertSame(1, $report['payments']['by_status']['successful']);
        $this->assertSame(1, $report['payments']['by_status']['pending']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Programmes')
            ->assertSeeText('Courses')
            ->assertSeeText('Students')
            ->assertSeeText('Applications')
            ->assertSeeText('Admissions')
            ->assertSeeText('Classrooms')
            ->assertSeeText('Facilitators')
            ->assertSeeText('Certificates')
            ->assertSeeText('Payments');
    }

    public function test_finance_officer_sees_payment_aggregates_without_academic_statistics(): void
    {
        $context = $this->reportingContext();
        $financeOfficer = User::factory()->create(['status' => 'active']);
        $financeOfficer->assignRole('Finance Officer');
        Payment::query()->create([
            'provider' => 'manual',
            'provider_reference' => 'REPORT-FINANCE-PAY',
            'idempotency_key' => 'reporting-finance-payment',
            'currency' => 'NGN',
            'amount' => '75.00',
            'status' => 'successful',
            'student_enrolment_id' => $context['firstEnrolment']->id,
        ]);

        $report = app(ReportDashboardData::class)->execute($financeOfficer);

        $this->assertSame(1, $report['payments']['total']);
        $this->assertSame(1, $report['payments']['by_status']['successful']);
        $this->assertArrayNotHasKey('programmes', $report);
        $this->assertArrayNotHasKey('courses', $report);
        $this->assertArrayNotHasKey('students', $report);
        $this->assertArrayNotHasKey('classrooms', $report);
        $this->assertArrayNotHasKey('facilitators', $report);
        $this->assertArrayNotHasKey('applications', $report);
        $this->assertArrayNotHasKey('admissions', $report);
    }

    public function test_report_filters_reject_reversed_date_ranges(): void
    {
        $context = $this->reportingContext();

        $this->expectException(ValidationException::class);
        app(EnrolmentReportExport::class)->response($context['firstStudentUser'], [
            'from' => '2026-01-02',
            'to' => '2026-01-01',
        ]);
    }

    public function test_unprivileged_account_cannot_export_enrolment_records(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['status' => 'active']);

        $this->actingAs($user)
            ->get(route('reports.enrolments.export'))
            ->assertForbidden();
    }

    /**
     * @return array{instructor: User, firstStudentUser: User, secondStudentUser: User, firstEnrolment: StudentEnrolment}
     */
    private function reportingContext(): array
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(AdmissionProgrammeSeeder::class);
        $programme = AdmissionProgramme::query()->firstOrFail();
        $session = AcademicSession::query()->create([
            'name' => 'Reporting Session',
            'code' => 'REPORT-SESSION',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-07-31',
            'status' => 'active',
        ]);
        $instructor = User::factory()->create(['status' => 'active']);
        $instructor->assignRole('Instructor');
        $firstStudentUser = User::factory()->create([
            'name' => '=HYPERLINK("https://example.test","Click")',
            'status' => 'active',
        ]);
        $firstStudentUser->assignRole('Student');
        $secondStudentUser = User::factory()->create(['name' => 'Other Private Learner', 'status' => 'active']);
        $secondStudentUser->assignRole('Student');
        $first = $this->createStudentEnrolment($firstStudentUser, $programme, $session, 'REPORT-001');
        $second = $this->createStudentEnrolment($secondStudentUser, $programme, $session, 'REPORT-002');

        $firstCourse = Course::query()->create(['name' => 'First Report Course', 'code' => 'RPT-1', 'status' => 'active']);
        $secondCourse = Course::query()->create(['name' => 'Second Report Course', 'code' => 'RPT-2', 'status' => 'active']);
        ProgrammeCourse::query()->create([
            'admission_programme_id' => $programme->id,
            'course_id' => $firstCourse->id,
            'sequence' => 1,
            'is_mandatory' => true,
        ]);
        ProgrammeCourse::query()->create([
            'admission_programme_id' => $programme->id,
            'course_id' => $secondCourse->id,
            'sequence' => 2,
            'is_mandatory' => true,
        ]);
        $firstOffering = $this->createOffering($firstCourse, $programme, $session, 'REPORT-BATCH-1', $instructor);
        $secondOffering = $this->createOffering($secondCourse, $programme, $session, 'REPORT-BATCH-2');
        $firstCourseEnrolment = $this->createCourseEnrolment($first, $firstOffering);
        $secondCourseEnrolment = $this->createCourseEnrolment($second, $secondOffering);
        CourseResult::query()->create([
            'student_course_enrolment_id' => $firstCourseEnrolment->id,
            'raw_score' => '80.00',
            'maximum_score' => '100.00',
            'grade' => 'B',
            'status' => 'published',
            'published_at' => now(),
        ]);
        CourseResult::query()->create([
            'student_course_enrolment_id' => $secondCourseEnrolment->id,
            'raw_score' => '90.00',
            'maximum_score' => '100.00',
            'grade' => 'A',
            'status' => 'published',
            'published_at' => now(),
        ]);
        Invoice::query()->create([
            'student_enrolment_id' => $first->id,
            'invoice_number' => 'REPORT-INV-1',
            'currency' => 'NGN',
            'total' => '100.00',
            'paid_amount' => '75.00',
            'balance' => '25.00',
            'status' => 'partially_paid',
        ]);
        Invoice::query()->create([
            'student_enrolment_id' => $second->id,
            'invoice_number' => 'REPORT-INV-2',
            'currency' => 'NGN',
            'total' => '200.00',
            'paid_amount' => '100.00',
            'balance' => '100.00',
            'status' => 'partially_paid',
        ]);
        Certificate::query()->create([
            'certificate_template_id' => CertificateTemplate::query()->create([
                'name' => 'Reporting template',
                'title' => 'Report certificate',
                'body_text' => 'Completion',
                'signatory_name' => 'Director',
                'signatory_title' => 'Director',
                'passing_score' => '50.00',
                'requires_financial_clearance' => false,
                'requires_graded_assignments' => false,
                'status' => 'active',
            ])->id,
            'student_enrolment_id' => $first->id,
            'active_student_enrolment_id' => $first->id,
            'certificate_number' => 'REPORT-CERT-1',
            'verification_token_hash' => hash('sha256', 'reporting-certificate'),
            'status' => 'issued',
            'issued_by' => $instructor->id,
            'issued_at' => now(),
            'pdf_disk' => 'private',
            'pdf_path' => 'certificates/report.pdf',
        ]);

        return compact('instructor', 'firstStudentUser', 'secondStudentUser') + ['firstEnrolment' => $first];
    }

    private function createStudentEnrolment(
        User $user,
        AdmissionProgramme $programme,
        AcademicSession $session,
        string $studentNumber,
    ): StudentEnrolment {
        $applicant = ApplicantProfile::query()->create([
            'user_id' => $user->id,
            'first_name' => 'Report',
            'last_name' => 'Learner',
            'email' => $user->email,
            'phone' => '08000000000',
        ]);
        $application = Application::query()->create([
            'applicant_profile_id' => $applicant->id,
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'reference' => $studentNumber,
            'status' => 'Approved',
            'approved_at' => now(),
        ]);
        $student = Student::query()->create([
            'user_id' => $user->id,
            'application_id' => $application->id,
            'student_number' => $studentNumber,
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

    private function createOffering(
        Course $course,
        AdmissionProgramme $programme,
        AcademicSession $session,
        string $batchCode,
        ?User $instructor = null,
    ): CourseOffering {
        $batch = AcademicBatch::query()->create([
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'name' => $batchCode,
            'code' => $batchCode,
            'capacity' => 20,
            'status' => 'active',
        ]);

        return CourseOffering::query()->create([
            'course_id' => $course->id,
            'academic_batch_id' => $batch->id,
            'instructor_id' => $instructor?->id,
            'delivery_mode' => 'physical',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-07-31',
            'status' => 'active',
        ]);
    }

    private function createCourseEnrolment(StudentEnrolment $enrolment, CourseOffering $offering): StudentCourseEnrolment
    {
        return StudentCourseEnrolment::query()->create([
            'student_enrolment_id' => $enrolment->id,
            'course_offering_id' => $offering->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);
    }
}
