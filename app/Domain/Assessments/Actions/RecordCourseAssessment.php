<?php

namespace App\Domain\Assessments\Actions;

use App\Models\AssessmentComponent;
use App\Models\AssessmentComponentScore;
use App\Models\CourseResult;
use App\Models\GradingScale;
use App\Models\StudentCourseEnrolment;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RecordCourseAssessment
{
    public function __construct(
        private readonly CalculateCourseResult $calculateCourseResult,
        private readonly TransitionCourseResult $transitionCourseResult,
    ) {}

    /**
     * @param  array<int|string, string|int|float>  $rawScores
     */
    public function execute(
        User $actor,
        StudentCourseEnrolment $courseEnrolment,
        array $rawScores,
        GradingScale $gradingScale,
    ): CourseResult {
        if (! $actor->hasPermissionTo('academics.results.submit')) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($actor, $courseEnrolment, $rawScores, $gradingScale) {
            $courseEnrolment = StudentCourseEnrolment::query()
                ->with('offering')
                ->lockForUpdate()
                ->findOrFail($courseEnrolment->id);
            $offering = $courseEnrolment->offering;

            if (! $actor->hasPermissionTo('academics.structure.manage')
                && $offering->instructor_id !== $actor->id) {
                throw new AuthorizationException;
            }
            if ($courseEnrolment->status !== 'active' || $offering->status !== 'active') {
                throw ValidationException::withMessages([
                    'course_enrolment' => 'The course enrolment and offering must both be active.',
                ]);
            }

            $gradingScale = GradingScale::query()
                ->whereKey($gradingScale->id)
                ->where('status', 'active')
                ->firstOrFail();
            $components = AssessmentComponent::query()
                ->where('course_offering_id', $offering->id)
                ->where('status', 'active')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($components->isEmpty()) {
                throw ValidationException::withMessages([
                    'assessment_components' => 'Configure assessment components before submitting a result.',
                ]);
            }

            $existingResult = $courseEnrolment->courseResult()->lockForUpdate()->first();
            if ($existingResult && $existingResult->status !== 'draft') {
                throw ValidationException::withMessages([
                    'course_result' => 'Only draft results can be updated and submitted.',
                ]);
            }

            $validated = Validator::make(['scores' => $rawScores], [
                'scores' => ['required', 'array'],
                'scores.*' => ['required', 'numeric', 'min:0', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            ])->validate();

            $submittedComponentIds = array_map('intval', array_keys($validated['scores']));
            $expectedComponentIds = $components->modelKeys();
            sort($submittedComponentIds);
            sort($expectedComponentIds);
            if ($submittedComponentIds !== $expectedComponentIds) {
                throw ValidationException::withMessages([
                    'scores' => 'Provide a score for every active assessment component.',
                ]);
            }

            $componentScores = [];
            foreach ($components as $component) {
                $rawScore = BigDecimal::of((string) $validated['scores'][$component->id]);
                $maximumScore = BigDecimal::of((string) $component->maximum_score);

                if ($maximumScore->isZero() || $rawScore->compareTo($maximumScore) > 0) {
                    throw ValidationException::withMessages([
                        'scores.'.$component->id => 'The score must not exceed the component maximum.',
                    ]);
                }

                AssessmentComponentScore::query()->updateOrCreate(
                    [
                        'assessment_component_id' => $component->id,
                        'student_course_enrolment_id' => $courseEnrolment->id,
                    ],
                    [
                        'graded_by' => $actor->id,
                        'raw_score' => $rawScore->toScale(2)->__toString(),
                    ],
                );
                $componentScores[] = [
                    'weight' => (string) $component->weight,
                    'raw_score' => $rawScore->__toString(),
                    'maximum_score' => (string) $component->maximum_score,
                ];
            }

            $result = $this->calculateCourseResult->execute(
                $courseEnrolment,
                $componentScores,
                $gradingScale,
            );

            return $this->transitionCourseResult->execute($actor, $result, 'submitted');
        });
    }
}
