<?php

namespace App\Livewire\Instructor;

use App\Domain\Assessments\Actions\RecordCourseAssessment;
use App\Domain\Learning\Actions\GradeAssignmentSubmission;
use App\Models\AssessmentComponent;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CourseModule;
use App\Models\CourseOffering;
use App\Models\GradingScale;
use App\Models\StudentCourseEnrolment;
use Livewire\Component;

class LearningManager extends Component
{
    public array $grades = [];

    public array $feedbackText = [];

    public array $assessmentScores = [];

    public array $gradingScaleIds = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('learning.manage'), 403);
    }

    public function gradeSubmission(GradeAssignmentSubmission $service, int $submissionId): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('learning.manage'), 403);
        $validated = $this->validate([
            'grades.'.$submissionId => ['required', 'numeric', 'min:0', 'max:100', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'feedbackText.'.$submissionId => ['nullable', 'string', 'max:5000'],
        ]);
        $submission = AssignmentSubmission::query()->findOrFail($submissionId);

        $service->execute(
            auth()->user(),
            $submission,
            (string) data_get($validated, 'grades.'.$submissionId),
            data_get($validated, 'feedbackText.'.$submissionId),
        );
        session()->flash('status', 'Assignment grade saved.');
    }

    public function submitCourseResult(RecordCourseAssessment $service, int $courseEnrolmentId): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.results.submit'), 403);
        $validated = $this->validate([
            'gradingScaleIds.'.$courseEnrolmentId => ['required', 'integer', 'exists:grading_scales,id'],
            'assessmentScores.'.$courseEnrolmentId => ['required', 'array'],
            'assessmentScores.'.$courseEnrolmentId.'.*' => [
                'required',
                'numeric',
                'min:0',
                'regex:/^\d+(?:\.\d{1,2})?$/',
            ],
        ]);
        $courseEnrolment = StudentCourseEnrolment::query()->findOrFail($courseEnrolmentId);
        $gradingScale = GradingScale::query()->findOrFail(
            data_get($validated, 'gradingScaleIds.'.$courseEnrolmentId),
        );
        $scores = data_get($validated, 'assessmentScores.'.$courseEnrolmentId, []);

        $service->execute(auth()->user(), $courseEnrolment, $scores, $gradingScale);
        session()->flash('status', 'Course result submitted for independent approval.');
    }

    public function render()
    {
        abort_unless(auth()->user()?->hasPermissionTo('learning.manage'), 403);
        $actor = auth()->user();
        $canManageAllOfferings = $actor->hasPermissionTo('academics.structure.manage');
        $offeringScope = fn ($query) => $query->when(
            ! $canManageAllOfferings,
            fn ($scoped) => $scoped->where('instructor_id', $actor->id),
        );
        $offeringIds = CourseOffering::query()
            ->where($offeringScope)
            ->select('id');
        $courseEnrolments = StudentCourseEnrolment::query()
            ->with(['offering.course', 'studentEnrolment.student.user', 'courseResult'])
            ->where('status', 'active')
            ->whereHas('offering', $offeringScope)
            ->orderBy('course_offering_id')
            ->get();

        return view('livewire.instructor.learning-manager', [
            'modules' => CourseModule::query()
                ->with('lessons')
                ->when(
                    ! $canManageAllOfferings,
                    fn ($query) => $query->whereIn(
                        'course_id',
                        CourseOffering::query()
                            ->where('instructor_id', $actor->id)
                            ->select('course_id'),
                    ),
                )
                ->orderBy('sort_order')
                ->get(),
            'assignments' => Assignment::query()
                ->with([
                    'offering.course',
                    'submissions.courseEnrolment.studentEnrolment.student.user',
                    'submissions.feedback',
                ])
                ->whereHas('offering', $offeringScope)
                ->orderBy('course_offering_id')
                ->orderBy('id')
                ->get(),
            'courseEnrolments' => $courseEnrolments,
            'assessmentComponents' => AssessmentComponent::query()
                ->whereIn('course_offering_id', $offeringIds)
                ->where('status', 'active')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->groupBy('course_offering_id'),
            'gradingScales' => GradingScale::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(),
        ]);
    }
}
