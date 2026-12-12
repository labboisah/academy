<?php

namespace App\Domain\Assessments\Actions;

use App\Models\CourseResult;
use App\Models\GradingScale;
use App\Models\GradingScaleItem;
use App\Models\StudentCourseEnrolment;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Validation\ValidationException;

class CalculateCourseResult
{
    public function execute(
        StudentCourseEnrolment $courseEnrolment,
        array $componentScores,
        GradingScale $gradingScale,
    ): CourseResult {
        $totalWeight = BigDecimal::of('0');
        $weightedScore = BigDecimal::of('0');

        foreach ($componentScores as $score) {
            $weight = BigDecimal::of((string) $score['weight']);
            $raw = BigDecimal::of((string) $score['raw_score']);
            $maximum = BigDecimal::of((string) $score['maximum_score']);

            if ($raw->isNegative() || $maximum->isNegative() || $maximum->isZero()
                || $raw->compareTo($maximum) > 0) {
                throw ValidationException::withMessages([
                    'raw_score' => 'Raw scores must be within their maximum score.',
                ]);
            }
            $weightedScore = $weightedScore->plus(
                $raw->dividedBy($maximum, 4, RoundingMode::HalfUp)
                    ->multipliedBy($weight)
            );
            $totalWeight = $totalWeight->plus($weight);
        }

        if (! $totalWeight->isEqualTo(BigDecimal::of('100'))) {
            throw ValidationException::withMessages([
                'weight' => 'Assessment component weights must total exactly 100%.',
            ]);
        }

        $rawScore = $weightedScore->toScale(2, RoundingMode::HalfUp);
        $gradeItem = GradingScaleItem::query()
            ->where('grading_scale_id', $gradingScale->id)
            ->where('minimum_score', '<=', $rawScore->__toString())
            ->where('maximum_score', '>=', $rawScore->__toString())
            ->orderByDesc('minimum_score')
            ->first();

        $result = CourseResult::query()->updateOrCreate(
            ['student_course_enrolment_id' => $courseEnrolment->id],
            [
                'grading_scale_id' => $gradingScale->id,
                'raw_score' => $rawScore->__toString(),
                'maximum_score' => '100.00',
                'grade' => $gradeItem?->grade,
                'grade_snapshot' => $gradeItem?->grade.'|'.$gradingScale->code,
                'status' => 'draft',
                'recalculated_at' => now(),
            ],
        );

        return $result;
    }
}
