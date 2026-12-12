<?php

namespace App\Domain\Assessments\Actions;

use App\Models\AlignexExamPackage;
use App\Models\AlignexExternalLink;
use App\Models\CourseResult;
use App\Models\ExamAttempt;
use App\Models\ExamDefinition;
use App\Models\ExamOption;
use App\Models\ExamQuestion;
use App\Models\Student;
use App\Models\StudentCourseEnrolment;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class AlignexHandshake
{
    public function sign(array $payload): array
    {
        $secret = (string) config('alignex.integration_secret');
        if ($secret === '') {
            throw ValidationException::withMessages([
                'alignex' => 'Alignex integration secret is not configured.',
            ]);
        }

        $timestamp = (string) now()->timestamp;
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $signature = 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        return [
            'body' => $body,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'X-KernelBridge-Signature' => $signature,
            ],
        ];
    }

    public function verifySignature(string $rawBody, ?string $signature): bool
    {
        $secret = (string) config('alignex.integration_secret');
        if ($secret === '' || ! is_string($signature)
            || ! preg_match('/^t=(\d+),v1=([a-f0-9]{64})$/', $signature, $match)) {
            return false;
        }
        if (abs(time() - (int) $match[1]) > 300) {
            return false;
        }

        return hash_equals(
            hash_hmac('sha256', $match[1].'.'.$rawBody, $secret),
            $match[2],
        );
    }

    public function syncCandidate(Student $student): AlignexExternalLink
    {
        $payload = [
            'organization_id' => config('alignex.organization_id'),
            'candidate' => [
                'external_id' => (string) $student->id,
                'candidate_number' => $student->student_number,
                'first_name' => $student->user?->name,
                'last_name' => $student->user?->name,
                'email' => $student->user?->email,
                'phone' => $student->application?->applicant?->phone,
                'status' => 'active',
            ],
        ];
        $signed = $this->sign($payload);
        $response = Http::connectTimeout(3)
            ->timeout((int) config('alignex.timeout_seconds', 10))
            ->withHeaders($signed['headers'])
            ->withBody($signed['body'], 'application/json')
            ->post(rtrim((string) config('alignex.base_url'), '/').'/api/integrations/kernelbridge/candidates');
        $response->throw();
        $data = $response->json();
        $alignexId = (string) ($data['candidate']['id'] ?? '');
        if ($alignexId === '') {
            throw ValidationException::withMessages(['alignex' => 'Alignex did not return a candidate identifier.']);
        }

        return AlignexExternalLink::query()->updateOrCreate(
            [
                'subject_type' => Student::class,
                'subject_id' => $student->id,
                'alignex_resource_type' => 'candidate',
            ],
            [
                'alignex_resource_id' => $alignexId,
                'external_reference' => $student->student_number,
                'status' => 'synced',
                'last_synced_at' => now(),
            ],
        );
    }

    public function syncExam(ExamDefinition $exam): ExamDefinition
    {
        $candidateIds = StudentCourseEnrolment::query()
            ->with(['studentEnrolment.student.user'])
            ->where('course_offering_id', $exam->course_offering_id)
            ->where('status', 'active')
            ->get()
            ->map(function (StudentCourseEnrolment $courseEnrolment) {
                $student = $courseEnrolment->studentEnrolment?->student;
                if (! $student) {
                    return null;
                }
                $link = $this->syncCandidate($student);

                return $link->alignex_resource_id;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        $payload = [
            'organization_id' => config('alignex.organization_id'),
            'exam' => [
                'external_id' => (string) $exam->id,
                'code' => 'KB-EXAM-'.$exam->id,
                'title' => $exam->title,
                'exam_category' => 'assessment',
                'exam_mode' => 'traditional',
                'delivery_mode' => 'online',
                'starts_at' => $exam->starts_at->toIso8601String(),
                'ends_at' => $exam->ends_at->toIso8601String(),
                'duration_minutes' => $exam->duration_minutes,
                'attempt_limit' => $exam->attempt_limit,
                'candidate_alignex_ids' => $candidateIds,
            ],
        ];
        $signed = $this->sign($payload);
        $response = Http::connectTimeout(3)
            ->timeout((int) config('alignex.timeout_seconds', 10))
            ->withHeaders($signed['headers'])
            ->withBody($signed['body'], 'application/json')
            ->post(rtrim((string) config('alignex.base_url'), '/').'/api/integrations/kernelbridge/exams');
        $response->throw();
        $alignexExamId = (string) ($response->json('exam.id') ?? '');
        if ($alignexExamId === '') {
            throw ValidationException::withMessages(['alignex' => 'Alignex did not return an exam identifier.']);
        }

        $exam->forceFill([
            'alignex_exam_id' => $alignexExamId,
            'alignex_launch_url' => rtrim((string) config('alignex.base_url'), '/').'/exam',
            'alignex_sync_status' => 'synced',
            'alignex_synced_at' => now(),
        ])->save();

        AlignexExternalLink::query()->updateOrCreate(
            [
                'subject_type' => ExamDefinition::class,
                'subject_id' => $exam->id,
                'alignex_resource_type' => 'exam',
            ],
            [
                'alignex_resource_id' => $alignexExamId,
                'external_reference' => 'KB-EXAM-'.$exam->id,
                'status' => 'synced',
                'last_synced_at' => now(),
            ],
        );

        return $exam->refresh();
    }

    public function confirmCandidatePackage(AlignexExamPackage $package): AlignexExamPackage
    {
        if (! in_array($package->status, ['acknowledged', 'confirmed'], true)
            || $package->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'alignex' => 'This candidate package cannot be launched.',
            ]);
        }

        $signed = $this->sign(['package_id' => $package->package_id]);
        $response = Http::connectTimeout(3)
            ->timeout((int) config('alignex.timeout_seconds', 10))
            ->withHeaders($signed['headers'])
            ->withBody($signed['body'], 'application/json')
            ->post(
                rtrim((string) config('alignex.base_url'), '/')
                    .'/api/integrations/kernelbridge/packages/'
                    .rawurlencode($package->package_id),
            )
            ->throw();

        $launchUrl = (string) ($response->json('launch_url') ?? '');
        if ((string) $response->json('status') !== 'confirmed'
            || (string) $response->json('package_id') !== $package->package_id
            || (string) $response->json('exam_id') !== $package->alignex_exam_id
            || (string) $response->json('candidate_id') !== $package->alignex_candidate_id
            || (string) $response->json('attempt_id') !== $package->alignex_attempt_id
            || ! $this->isValidLaunchUrl($launchUrl)) {
            throw ValidationException::withMessages([
                'alignex' => 'AlignEx confirmed a different candidate package.',
            ]);
        }

        $package->forceFill([
            'status' => 'confirmed',
            'started_at' => now(),
            'launch_url' => $launchUrl,
        ])->save();

        return $package->refresh();
    }

    public function prepareCandidatePackage(
        ExamDefinition $exam,
        StudentCourseEnrolment $courseEnrolment,
    ): AlignexExamPackage {
        $courseEnrolment->loadMissing('studentEnrolment.student.user', 'studentEnrolment.student.application.applicant');
        $student = $courseEnrolment->studentEnrolment?->student;
        if (! $student) {
            throw ValidationException::withMessages([
                'candidate' => 'The candidate student record is unavailable.',
            ]);
        }
        if ($exam->status !== 'published' || $courseEnrolment->status !== 'active'
            || $student->status !== 'active' || $exam->ends_at->isPast()) {
            throw ValidationException::withMessages([
                'alignex' => 'Only active candidates can receive a package for a published exam that has not ended.',
            ]);
        }

        $existing = AlignexExamPackage::query()
            ->where('exam_definition_id', $exam->id)
            ->where('student_course_enrolment_id', $courseEnrolment->id)
            ->latest('id')
            ->first();
        if ($existing && in_array($existing->status, ['prepared', 'acknowledged', 'confirmed'], true)) {
            return $existing;
        }

        $submittedPackages = AlignexExamPackage::query()
            ->where('exam_definition_id', $exam->id)
            ->where('student_course_enrolment_id', $courseEnrolment->id)
            ->where('status', 'submitted')
            ->count();
        if ($submittedPackages >= $exam->attempt_limit) {
            throw ValidationException::withMessages([
                'alignex' => 'The candidate has reached the exam attempt limit.',
            ]);
        }

        $packageId = 'KBA-PKG-'.$exam->id.'-'.$student->id.'-'.($submittedPackages + 1);
        $resultUrl = rtrim((string) config('app.url'), '/')
            .'/student/assessments/'.$exam->id.'/result';
        $returnUrl = rtrim((string) config('app.url'), '/')
            .'/student/assessments/'.$exam->id.'/return';

        $questions = ExamQuestion::query()
            ->where('exam_definition_id', $exam->id)
            ->with('options')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (ExamQuestion $question) => [
                'external_id' => (string) $question->id,
                'question_type' => match ($question->question_type) {
                    'multiple_choice' => 'multiple_choice',
                    'true_false' => 'true_false',
                    'essay' => 'essay',
                    default => 'single_choice',
                },
                'prompt' => $question->prompt,
                'marks' => (string) $question->marks,
                'options' => $question->options
                    ->sortBy('sort_order')
                    ->values()
                    ->map(fn (ExamOption $option) => [
                        'external_id' => (string) $option->id,
                        'text' => $option->option_text,
                        'is_correct' => (bool) $option->is_correct,
                    ])
                    ->all(),
            ])
            ->all();

        if ($questions === []) {
            throw ValidationException::withMessages([
                'alignex' => 'An exam must contain at least one question before it can be packaged.',
            ]);
        }

        $payload = [
            'package_id' => $packageId,
            'exam' => [
                'external_id' => (string) $exam->id,
                'code' => 'KB-EXAM-'.$exam->id,
                'title' => $exam->title,
                'starts_at' => $exam->starts_at->toIso8601String(),
                'ends_at' => $exam->ends_at->toIso8601String(),
                'duration_minutes' => $exam->duration_minutes,
                'attempt_limit' => $exam->attempt_limit,
                'delivery_mode' => 'online',
                'return_url' => $returnUrl,
                'result_url' => $resultUrl,
            ],
            'candidate' => [
                'external_id' => (string) $student->id,
                'candidate_number' => $student->student_number,
                'first_name' => $student->user?->name,
                'last_name' => $student->user?->name,
                'email' => $student->user?->email,
                'phone' => $student->application?->applicant?->phone,
            ],
            'questions' => $questions,
        ];
        $packageHash = hash('sha256', json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ));
        $payload['package_hash'] = $packageHash;

        $signed = $this->sign($payload);
        $response = Http::connectTimeout(3)
            ->timeout((int) config('alignex.timeout_seconds', 10))
            ->withHeaders($signed['headers'])
            ->withBody($signed['body'], 'application/json')
            ->post(rtrim((string) config('alignex.base_url'), '/').'/api/integrations/kernelbridge/packages')
            ->throw();

        $alignexExamId = (string) ($response->json('exam_id') ?? '');
        $alignexAttemptId = (string) ($response->json('attempt_id') ?? '');
        $alignexCandidateId = (string) ($response->json('candidate_id') ?? '');
        $launchUrl = (string) ($response->json('launch_url') ?? '');
        if (! in_array((string) $response->json('status'), ['acknowledged', 'confirmed'], true)
            || $alignexExamId === '' || $alignexCandidateId === '' || $alignexAttemptId === '' || $launchUrl === ''
            || ! hash_equals($packageHash, (string) $response->json('package_hash'))) {
            throw ValidationException::withMessages([
                'alignex' => 'AlignEx did not acknowledge the exact candidate package.',
            ]);
        }

        $package = AlignexExamPackage::query()->create([
            'exam_definition_id' => $exam->id,
            'student_course_enrolment_id' => $courseEnrolment->id,
            'package_id' => $packageId,
            'package_hash' => $packageHash,
            'alignex_exam_id' => $alignexExamId,
            'alignex_candidate_id' => $alignexCandidateId,
            'alignex_attempt_id' => $alignexAttemptId,
            'launch_url' => $launchUrl,
            'return_url' => $returnUrl,
            'status' => 'acknowledged',
            'acknowledged_at' => now(),
            'expires_at' => $exam->ends_at,
        ]);

        foreach ([
            [Student::class, $student->id, 'candidate', $alignexCandidateId, $student->student_number],
            [ExamDefinition::class, $exam->id, 'exam', $alignexExamId, 'KB-EXAM-'.$exam->id],
        ] as [$subjectType, $subjectId, $resourceType, $resourceId, $externalReference]) {
            AlignexExternalLink::query()->updateOrCreate(
                [
                    'subject_type' => $subjectType,
                    'subject_id' => $subjectId,
                    'alignex_resource_type' => $resourceType,
                ],
                [
                    'alignex_resource_id' => (string) $resourceId,
                    'external_reference' => $externalReference,
                    'status' => 'synced',
                    'last_synced_at' => now(),
                ],
            );
        }

        $exam->forceFill([
            'alignex_exam_id' => $alignexExamId,
            'alignex_launch_url' => $launchUrl,
            'alignex_sync_status' => 'acknowledged',
            'alignex_synced_at' => now(),
        ])->save();

        return $package;
    }

    public function receiveResult(array $payload): CourseResult
    {
        foreach (['event_id', 'attempt_id', 'exam_id', 'candidate_id'] as $identifier) {
            if (! is_string($payload[$identifier] ?? null) || trim($payload[$identifier]) === '') {
                throw ValidationException::withMessages([
                    'alignex' => 'The AlignEx result event is incomplete or not final.',
                ]);
            }
        }

        if (mb_strlen($payload['event_id']) > 150
            || mb_strlen($payload['attempt_id']) > 100
            || mb_strlen($payload['exam_id']) > 100
            || mb_strlen($payload['candidate_id']) > 100
            || ! in_array($payload['status'] ?? null, ['submitted', 'auto_submitted'], true)) {
            throw ValidationException::withMessages([
                'alignex' => 'The AlignEx result event is incomplete or not final.',
            ]);
        }

        if (! is_scalar($payload['score'] ?? null) || ! is_scalar($payload['total_marks'] ?? null)
            || ! preg_match('/^\d+(?:\.\d{1,2})?$/', (string) $payload['score'])
            || ! preg_match('/^\d+(?:\.\d{1,2})?$/', (string) $payload['total_marks'])) {
            throw ValidationException::withMessages([
                'alignex' => 'The AlignEx result score and maximum must be numeric.',
            ]);
        }

        $score = BigDecimal::of((string) $payload['score']);
        $maximumScore = BigDecimal::of((string) $payload['total_marks']);
        if ($score->isNegative() || $maximumScore->isNegative() || $maximumScore->isZero()
            || $score->compareTo($maximumScore) > 0) {
            throw ValidationException::withMessages([
                'alignex' => 'The AlignEx result score is outside the permitted range.',
            ]);
        }

        return DB::transaction(function () use ($payload, $score, $maximumScore): CourseResult {
            $package = null;
            if (! empty($payload['package_id'])) {
                $package = AlignexExamPackage::query()
                    ->where('package_id', $payload['package_id'])
                    ->lockForUpdate()
                    ->firstOrFail();
                if ($package->alignex_attempt_id !== (string) $payload['attempt_id']
                    || $package->alignex_exam_id !== (string) $payload['exam_id']
                    || $package->alignex_candidate_id !== (string) $payload['candidate_id']
                    || (isset($payload['external_exam_id']) && (string) $payload['external_exam_id'] !== (string) $package->examDefinition->id)
                    || (isset($payload['external_candidate_id']) && (string) $payload['external_candidate_id'] !== (string) $package->studentCourseEnrolment->studentEnrolment->student_id)) {
                    abort(409, 'AlignEx result identity does not match the candidate package.');
                }

                $exam = $package->examDefinition;
                $courseEnrolment = $package->studentCourseEnrolment;
            } else {
                $examLink = AlignexExternalLink::query()
                    ->where('alignex_resource_type', 'exam')
                    ->where('alignex_resource_id', (string) $payload['exam_id'])
                    ->firstOrFail();
                $candidateLink = AlignexExternalLink::query()
                    ->where('alignex_resource_type', 'candidate')
                    ->where('alignex_resource_id', (string) $payload['candidate_id'])
                    ->firstOrFail();
                $exam = ExamDefinition::query()->findOrFail($examLink->subject_id);
                $student = Student::query()->findOrFail($candidateLink->subject_id);
                $courseEnrolment = StudentCourseEnrolment::query()
                    ->where('course_offering_id', $exam->course_offering_id)
                    ->whereHas('studentEnrolment', fn ($query) => $query->where('student_id', $student->id))
                    ->firstOrFail();
            }

            $payloadHash = hash('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            if ($package) {
                $packageEvent = DB::table('alignex_result_events')
                    ->where('alignex_exam_package_id', $package->id)
                    ->first();
                if ($packageEvent && $packageEvent->event_id !== (string) $payload['event_id']) {
                    abort(409, 'An AlignEx candidate package can only receive one final result event.');
                }
            }

            $existingEvent = DB::table('alignex_result_events')
                ->where('event_id', (string) $payload['event_id'])
                ->first();
            if ($existingEvent) {
                if (! hash_equals($existingEvent->payload_hash, $payloadHash)) {
                    abort(409, 'The AlignEx event ID was reused with different result data.');
                }

                return CourseResult::query()->findOrFail($existingEvent->course_result_id);
            }

            $result = CourseResult::query()
                ->where('student_course_enrolment_id', $courseEnrolment->id)
                ->lockForUpdate()
                ->first();
            if ($result && $result->status !== 'draft') {
                abort(409, 'An approved or submitted course result cannot be replaced by an AlignEx callback.');
            }

            if ($result) {
                $result->update([
                    'raw_score' => (string) $score,
                    'maximum_score' => (string) $maximumScore,
                    'grade' => $payload['grade'] ?? null,
                    'grade_snapshot' => $payload['grade_snapshot'] ?? null,
                    'status' => 'draft',
                    'alignex_attempt_id' => (string) $payload['attempt_id'],
                    'alignex_exam_id' => (string) $payload['exam_id'],
                    'alignex_result' => $payload,
                    'recalculated_at' => now(),
                ]);
            } else {
                $result = CourseResult::query()->create([
                    'student_course_enrolment_id' => $courseEnrolment->id,
                    'raw_score' => (string) $score,
                    'maximum_score' => (string) $maximumScore,
                    'grade' => $payload['grade'] ?? null,
                    'grade_snapshot' => $payload['grade_snapshot'] ?? null,
                    'status' => 'draft',
                    'alignex_attempt_id' => (string) $payload['attempt_id'],
                    'alignex_exam_id' => (string) $payload['exam_id'],
                    'alignex_result' => $payload,
                    'recalculated_at' => now(),
                ]);
            }

            ExamAttempt::query()->updateOrCreate(
                ['alignex_attempt_id' => (string) $payload['attempt_id']],
                [
                    'exam_definition_id' => $exam->id,
                    'student_course_enrolment_id' => $courseEnrolment->id,
                    'started_at' => $package?->started_at ?? now(),
                    'submitted_at' => $payload['submitted_at'] ?? now(),
                    'expires_at' => $package?->expires_at ?? $exam->ends_at,
                    'status' => 'submitted',
                    'score' => (string) $score,
                    'alignex_result' => $payload,
                ],
            );

            DB::table('alignex_result_events')->insert([
                'alignex_exam_package_id' => $package?->id,
                'course_result_id' => $result->id,
                'event_id' => (string) $payload['event_id'],
                'payload_hash' => $payloadHash,
                'received_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($package) {
                $package->forceFill([
                    'status' => 'submitted',
                    'submitted_at' => $payload['submitted_at'] ?? now(),
                ])->save();
            }

            return $result;
        });
    }

    private function isValidLaunchUrl(string $launchUrl): bool
    {
        $launch = parse_url($launchUrl);
        $alignex = parse_url((string) config('alignex.base_url'));
        if (! is_array($launch) || ! is_array($alignex)
            || strtolower((string) ($launch['scheme'] ?? '')) !== strtolower((string) ($alignex['scheme'] ?? ''))
            || strtolower((string) ($launch['host'] ?? '')) !== strtolower((string) ($alignex['host'] ?? ''))
            || ($launch['port'] ?? null) !== ($alignex['port'] ?? null)
            || ($launch['path'] ?? '') !== '/exam/login'
            || isset($launch['query']) || isset($launch['user']) || isset($launch['pass'])) {
            return false;
        }

        parse_str((string) ($launch['fragment'] ?? ''), $fragment);

        return count($fragment) === 1
            && preg_match('/^[A-Za-z0-9]{64}$/', (string) ($fragment['launch_token'] ?? '')) === 1;
    }
}
