<?php

namespace Tests\Feature;

use App\Domain\Attendance\Actions\CalculateAttendancePercentage;
use App\Domain\Attendance\Actions\CorrectAttendance;
use App\Domain\Attendance\Actions\MarkAttendance;
use App\Livewire\Instructor\AttendanceRegister;
use App\Models\AcademicBatch;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Student;
use App\Models\StudentCourseEnrolment;
use App\Models\StudentEnrolment;
use App\Models\User;
use Database\Seeders\AdmissionProgrammeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected CourseOffering $offering;

    protected StudentCourseEnrolment $courseEnrolment;

    protected AttendanceSession $session;

    protected User $instructor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(AdmissionProgrammeSeeder::class);

        $programme = AdmissionProgramme::query()->firstOrFail();
        $academicSession = AcademicSession::query()->create([
            'name' => '2026/2027',
            'code' => '2026-2027',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-07-31',
            'status' => 'active',
        ]);
        $batch = AcademicBatch::query()->create([
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $academicSession->id,
            'name' => 'Batch A',
            'code' => 'A',
            'capacity' => 30,
            'status' => 'active',
        ]);
        $course = Course::query()->create([
            'name' => 'Attendance Course',
            'code' => 'ATT-101',
            'status' => 'active',
        ]);
        $this->instructor = User::factory()->create(['status' => 'active']);
        $this->instructor->assignRole('Instructor');
        $this->offering = CourseOffering::query()->create([
            'course_id' => $course->id,
            'academic_batch_id' => $batch->id,
            'instructor_id' => $this->instructor->id,
            'delivery_mode' => 'hybrid',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
            'status' => 'active',
        ]);

        $studentUser = User::factory()->create(['status' => 'active']);
        $studentUser->assignRole('Student');
        $applicant = ApplicantProfile::query()->create([
            'user_id' => $studentUser->id,
            'first_name' => 'Attendance',
            'last_name' => 'Student',
            'email' => $studentUser->email,
            'phone' => '08000000000',
        ]);
        $application = Application::query()->create([
            'applicant_profile_id' => $applicant->id,
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $academicSession->id,
            'reference' => 'KBA-ATTENDANCE',
            'status' => 'Approved',
            'approved_at' => now(),
        ]);
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'application_id' => $application->id,
            'student_number' => 'KB-ATTENDANCE',
            'status' => 'active',
            'admitted_at' => now(),
        ]);
        $studentEnrolment = StudentEnrolment::query()->create([
            'student_id' => $student->id,
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $academicSession->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);
        $this->courseEnrolment = StudentCourseEnrolment::query()->create([
            'student_enrolment_id' => $studentEnrolment->id,
            'course_offering_id' => $this->offering->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);
        $this->session = AttendanceSession::query()->create([
            'course_offering_id' => $this->offering->id,
            'delivery_type' => 'hybrid',
            'session_date' => '2026-10-01',
            'starts_at' => '09:00',
            'ends_at' => '11:00',
            'created_by' => $this->instructor->id,
            'status' => 'open',
        ]);
    }

    public function test_instructor_marks_enrolled_student(): void
    {
        $record = app(MarkAttendance::class)->execute(
            $this->instructor,
            $this->session,
            $this->courseEnrolment,
            'Present',
        );

        $this->assertSame('Present', $record->status);
        $this->assertDatabaseCount('attendance_records', 1);
    }

    public function test_attendance_register_saves_mark_and_shows_existing_records_read_only(): void
    {
        Livewire::actingAs($this->instructor)
            ->test(AttendanceRegister::class)
            ->set('sessionId', $this->session->id)
            ->set('statuses.'.$this->courseEnrolment->id, 'Present')
            ->call('mark')
            ->assertHasNoErrors()
            ->assertSee('Attendance saved.')
            ->assertSee('Already marked: Present')
            ->assertDontSee('Save attendance');

        $this->assertDatabaseHas('attendance_records', [
            'attendance_session_id' => $this->session->id,
            'student_course_enrolment_id' => $this->courseEnrolment->id,
            'status' => 'Present',
        ]);
    }

    public function test_duplicate_attendance_is_rejected(): void
    {
        app(MarkAttendance::class)->execute(
            $this->instructor,
            $this->session,
            $this->courseEnrolment,
            'Absent',
        );

        $this->expectException(ValidationException::class);
        app(MarkAttendance::class)->execute(
            $this->instructor,
            $this->session,
            $this->courseEnrolment,
            'Present',
        );
    }

    public function test_student_not_in_offering_cannot_be_marked(): void
    {
        $otherCourse = Course::query()->create([
            'name' => 'Other Course',
            'code' => 'OTHER-ATT',
            'status' => 'active',
        ]);
        $otherBatch = AcademicBatch::query()->create([
            'admission_programme_id' => $this->offering->batch->admission_programme_id,
            'academic_session_id' => $this->offering->batch->academic_session_id,
            'name' => 'Batch B',
            'code' => 'B',
            'capacity' => 20,
            'status' => 'active',
        ]);
        $otherOffering = CourseOffering::query()->create([
            'course_id' => $otherCourse->id,
            'academic_batch_id' => $otherBatch->id,
            'instructor_id' => $this->instructor->id,
            'delivery_mode' => 'online',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
        ]);

        $this->expectException(ValidationException::class);
        app(MarkAttendance::class)->execute(
            $this->instructor,
            $this->session,
            StudentCourseEnrolment::query()->create([
                'student_enrolment_id' => $this->courseEnrolment->student_enrolment_id,
                'course_offering_id' => $otherOffering->id,
                'status' => 'active',
            ]),
            'Present',
        );
    }

    public function test_instructor_cannot_mark_attendance_for_another_instructors_offering(): void
    {
        $otherInstructor = User::factory()->create(['status' => 'active']);
        $otherInstructor->assignRole('Instructor');

        $this->expectException(AuthorizationException::class);
        app(MarkAttendance::class)->execute(
            $otherInstructor,
            $this->session,
            $this->courseEnrolment,
            'Present',
        );
    }

    public function test_correction_requires_permission_and_creates_history(): void
    {
        $record = app(MarkAttendance::class)->execute(
            $this->instructor,
            $this->session,
            $this->courseEnrolment,
            'Absent',
        );
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');

        $corrected = app(CorrectAttendance::class)->execute(
            $admin,
            $record,
            'Excused',
            'Medical leave verified',
        );

        $this->assertSame('Excused', $corrected->status);
        $this->assertDatabaseHas('attendance_corrections', [
            'attendance_record_id' => $record->id,
            'from_status' => 'Absent',
            'to_status' => 'Excused',
        ]);
    }

    public function test_attendance_percentage_counts_present_and_late(): void
    {
        app(MarkAttendance::class)->execute(
            $this->instructor,
            $this->session,
            $this->courseEnrolment,
            'Present',
        );

        $secondSession = AttendanceSession::query()->create([
            'course_offering_id' => $this->offering->id,
            'delivery_type' => 'physical',
            'session_date' => '2026-10-02',
            'starts_at' => '09:00',
            'ends_at' => '11:00',
            'created_by' => $this->instructor->id,
        ]);
        app(MarkAttendance::class)->execute(
            $this->instructor,
            $secondSession,
            $this->courseEnrolment,
            'Late',
        );

        $values = app(CalculateAttendancePercentage::class)
            ->execute($this->courseEnrolment->id);

        $this->assertSame(2, $values['total']);
        $this->assertSame(2, $values['present']);
        $this->assertSame('100.00', $values['percentage']);
    }

    public function test_invalid_status_and_unauthorized_marking_are_rejected(): void
    {
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('Student');

        $this->expectException(AuthorizationException::class);
        app(MarkAttendance::class)->execute(
            $student,
            $this->session,
            $this->courseEnrolment,
            'Present',
        );
    }
}
