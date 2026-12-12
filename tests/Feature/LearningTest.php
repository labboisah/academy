<?php

namespace Tests\Feature;

use App\Domain\Learning\Actions\EnrolmentLearningAccess;
use App\Domain\Learning\Actions\GradeAssignmentSubmission;
use App\Domain\Learning\Actions\SubmitAssignment;
use App\Livewire\Instructor\LearningManager;
use App\Livewire\Student\LearningHub;
use App\Models\AcademicBatch;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\CourseOffering;
use App\Models\LearningResource;
use App\Models\LessonContent;
use App\Models\LessonProgress;
use App\Models\Student;
use App\Models\StudentCourseEnrolment;
use App\Models\StudentEnrolment;
use App\Models\User;
use Database\Seeders\AdmissionProgrammeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class LearningTest extends TestCase
{
    use RefreshDatabase;

    protected User $studentUser;

    protected User $instructor;

    protected StudentCourseEnrolment $courseEnrolment;

    protected CourseOffering $offering;

    protected LessonContent $lesson;

    protected LearningResource $resource;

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
        $batch = AcademicBatch::query()->create([
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'name' => 'Batch A',
            'code' => 'A',
            'capacity' => 30,
            'status' => 'active',
        ]);
        $course = Course::query()->create([
            'name' => 'Learning Course',
            'code' => 'LEARN-101',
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
        $module = CourseModule::query()->create([
            'course_id' => $course->id,
            'title' => 'Module 1',
            'sort_order' => 1,
            'status' => 'published',
        ]);
        $this->lesson = LessonContent::query()->create([
            'course_module_id' => $module->id,
            'title' => 'Lesson 1',
            'content_type' => 'text',
            'body' => 'Learning content',
            'sort_order' => 1,
            'status' => 'published',
        ]);
        Storage::fake('private');
        Storage::disk('private')->put('learning/test.pdf', 'private');
        $this->resource = LearningResource::query()->create([
            'lesson_content_id' => $this->lesson->id,
            'title' => 'Study guide',
            'disk' => 'private',
            'path' => 'learning/test.pdf',
            'original_name' => 'study-guide.pdf',
            'mime_type' => 'application/pdf',
            'size' => 7,
            'download_allowed' => true,
        ]);

        $this->studentUser = User::factory()->create(['status' => 'active']);
        $this->studentUser->assignRole('Student');
        $applicant = ApplicantProfile::query()->create([
            'user_id' => $this->studentUser->id,
            'first_name' => 'Learning',
            'last_name' => 'Student',
            'email' => $this->studentUser->email,
            'phone' => '08000000000',
        ]);
        $application = Application::query()->create([
            'applicant_profile_id' => $applicant->id,
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'reference' => 'KBA-LMS',
            'status' => 'Approved',
            'approved_at' => now(),
        ]);
        $student = Student::query()->create([
            'user_id' => $this->studentUser->id,
            'application_id' => $application->id,
            'student_number' => 'KB-LMS',
            'status' => 'active',
            'admitted_at' => now(),
        ]);
        $studentEnrolment = StudentEnrolment::query()->create([
            'student_id' => $student->id,
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);
        $this->courseEnrolment = StudentCourseEnrolment::query()->create([
            'student_enrolment_id' => $studentEnrolment->id,
            'course_offering_id' => $this->offering->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);
    }

    public function test_lesson_and_resource_are_available_to_enrolled_student(): void
    {
        $access = app(EnrolmentLearningAccess::class);

        $this->assertTrue($access->canViewLesson(
            $this->studentUser,
            $this->courseEnrolment,
            $this->lesson,
        ));
        $this->assertTrue($access->canDownloadResource(
            $this->studentUser,
            $this->courseEnrolment,
            $this->resource,
        ));
    }

    public function test_lesson_access_rejects_an_unenrolled_student(): void
    {
        $unenrolledUser = User::factory()->create(['status' => 'active']);
        $unenrolledUser->assignRole('Student');

        $this->expectException(AuthorizationException::class);
        app(EnrolmentLearningAccess::class)->canViewLesson(
            $unenrolledUser,
            $this->courseEnrolment,
            $this->lesson,
        );
    }

    public function test_private_resource_download_rejects_disabled_download(): void
    {
        $this->resource->update(['download_allowed' => false]);

        $this->expectException(AuthorizationException::class);
        app(EnrolmentLearningAccess::class)->canDownloadResource(
            $this->studentUser,
            $this->courseEnrolment,
            $this->resource,
        );
    }

    public function test_lesson_progress_is_unique_per_enrolment_and_lesson(): void
    {
        LessonProgress::query()->create([
            'student_course_enrolment_id' => $this->courseEnrolment->id,
            'lesson_content_id' => $this->lesson->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $this->expectException(QueryException::class);
        LessonProgress::query()->create([
            'student_course_enrolment_id' => $this->courseEnrolment->id,
            'lesson_content_id' => $this->lesson->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    public function test_assignment_accepts_duplicate_submission_update_and_late_policy(): void
    {
        $assignment = Assignment::query()->create([
            'course_offering_id' => $this->offering->id,
            'lesson_content_id' => $this->lesson->id,
            'title' => 'Practical',
            'instructions' => 'Submit work',
            'due_at' => now()->addDay(),
            'allow_late' => false,
            'status' => 'published',
        ]);

        $first = app(SubmitAssignment::class)->execute(
            $this->studentUser,
            $assignment,
            $this->courseEnrolment,
            'First answer',
        );
        $second = app(SubmitAssignment::class)->execute(
            $this->studentUser,
            $assignment,
            $this->courseEnrolment,
            'Updated answer',
        );

        $this->assertSame($first->id, $second->id);
        $this->assertSame('Updated answer', $second->answer_text);

        $assignment->update(['due_at' => now()->subMinute()]);
        $this->expectException(ValidationException::class);
        app(SubmitAssignment::class)->execute(
            $this->studentUser,
            $assignment,
            $this->courseEnrolment,
            'Too late',
        );
    }

    public function test_assignment_rejects_submission_from_other_offering(): void
    {
        $otherCourse = Course::query()->create([
            'name' => 'Other',
            'code' => 'OTHER-LMS',
            'status' => 'active',
        ]);
        $otherOffering = CourseOffering::query()->create([
            'course_id' => $otherCourse->id,
            'academic_batch_id' => $this->offering->academic_batch_id,
            'delivery_mode' => 'online',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
            'status' => 'active',
        ]);
        $assignment = Assignment::query()->create([
            'course_offering_id' => $otherOffering->id,
            'title' => 'Other assignment',
            'instructions' => 'Submit',
            'allow_late' => false,
            'status' => 'published',
        ]);

        $this->expectException(ValidationException::class);
        app(SubmitAssignment::class)->execute(
            $this->studentUser,
            $assignment,
            $this->courseEnrolment,
            'Answer',
        );
    }

    public function test_resource_route_requires_enrolment_and_file_access(): void
    {
        $this->actingAs($this->studentUser)
            ->get(route('learning.resources.download', [
                'resource' => $this->resource,
                'enrolment' => $this->courseEnrolment->id,
            ]))
            ->assertOk();
    }

    public function test_student_navigation_exposes_student_pages_without_admin_links(): void
    {
        $this->actingAs($this->studentUser)
            ->get(route('student.learning'))
            ->assertOk()
            ->assertSee('My invoices')
            ->assertSee('Certificates')
            ->assertDontSee('Academic structure');
    }

    public function test_student_can_enrol_view_learning_material_and_submit_assignment(): void
    {
        $assignment = Assignment::query()->create([
            'course_offering_id' => $this->offering->id,
            'lesson_content_id' => $this->lesson->id,
            'title' => 'Practical',
            'instructions' => 'Explain the exercise.',
            'allow_late' => false,
            'status' => 'published',
        ]);
        $otherCourse = Course::query()->create([
            'name' => 'Learning Elective',
            'code' => 'LEARN-102',
            'status' => 'active',
        ]);
        $availableOffering = CourseOffering::query()->create([
            'course_id' => $otherCourse->id,
            'academic_batch_id' => $this->offering->academic_batch_id,
            'delivery_mode' => 'online',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
            'status' => 'active',
        ]);

        Livewire::actingAs($this->studentUser)
            ->test(LearningHub::class)
            ->assertSee('Learning content')
            ->assertSee('Study guide')
            ->assertSee('Practical')
            ->call('enrol', $availableOffering->id)
            ->assertHasNoErrors()
            ->set('answers.'.$assignment->id, 'My completed work')
            ->call('submitAssignment', $this->courseEnrolment->id, $assignment->id)
            ->assertHasNoErrors()
            ->assertSee('Your assignment has been submitted.');

        $this->assertDatabaseHas('student_course_enrolments', [
            'student_enrolment_id' => $this->courseEnrolment->student_enrolment_id,
            'course_offering_id' => $availableOffering->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('assignment_submissions', [
            'assignment_id' => $assignment->id,
            'student_course_enrolment_id' => $this->courseEnrolment->id,
            'answer_text' => 'My completed work',
        ]);
    }

    public function test_assignment_submission_requires_the_enrolment_owner(): void
    {
        $assignment = Assignment::query()->create([
            'course_offering_id' => $this->offering->id,
            'lesson_content_id' => $this->lesson->id,
            'title' => 'Private assignment',
            'instructions' => 'Submit work.',
            'allow_late' => false,
            'status' => 'published',
        ]);
        $otherStudent = User::factory()->create(['status' => 'active']);
        $otherStudent->assignRole('Student');

        $this->expectException(AuthorizationException::class);
        app(SubmitAssignment::class)->execute(
            $otherStudent,
            $assignment,
            $this->courseEnrolment,
            'Unauthorized work',
        );
    }

    public function test_assigned_instructor_can_grade_a_submission_from_learning_management(): void
    {
        $assignment = Assignment::query()->create([
            'course_offering_id' => $this->offering->id,
            'lesson_content_id' => $this->lesson->id,
            'title' => 'Graded practical',
            'instructions' => 'Submit the answer.',
            'allow_late' => false,
            'status' => 'published',
        ]);
        $submission = app(SubmitAssignment::class)->execute(
            $this->studentUser,
            $assignment,
            $this->courseEnrolment,
            'Completed answer',
        );

        Livewire::actingAs($this->instructor)
            ->test(LearningManager::class)
            ->set('grades.'.$submission->id, '87.50')
            ->set('feedbackText.'.$submission->id, 'Good work.')
            ->call('gradeSubmission', $submission->id)
            ->assertHasNoErrors()
            ->assertSee('Assignment grade saved.');

        $this->assertDatabaseHas('assignment_feedback', [
            'assignment_submission_id' => $submission->id,
            'instructor_id' => $this->instructor->id,
            'grade' => '87.50',
            'maximum_grade' => '100.00',
            'feedback' => 'Good work.',
        ]);
    }

    public function test_unassigned_instructor_cannot_grade_another_instructors_submission(): void
    {
        $assignment = Assignment::query()->create([
            'course_offering_id' => $this->offering->id,
            'lesson_content_id' => $this->lesson->id,
            'title' => 'Restricted practical',
            'instructions' => 'Submit the answer.',
            'allow_late' => false,
            'status' => 'published',
        ]);
        $submission = app(SubmitAssignment::class)->execute(
            $this->studentUser,
            $assignment,
            $this->courseEnrolment,
            'Completed answer',
        );
        $otherInstructor = User::factory()->create(['status' => 'active']);
        $otherInstructor->assignRole('Instructor');

        $this->expectException(AuthorizationException::class);
        app(GradeAssignmentSubmission::class)->execute(
            $otherInstructor,
            $submission,
            '80',
        );
    }

    public function test_instructor_learning_manager_hides_other_instructors_offerings(): void
    {
        $otherInstructor = User::factory()->create(['status' => 'active']);
        $otherInstructor->assignRole('Instructor');
        $otherCourse = Course::query()->create([
            'name' => 'Restricted course',
            'code' => 'RESTRICTED-101',
            'status' => 'active',
        ]);
        $otherOffering = CourseOffering::query()->create([
            'course_id' => $otherCourse->id,
            'academic_batch_id' => $this->offering->academic_batch_id,
            'instructor_id' => $otherInstructor->id,
            'delivery_mode' => 'online',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
            'status' => 'active',
        ]);
        CourseModule::query()->create([
            'course_id' => $otherCourse->id,
            'title' => 'Restricted module',
            'sort_order' => 1,
            'status' => 'published',
        ]);
        Assignment::query()->create([
            'course_offering_id' => $otherOffering->id,
            'title' => 'Restricted assignment',
            'instructions' => 'Private instructions.',
            'allow_late' => false,
            'status' => 'published',
        ]);

        Livewire::actingAs($this->instructor)
            ->test(LearningManager::class)
            ->assertSee('Module 1')
            ->assertDontSee('Restricted module')
            ->assertDontSee('Restricted assignment')
            ->assertDontSee('Restricted course');
    }
}
