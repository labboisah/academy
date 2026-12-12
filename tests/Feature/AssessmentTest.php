<?php

namespace Tests\Feature;

use App\Domain\Assessments\Actions\AlignexHandshake;
use App\Domain\Assessments\Actions\CalculateCourseResult;
use App\Domain\Assessments\Actions\CreateAssessmentComponent;
use App\Domain\Assessments\Actions\RecordCourseAssessment;
use App\Domain\Assessments\Actions\StartExamAttempt;
use App\Domain\Assessments\Actions\SubmitExamAttempt;
use App\Domain\Assessments\Actions\TransitionCourseResult;
use App\Domain\Assessments\Actions\ValidateAssessmentWeights;
use App\Livewire\Admin\ResultApprovalManager;
use App\Livewire\Instructor\LearningManager;
use App\Models\AcademicBatch;
use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\AlignexExamPackage;
use App\Models\AlignexExternalLink;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\ExamDefinition;
use App\Models\ExamOption;
use App\Models\ExamQuestion;
use App\Models\GradingScale;
use App\Models\GradingScaleItem;
use App\Models\Student;
use App\Models\StudentCourseEnrolment;
use App\Models\StudentEnrolment;
use App\Models\User;
use Database\Seeders\AdmissionProgrammeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AssessmentTest extends TestCase
{
    use RefreshDatabase;

    protected CourseOffering $offering;

    protected StudentCourseEnrolment $courseEnrolment;

    protected ExamDefinition $exam;

    protected Student $student;

    protected User $studentUser;

    protected User $instructor;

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
            'name' => 'Assessment Course',
            'code' => 'ASSESS-101',
            'status' => 'active',
        ]);
        $this->instructor = User::factory()->create(['status' => 'active']);
        $this->instructor->assignRole('Instructor');
        $this->offering = CourseOffering::query()->create([
            'course_id' => $course->id,
            'academic_batch_id' => $batch->id,
            'instructor_id' => $this->instructor->id,
            'delivery_mode' => 'physical',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-15',
            'status' => 'active',
        ]);

        $this->studentUser = User::factory()->create(['status' => 'active']);
        $this->studentUser->assignRole('Student');
        $applicant = ApplicantProfile::query()->create([
            'user_id' => $this->studentUser->id,
            'first_name' => 'Assessment',
            'last_name' => 'Student',
            'email' => $this->studentUser->email,
            'phone' => '08000000000',
        ]);
        $application = Application::query()->create([
            'applicant_profile_id' => $applicant->id,
            'admission_programme_id' => $programme->id,
            'academic_session_id' => $session->id,
            'reference' => 'KBA-ASSESS',
            'status' => 'Approved',
            'approved_at' => now(),
        ]);
        $this->student = Student::query()->create([
            'user_id' => $this->studentUser->id,
            'application_id' => $application->id,
            'student_number' => 'KB-ASSESS',
            'status' => 'active',
            'admitted_at' => now(),
        ]);
        $studentEnrolment = StudentEnrolment::query()->create([
            'student_id' => $this->student->id,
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
        $this->exam = ExamDefinition::query()->create([
            'course_offering_id' => $this->offering->id,
            'title' => 'Final Exam',
            'duration_minutes' => 60,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(2),
            'attempt_limit' => 1,
            'randomize' => false,
            'status' => 'published',
        ]);
    }

    public function test_assessment_weights_must_total_one_hundred(): void
    {
        app(ValidateAssessmentWeights::class)->execute([
            ['weight' => '40'],
            ['weight' => '30'],
            ['weight' => '30'],
        ]);

        $this->expectException(ValidationException::class);
        app(ValidateAssessmentWeights::class)->execute([
            ['weight' => '40'],
            ['weight' => '30'],
        ]);
    }

    public function test_exam_attempt_enforces_window_and_attempt_limit(): void
    {
        $attempt = app(StartExamAttempt::class)->execute($this->exam, $this->courseEnrolment);
        $active = app(StartExamAttempt::class)->execute($this->exam, $this->courseEnrolment);
        $this->assertSame($attempt->id, $active->id);

        $attempt->update(['status' => 'submitted', 'submitted_at' => now()]);
        $this->expectException(ValidationException::class);
        app(StartExamAttempt::class)->execute($this->exam, $this->courseEnrolment);
    }

    public function test_objective_answer_is_graded_and_duplicate_submission_is_idempotent(): void
    {
        $question = ExamQuestion::query()->create([
            'exam_definition_id' => $this->exam->id,
            'question_type' => 'multiple_choice',
            'prompt' => 'What is 2 + 2?',
            'marks' => '5.00',
            'sort_order' => 1,
        ]);
        $correct = ExamOption::query()->create([
            'exam_question_id' => $question->id,
            'option_text' => '4',
            'is_correct' => true,
            'sort_order' => 1,
        ]);

        $attempt = app(StartExamAttempt::class)->execute($this->exam, $this->courseEnrolment);
        $submitted = app(SubmitExamAttempt::class)->execute($attempt, [
            $question->id => ['exam_option_id' => $correct->id],
        ]);

        $this->assertSame('5.00', $submitted->score);
        $duplicate = app(SubmitExamAttempt::class)->execute($attempt, [
            $question->id => ['exam_option_id' => $correct->id],
        ]);
        $this->assertSame($submitted->id, $duplicate->id);
    }

    public function test_exam_attempt_cannot_accept_a_question_from_another_exam(): void
    {
        $otherExam = ExamDefinition::query()->create([
            'course_offering_id' => $this->offering->id,
            'title' => 'Other Exam',
            'duration_minutes' => 60,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(2),
            'attempt_limit' => 1,
            'randomize' => false,
            'status' => 'published',
        ]);
        $foreignQuestion = ExamQuestion::query()->create([
            'exam_definition_id' => $otherExam->id,
            'question_type' => 'multiple_choice',
            'prompt' => 'Question from another exam',
            'marks' => '5.00',
            'sort_order' => 1,
        ]);
        $attempt = app(StartExamAttempt::class)->execute($this->exam, $this->courseEnrolment);

        $this->expectException(ModelNotFoundException::class);
        app(SubmitExamAttempt::class)->execute($attempt, [
            $foreignQuestion->id => ['exam_option_id' => 1],
        ]);
    }

    public function test_course_result_calculation_and_grade_snapshot(): void
    {
        $scale = GradingScale::query()->create([
            'name' => 'Standard',
            'code' => 'STANDARD',
            'minimum_score' => '0',
            'maximum_score' => '100',
            'status' => 'active',
        ]);
        GradingScaleItem::query()->create([
            'grading_scale_id' => $scale->id,
            'grade' => 'A',
            'minimum_score' => '70',
            'maximum_score' => '100',
            'sort_order' => 1,
        ]);

        $result = app(CalculateCourseResult::class)->execute(
            $this->courseEnrolment,
            [
                ['weight' => '40', 'raw_score' => '30', 'maximum_score' => '40'],
                ['weight' => '60', 'raw_score' => '54', 'maximum_score' => '60'],
            ],
            $scale,
        );

        $this->assertSame('84.00', $result->raw_score);
        $this->assertSame('A', $result->grade);
        $this->assertSame('A|STANDARD', $result->grade_snapshot);
    }

    public function test_result_publication_requires_approval_separation(): void
    {
        $scale = GradingScale::query()->create([
            'name' => 'Standard',
            'code' => 'STANDARD',
            'minimum_score' => '0',
            'maximum_score' => '100',
            'status' => 'active',
        ]);
        $result = app(CalculateCourseResult::class)->execute(
            $this->courseEnrolment,
            [['weight' => '100', 'raw_score' => '80', 'maximum_score' => '100']],
            $scale,
        );
        $submitted = app(TransitionCourseResult::class)->execute(
            $this->instructor,
            $result,
            'submitted',
        );
        $this->assertSame('submitted', $submitted->status);

        try {
            app(TransitionCourseResult::class)->execute(
                $this->instructor,
                $submitted,
                'approved',
            );
            $this->fail('The result submitter must not approve their own result.');
        } catch (AuthorizationException) {
            $this->assertSame('submitted', $submitted->refresh()->status);
        }

        $approver = User::factory()->create(['status' => 'active']);
        $approver->assignRole('Academy Admin');
        $approval = Livewire::actingAs($approver)->test(ResultApprovalManager::class);
        $approval->set('reasons.'.$result->id, 'Independent review completed')
            ->call('approve', $result->id)
            ->assertHasNoErrors();
        $approved = $result->fresh();
        $this->assertSame('approved', $approved->status);
        $this->assertDatabaseHas('result_corrections', [
            'course_result_id' => $result->id,
            'from_status' => 'submitted',
            'to_status' => 'approved',
        ]);

        $approval->call('publish', $result->id)
            ->assertHasNoErrors()
            ->assertSee('Course result published.');
        $published = $result->refresh();
        $this->assertSame('published', $published->status);
    }

    public function test_course_result_rejects_a_component_with_zero_maximum_score(): void
    {
        $scale = GradingScale::query()->create([
            'name' => 'Standard',
            'code' => 'STANDARD',
            'minimum_score' => '0',
            'maximum_score' => '100',
            'status' => 'active',
        ]);

        $this->expectException(ValidationException::class);
        app(CalculateCourseResult::class)->execute(
            $this->courseEnrolment,
            [['weight' => '100', 'raw_score' => '0', 'maximum_score' => '0']],
            $scale,
        );
    }

    public function test_instructor_records_component_scores_and_submits_a_course_result(): void
    {
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $continuousAssessment = app(CreateAssessmentComponent::class)->execute(
            $admin,
            $this->offering,
            'Continuous assessment',
            'ca',
            '40',
            '40',
        );
        $finalExam = app(CreateAssessmentComponent::class)->execute(
            $admin,
            $this->offering,
            'Final exam',
            'exam',
            '60',
            '60',
        );
        $scale = GradingScale::query()->create([
            'name' => 'Standard',
            'code' => 'STANDARD',
            'minimum_score' => '0',
            'maximum_score' => '100',
            'status' => 'active',
        ]);
        GradingScaleItem::query()->create([
            'grading_scale_id' => $scale->id,
            'grade' => 'A',
            'minimum_score' => '70',
            'maximum_score' => '100',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->instructor)
            ->test(LearningManager::class)
            ->set('gradingScaleIds.'.$this->courseEnrolment->id, $scale->id)
            ->set('assessmentScores.'.$this->courseEnrolment->id.'.'.$continuousAssessment->id, '30')
            ->set('assessmentScores.'.$this->courseEnrolment->id.'.'.$finalExam->id, '54')
            ->call('submitCourseResult', $this->courseEnrolment->id)
            ->assertHasNoErrors();
        $result = $this->courseEnrolment->refresh()->courseResult;

        $this->assertNotNull($result);
        $this->assertSame('submitted', $result->status);
        $this->assertSame('84.00', $result->raw_score);
        $this->assertSame('A', $result->grade);
        $this->assertDatabaseHas('assessment_component_scores', [
            'assessment_component_id' => $continuousAssessment->id,
            'student_course_enrolment_id' => $this->courseEnrolment->id,
            'graded_by' => $this->instructor->id,
            'raw_score' => '30.00',
        ]);
    }

    public function test_instructor_cannot_submit_component_scores_for_another_offering(): void
    {
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $component = app(CreateAssessmentComponent::class)->execute(
            $admin,
            $this->offering,
            'Final',
            'exam',
            '100',
            '100',
        );
        $otherInstructor = User::factory()->create(['status' => 'active']);
        $otherInstructor->assignRole('Instructor');
        $scale = GradingScale::query()->create([
            'name' => 'Standard',
            'code' => 'STANDARD',
            'minimum_score' => '0',
            'maximum_score' => '100',
            'status' => 'active',
        ]);

        $this->expectException(AuthorizationException::class);
        app(RecordCourseAssessment::class)->execute(
            $otherInstructor,
            $this->courseEnrolment,
            [$component->id => '80'],
            $scale,
        );
    }

    public function test_active_assessment_component_weights_cannot_exceed_one_hundred_percent(): void
    {
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Academy Admin');
        $service = app(CreateAssessmentComponent::class);
        $service->execute($admin, $this->offering, 'Coursework', 'ca', '70', '100');

        $this->expectException(ValidationException::class);
        $service->execute($admin, $this->offering, 'Exam', 'exam', '40', '100');
    }

    public function test_alignex_candidate_and_exam_sync_uses_signed_http_requests(): void
    {
        config([
            'alignex.base_url' => 'https://alignex.test',
            'alignex.integration_secret' => 'academy-alignex-secret',
            'alignex.organization_id' => 12,
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://alignex.test/api/integrations/kernelbridge/candidates' => Http::response([
                'candidate' => ['id' => '01ALIGNEXCANDIDATE'],
            ]),
            'https://alignex.test/api/integrations/kernelbridge/exams' => Http::response([
                'exam' => ['id' => '01ALIGNEXEXAM'],
            ]),
        ]);

        app(AlignexHandshake::class)->syncExam($this->exam);

        $this->assertSame('01ALIGNEXEXAM', $this->exam->refresh()->alignex_exam_id);
        $this->assertSame('synced', $this->exam->alignex_sync_status);
        $this->assertDatabaseHas('alignex_external_links', [
            'subject_type' => Student::class,
            'subject_id' => $this->student->id,
            'alignex_resource_type' => 'candidate',
            'alignex_resource_id' => '01ALIGNEXCANDIDATE',
        ]);
        Http::assertSentCount(2);
    }

    public function test_alignex_signed_result_callback_updates_course_result_and_replay_is_safe(): void
    {
        config(['alignex.integration_secret' => 'academy-alignex-secret']);
        AlignexExternalLink::query()->create([
            'subject_type' => ExamDefinition::class,
            'subject_id' => $this->exam->id,
            'alignex_resource_type' => 'exam',
            'alignex_resource_id' => '01ALIGNEXEXAM',
            'status' => 'synced',
            'last_synced_at' => now(),
        ]);
        AlignexExternalLink::query()->create([
            'subject_type' => Student::class,
            'subject_id' => $this->student->id,
            'alignex_resource_type' => 'candidate',
            'alignex_resource_id' => '01ALIGNEXCANDIDATE',
            'status' => 'synced',
            'last_synced_at' => now(),
        ]);

        $payload = [
            'package_id' => 'KBA-PKG-CALLBACK',
            'event_id' => 'alignex-result-01ATTEMPT',
            'attempt_id' => '01ATTEMPT',
            'exam_id' => '01ALIGNEXEXAM',
            'candidate_id' => '01ALIGNEXCANDIDATE',
            'external_exam_id' => (string) $this->exam->id,
            'external_candidate_id' => (string) $this->student->id,
            'status' => 'submitted',
            'result_status' => 'passed',
            'score' => '82.50',
            'total_marks' => '100.00',
            'percentage' => '82.50',
            'grade' => 'A',
            'grade_snapshot' => 'A|ALIGNEX',
            'submitted_at' => now()->toIso8601String(),
        ];
        AlignexExamPackage::query()->create([
            'exam_definition_id' => $this->exam->id,
            'student_course_enrolment_id' => $this->courseEnrolment->id,
            'package_id' => 'KBA-PKG-CALLBACK',
            'package_hash' => str_repeat('a', 64),
            'alignex_exam_id' => '01ALIGNEXEXAM',
            'alignex_candidate_id' => '01ALIGNEXCANDIDATE',
            'alignex_attempt_id' => '01ATTEMPT',
            'launch_url' => 'https://alignex.test/exam/login',
            'return_url' => 'https://academy.test/student/assessments/1/return',
            'status' => 'confirmed',
            'acknowledged_at' => now(),
            'started_at' => now(),
            'expires_at' => now()->addHour(),
        ]);
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $signature = 't='.$timestamp.',v1='.hash_hmac(
            'sha256',
            $timestamp.'.'.$body,
            'academy-alignex-secret',
        );

        $this->call('POST', '/webhooks/alignex/results', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_KERNELBRIDGE_SIGNATURE' => $signature,
        ], $body)->assertOk();

        $this->call('POST', '/webhooks/alignex/results', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_KERNELBRIDGE_SIGNATURE' => $signature,
        ], $body)->assertOk();

        $this->assertDatabaseHas('course_results', [
            'student_course_enrolment_id' => $this->courseEnrolment->id,
            'raw_score' => '82.50',
            'maximum_score' => '100.00',
            'grade' => 'A',
            'alignex_attempt_id' => '01ATTEMPT',
            'alignex_exam_id' => '01ALIGNEXEXAM',
        ]);
        $this->assertDatabaseHas('alignex_exam_packages', [
            'package_id' => 'KBA-PKG-CALLBACK',
            'status' => 'submitted',
            'alignex_attempt_id' => '01ATTEMPT',
        ]);

        $changedPayload = $payload;
        $changedPayload['score'] = '40.00';
        $changedBody = json_encode($changedPayload, JSON_THROW_ON_ERROR);
        $changedSignature = 't='.$timestamp.',v1='.hash_hmac(
            'sha256',
            $timestamp.'.'.$changedBody,
            'academy-alignex-secret',
        );
        $this->call('POST', '/webhooks/alignex/results', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_KERNELBRIDGE_SIGNATURE' => $changedSignature,
        ], $changedBody)->assertConflict();
    }

    public function test_signed_browser_return_does_not_write_unverified_result(): void
    {
        config(['alignex.integration_secret' => 'academy-alignex-secret']);
        $package = AlignexExamPackage::query()->create([
            'exam_definition_id' => $this->exam->id,
            'student_course_enrolment_id' => $this->courseEnrolment->id,
            'package_id' => 'KBA-PKG-RETURN',
            'package_hash' => str_repeat('b', 64),
            'alignex_exam_id' => '01ALIGNEXEXAM',
            'alignex_candidate_id' => '01ALIGNEXCANDIDATE',
            'alignex_attempt_id' => '01ATTEMPT-RETURN',
            'launch_url' => 'https://alignex.test/exam/login',
            'return_url' => 'https://academy.test/student/assessments/1/return',
            'status' => 'confirmed',
            'acknowledged_at' => now(),
            'started_at' => now(),
            'expires_at' => now()->addHour(),
        ]);
        $payload = [
            'package_id' => $package->package_id,
            'attempt_id' => $package->alignex_attempt_id,
            'exam_id' => $package->alignex_exam_id,
            'candidate_id' => '01ALIGNEXCANDIDATE',
        ];
        $rawPayload = http_build_query($payload, '', '&', PHP_QUERY_RFC3986);
        $timestamp = (string) now()->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.$rawPayload, 'academy-alignex-secret');

        $this->actingAs($this->studentUser)
            ->get('/student/assessments/'.$this->exam->id.'/return?'.$rawPayload.'&t='.$timestamp.'&v1='.$signature)
            ->assertRedirect(route('student.assessments.result', ['exam' => $this->exam->id]));

        $this->assertDatabaseCount('course_results', 0);
        $this->assertSame('confirmed', $package->refresh()->status);
    }

    public function test_alignex_candidate_package_is_prepared_and_acknowledged(): void
    {
        config([
            'alignex.base_url' => 'https://alignex.test',
            'alignex.integration_secret' => 'academy-alignex-secret',
            'alignex.organization_id' => 12,
            'app.url' => 'http://academy.test',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://alignex.test/api/integrations/kernelbridge/packages' => function ($request) {
                $payload = json_decode($request->body(), true);

                return Http::response([
                    'status' => 'acknowledged',
                    'package_id' => $payload['package_id'],
                    'exam_id' => '01ALIGNEXEXAM',
                    'candidate_id' => '01ALIGNEXCANDIDATE',
                    'attempt_id' => '01ALIGNEXATTEMPT',
                    'package_hash' => $payload['package_hash'],
                    'launch_url' => 'https://alignex.test/exam/login',
                ]);
            },
            'https://alignex.test/api/integrations/kernelbridge/packages/*' => function ($request) {
                $payload = json_decode($request->body(), true);

                return Http::response([
                    'status' => 'confirmed',
                    'package_id' => $payload['package_id'],
                    'exam_id' => '01ALIGNEXEXAM',
                    'candidate_id' => '01ALIGNEXCANDIDATE',
                    'attempt_id' => '01ALIGNEXATTEMPT',
                    'launch_url' => 'https://alignex.test/exam/login#launch_token='.str_repeat('x', 64),
                ]);
            },
        ]);

        $question = ExamQuestion::query()->create([
            'exam_definition_id' => $this->exam->id,
            'question_type' => 'multiple_choice',
            'prompt' => 'Which is correct?',
            'marks' => '5.00',
            'sort_order' => 1,
        ]);
        ExamOption::query()->create([
            'exam_question_id' => $question->id,
            'option_text' => 'Correct',
            'is_correct' => true,
            'sort_order' => 1,
        ]);

        $package = app(AlignexHandshake::class)->prepareCandidatePackage(
            $this->exam,
            $this->courseEnrolment,
        );

        $this->assertSame('acknowledged', $package->status);
        $this->assertSame('01ALIGNEXEXAM', $package->alignex_exam_id);
        $this->assertSame('01ALIGNEXATTEMPT', $package->alignex_attempt_id);
        $this->assertSame('01ALIGNEXCANDIDATE', $package->alignex_candidate_id);
        $this->assertDatabaseHas('alignex_exam_packages', [
            'exam_definition_id' => $this->exam->id,
            'student_course_enrolment_id' => $this->courseEnrolment->id,
            'status' => 'acknowledged',
        ]);
        $confirmedPackage = app(AlignexHandshake::class)->confirmCandidatePackage($package);
        $this->assertSame('confirmed', $confirmedPackage->status);
        $this->assertStringContainsString('#launch_token=', $confirmedPackage->launch_url);
        Http::assertSentCount(2);
    }

    public function test_alignex_result_callback_rejects_forged_signature(): void
    {
        config(['alignex.integration_secret' => 'academy-alignex-secret']);
        $body = json_encode(['event_id' => 'forged', 'exam_id' => 'missing'], JSON_THROW_ON_ERROR);

        $this->call('POST', '/webhooks/alignex/results', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_KERNELBRIDGE_SIGNATURE' => 'invalid',
        ], $body)->assertUnauthorized();
    }
}
