<?php

namespace App\Domain\Assessments\Actions;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamOption;
use App\Models\ExamQuestion;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

class SubmitExamAttempt
{
    public function execute(ExamAttempt $attempt, array $answers): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $answers) {
            $attempt = ExamAttempt::query()->lockForUpdate()->findOrFail($attempt->id);

            if ($attempt->status !== 'in_progress') {
                return $attempt;
            }
            $timedOut = now()->greaterThan($attempt->expires_at);
            if (now()->greaterThan($attempt->expires_at)) {
                $attempt->update(['status' => 'timeout']);
            }

            $score = BigDecimal::of('0');
            foreach ($answers as $questionId => $answer) {
                $question = ExamQuestion::query()
                    ->where('exam_definition_id', $attempt->exam_definition_id)
                    ->findOrFail((int) $questionId);
                $awarded = BigDecimal::of('0');
                if ($question->question_type === 'multiple_choice') {
                    $optionId = (int) ($answer['exam_option_id'] ?? 0);
                    $option = ExamOption::query()->find($optionId);
                    if ($option && $option->exam_question_id === $question->id && $option->is_correct) {
                        $awarded = BigDecimal::of((string) $question->marks);
                    }
                }

                ExamAnswer::query()->updateOrCreate(
                    ['exam_attempt_id' => $attempt->id, 'exam_question_id' => $question->id],
                    [
                        'exam_option_id' => $answer['exam_option_id'] ?? null,
                        'text_answer' => $answer['text_answer'] ?? null,
                        'awarded_marks' => $awarded->__toString(),
                        'answered_at' => now(),
                    ],
                );
                $score = $score->plus($awarded);
            }

            $attempt->update([
                'submitted_at' => now(),
                'status' => $timedOut ? 'timeout' : 'submitted',
                'score' => $score->__toString(),
            ]);

            return $attempt->refresh();
        });
    }
}
