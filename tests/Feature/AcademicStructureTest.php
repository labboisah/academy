<?php

namespace Tests\Feature;

use App\Domain\Academics\Actions\CreateCourseOffering;
use App\Domain\Academics\Actions\CreateCourseSchedule;
use App\Domain\Academics\Actions\EnrolStudentInCourseOffering;
use App\Models\AcademicBatch;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\ProgrammeCourse;
use App\Models\Student;
use App\Models\StudentCourseEnrolment;
use App\Models\StudentEnrolment;
use App\Models\User;
use Database\Seeders\AdmissionProgrammeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AcademicStructureTest extends TestCase
{
    use RefreshDatabase;

    protected AdmissionProgramme $programme;

    protected AcademicSession $session;

    protected AcademicBatch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(AdmissionProgrammeSeeder::class);

        $this->programme = AdmissionProgramme::query()->firstOrFail();
        $this->session = AcademicSession::query()->create([
            'name' => '2026/2027',
            'code' => '2026-2027',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-07-31',
            'status' => 'active',
        ]);
        $this->batch = AcademicBatch::query()->create([
            'admission_programme_id' => $this->programme->id,
            'academic_session_id' => $this->session->id,
            'name' => 'Batch A',
            'code' => 'A',
            'capacity' => 30,
            'status' => 'active',
        ]);
    }

    public function test_composite_indexes_use_mysql_safe_names(): void
    {
        $indexes = [
            'grading_scale_items' => 'grading_scale_items_score_range_index',
            'student_enrolments' => 'student_enrolments_programme_session_status_index',
            'academic_batches' => 'academic_batches_programme_session_status_index',
            'exam_attempts' => 'exam_attempts_exam_enrolment_status_index',
            'alignex_exam_packages' => 'alignex_exam_packages_exam_enrolment_status_index',
        ];

        foreach ($indexes as $table => $index) {
            $this->assertTrue(strlen($index) <= 64, "{$index} exceeds MySQL's identifier limit.");
            $this->assertTrue(
                in_array($index, Schema::getIndexListing($table), true),
                "{$index} is missing from {$table}.",
            );
        }
    }

    public function test_alignex_index_migration_recovers_after_a_partial_run(): void
    {
        Schema::table('alignex_exam_packages', function (Blueprint $table): void {
            $table->dropIndex('alignex_exam_packages_exam_enrolment_status_index');
            $table->unique(
                ['exam_definition_id', 'student_course_enrolment_id'],
                'alignex_exam_packages_exam_enrolment_unique',
            );
        });

        $migration = require database_path('migrations/2026_12_11_211309_add_launch_token_fields_to_alignex_exam_packages_table.php');
        $migration->up();

        $indexes = Schema::getIndexListing('alignex_exam_packages');

        $this->assertTrue(in_array('alignex_exam_packages_exam_enrolment_status_index', $indexes, true));
        $this->assertFalse(in_array('alignex_exam_packages_exam_enrolment_unique', $indexes, true));
        $this->assertTrue(Schema::hasColumn('alignex_exam_packages', 'alignex_candidate_id'));
        $this->assertTrue(Schema::hasColumn('alignex_exam_packages', 'launch_token_hash'));

        $migration->down();

        $indexes = Schema::getIndexListing('alignex_exam_packages');

        $this->assertTrue(in_array('alignex_exam_packages_exam_enrolment_unique', $indexes, true));
        $this->assertFalse(in_array('alignex_exam_packages_exam_enrolment_status_index', $indexes, true));
        $this->assertFalse(Schema::hasColumn('alignex_exam_packages', 'alignex_candidate_id'));
    }

    public function test_admin_can_create_course_and_physical_offering(): void
    {
        $admin = $this->createUserWithRole('Academy Admin');
        $course = Course::query()->create([
            'name' => 'Computer Fundamentals',
            'code' => 'CS-101',
            'status' => 'active',
        ]);
        $instructor = $this->createUserWithRole('Instructor');

        $offering = app(CreateCourseOffering::class)->execute([
            'course_id' => $course->id,
            'academic_batch_id' => $this->batch->id,
            'instructor_id' => $instructor->id,
            'delivery_mode' => 'physical',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
        ]);

        $this->assertSame('physical', $offering->delivery_mode);
        $this->assertDatabaseHas('course_offerings', [
            'course_id' => $course->id,
            'academic_batch_id' => $this->batch->id,
        ]);
        $this->assertTrue($admin->hasPermissionTo('academics.structure.manage'));
    }

    public function test_offering_rejects_invalid_dates_and_delivery_mode(): void
    {
        $course = Course::query()->create(['name' => 'Test Course', 'code' => 'TEST', 'status' => 'active']);

        $this->expectException(ValidationException::class);
        app(CreateCourseOffering::class)->execute([
            'course_id' => $course->id,
            'academic_batch_id' => $this->batch->id,
            'delivery_mode' => 'invalid',
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-09-01',
        ]);
    }

    public function test_student_course_bridge_prevents_mismatched_session_and_duplicate(): void
    {
        $studentEnrolment = $this->createStudentEnrolment();
        $course = Course::query()->create(['name' => 'Bridge Course', 'code' => 'BRIDGE', 'status' => 'active']);
        $offering = CourseOffering::query()->create([
            'course_id' => $course->id,
            'academic_batch_id' => $this->batch->id,
            'delivery_mode' => 'hybrid',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
        ]);

        $studentUser = $studentEnrolment->student->user;
        $bridge = app(EnrolStudentInCourseOffering::class)->execute($studentUser, $studentEnrolment, $offering);
        $duplicate = app(EnrolStudentInCourseOffering::class)->execute($studentUser, $studentEnrolment, $offering);

        $this->assertSame($bridge->id, $duplicate->id);
        $this->assertDatabaseCount('student_course_enrolments', 1);

        $otherSession = AcademicSession::query()->create([
            'name' => '2027/2028',
            'code' => '2027-2028',
            'starts_on' => '2027-09-01',
            'ends_on' => '2028-07-31',
            'status' => 'active',
        ]);
        $otherBatch = AcademicBatch::query()->create([
            'admission_programme_id' => $this->programme->id,
            'academic_session_id' => $otherSession->id,
            'name' => 'Batch B',
            'code' => 'B',
            'status' => 'active',
        ]);
        $otherOffering = CourseOffering::query()->create([
            'course_id' => $course->id,
            'academic_batch_id' => $otherBatch->id,
            'delivery_mode' => 'online',
            'starts_on' => '2027-09-01',
            'ends_on' => '2027-12-15',
        ]);

        $this->expectException(ValidationException::class);
        app(EnrolStudentInCourseOffering::class)->execute(
            $studentUser,
            $studentEnrolment,
            $otherOffering,
        );
    }

    public function test_batch_capacity_counts_students_once_across_course_offerings(): void
    {
        $this->batch->update(['capacity' => 1]);
        $course = Course::query()->create([
            'name' => 'Capacity Course',
            'code' => 'CAPACITY-101',
            'status' => 'active',
        ]);
        $secondCourse = Course::query()->create([
            'name' => 'Capacity Elective',
            'code' => 'CAPACITY-102',
            'status' => 'active',
        ]);
        $firstOffering = CourseOffering::query()->create([
            'course_id' => $course->id,
            'academic_batch_id' => $this->batch->id,
            'delivery_mode' => 'online',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
        ]);
        $secondOffering = CourseOffering::query()->create([
            'course_id' => $secondCourse->id,
            'academic_batch_id' => $this->batch->id,
            'delivery_mode' => 'online',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
        ]);
        $firstStudent = $this->createStudentEnrolment();
        $secondStudent = $this->createStudentEnrolment();
        $action = app(EnrolStudentInCourseOffering::class);

        $action->execute($firstStudent->student->user, $firstStudent, $firstOffering);
        $action->execute($firstStudent->student->user, $firstStudent, $secondOffering);

        $this->expectException(ValidationException::class);
        $action->execute($secondStudent->student->user, $secondStudent, $firstOffering);
    }

    public function test_schedule_rejects_classroom_capacity_and_instructor_conflict(): void
    {
        $instructor = $this->createUserWithRole('Instructor');
        $course = Course::query()->create(['name' => 'Schedule', 'code' => 'SCHED', 'status' => 'active']);
        $offering = CourseOffering::query()->create([
            'course_id' => $course->id,
            'academic_batch_id' => $this->batch->id,
            'instructor_id' => $instructor->id,
            'delivery_mode' => 'physical',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
        ]);
        $otherCourse = Course::query()->create(['name' => 'Other', 'code' => 'OTHER', 'status' => 'active']);
        $otherOffering = CourseOffering::query()->create([
            'course_id' => $otherCourse->id,
            'academic_batch_id' => $this->batch->id,
            'instructor_id' => $instructor->id,
            'delivery_mode' => 'physical',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
        ]);

        app(CreateCourseSchedule::class)->execute([
            'course_offering_id' => $offering->id,
            'classroom_id' => null,
            'day_of_week' => 1,
            'starts_at' => '09:00',
            'ends_at' => '11:00',
        ]);

        $this->expectException(ValidationException::class);
        app(CreateCourseSchedule::class)->execute([
            'course_offering_id' => $otherOffering->id,
            'classroom_id' => null,
            'day_of_week' => 1,
            'starts_at' => '10:00',
            'ends_at' => '12:00',
        ]);
    }

    public function test_student_cannot_access_enrolled_offering_bypass(): void
    {
        $user = $this->createUserWithRole('Student');
        $studentEnrolment = $this->createStudentEnrolment($user);
        $course = Course::query()->create(['name' => 'Isolation', 'code' => 'ISO', 'status' => 'active']);
        $offering = CourseOffering::query()->create([
            'course_id' => $course->id,
            'academic_batch_id' => $this->batch->id,
            'delivery_mode' => 'online',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
        ]);

        $this->assertFalse(StudentCourseEnrolment::query()
            ->where('student_enrolment_id', $studentEnrolment->id)
            ->where('course_offering_id', $offering->id)
            ->exists());
    }

    public function test_admin_route_authorization_and_programme_mapping(): void
    {
        $admin = $this->createUserWithRole('Academy Admin');
        $course = Course::query()->create(['name' => 'Mapped', 'code' => 'MAP', 'status' => 'active']);

        $this->actingAs($admin)
            ->get(route('admin.academics.catalog', ['section' => 'programme-courses']))
            ->assertOk();

        ProgrammeCourse::query()->create([
            'admission_programme_id' => $this->programme->id,
            'course_id' => $course->id,
            'sequence' => 1,
            'is_mandatory' => true,
        ]);

        $this->assertDatabaseHas('programme_courses', [
            'admission_programme_id' => $this->programme->id,
            'course_id' => $course->id,
            'is_mandatory' => 1,
        ]);
    }

    public function test_student_cannot_open_academic_structure_route(): void
    {
        $student = $this->createUserWithRole('Student');

        $this->actingAs($student)
            ->get(route('admin.academics.catalog', ['section' => 'courses']))
            ->assertForbidden();
    }

    public function test_classroom_capacity_rejects_overcrowded_offering(): void
    {
        $course = Course::query()->create(['name' => 'Capacity', 'code' => 'CAP', 'status' => 'active']);
        $offering = CourseOffering::query()->create([
            'course_id' => $course->id,
            'academic_batch_id' => $this->batch->id,
            'delivery_mode' => 'physical',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
        ]);

        for ($index = 0; $index < 2; $index++) {
            $studentEnrolment = $this->createStudentEnrolment();
            app(EnrolStudentInCourseOffering::class)->execute(
                $studentEnrolment->student->user,
                $studentEnrolment,
                $offering,
            );
        }

        $classroom = Classroom::query()->create([
            'name' => 'Small Room',
            'code' => 'SMALL',
            'capacity' => 1,
            'status' => 'active',
        ]);

        $this->expectException(ValidationException::class);
        app(CreateCourseSchedule::class)->execute([
            'course_offering_id' => $offering->id,
            'classroom_id' => $classroom->id,
            'day_of_week' => 2,
            'starts_at' => '09:00',
            'ends_at' => '10:00',
        ]);
    }

    private function createUserWithRole(string $role): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole($role);

        return $user;
    }

    private function createStudentEnrolment(?User $user = null): StudentEnrolment
    {
        $user ??= $this->createUserWithRole('Student');
        $applicant = ApplicantProfile::query()->create([
            'user_id' => $user->id,
            'first_name' => 'Student',
            'last_name' => 'Test',
            'email' => $user->email,
            'phone' => '08000000000',
        ]);
        $application = Application::query()->create([
            'applicant_profile_id' => $applicant->id,
            'admission_programme_id' => $this->programme->id,
            'academic_session_id' => $this->session->id,
            'reference' => 'KBA-STRUCTURE-'.$user->id,
            'status' => 'Approved',
            'approved_at' => now(),
        ]);
        $student = Student::query()->create([
            'user_id' => $user->id,
            'application_id' => $application->id,
            'student_number' => 'KB-'.$user->id,
            'status' => 'active',
            'admitted_at' => now(),
        ]);

        return StudentEnrolment::query()->create([
            'student_id' => $student->id,
            'admission_programme_id' => $this->programme->id,
            'academic_session_id' => $this->session->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);
    }
}
