<?php

namespace App\Domain\Reporting;

use App\Models\StudentEnrolment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnrolmentReportExport
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function response(User $user, array $filters): StreamedResponse
    {
        if (! $user->hasRole('Student') && ! $user->hasRole('Instructor')
            && ! $user->hasPermissionTo('students.view')) {
            throw new AuthorizationException;
        }

        $filters = Validator::make($filters, [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'programme_id' => ['nullable', 'integer', 'exists:admission_programmes,id'],
            'session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
        ])->validate();
        $enrolments = $this->query($user, $filters)
            ->with(['student.user', 'programme', 'session'])
            ->orderBy('student_enrolments.id');

        return response()->streamDownload(function () use ($enrolments): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Student name', 'Student number', 'Programme', 'Academic session', 'Status', 'Enrolled at']);
            $enrolments->chunkById(200, function ($records) use ($stream): void {
                foreach ($records as $enrolment) {
                    fputcsv($stream, array_map(SafeCsvValue::sanitize(...), [
                        $enrolment->student->user->name,
                        $enrolment->student->student_number,
                        $enrolment->programme->name,
                        $enrolment->session->name,
                        $enrolment->status,
                        $enrolment->enrolled_at->toDateTimeString(),
                    ]));
                }
            }, 'student_enrolments.id', 'id');
            fclose($stream);
        }, 'student-enrolments.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function query(User $user, array $filters): Builder
    {
        $query = StudentEnrolment::query()
            ->when($user->hasRole('Student'), fn (Builder $builder) => $builder
                ->whereHas('student', fn (Builder $students) => $students->where('user_id', $user->id)))
            ->when($user->hasRole('Instructor') && ! $user->hasAnyRole(['Super Admin', 'Academy Admin']), fn (Builder $builder) => $builder
                ->whereHas('courseEnrolments.offering', fn (Builder $offerings) => $offerings->where('instructor_id', $user->id)))
            ->when(isset($filters['programme_id']), fn (Builder $builder) => $builder
                ->where('admission_programme_id', $filters['programme_id']))
            ->when(isset($filters['session_id']), fn (Builder $builder) => $builder
                ->where('academic_session_id', $filters['session_id']))
            ->when(isset($filters['from']), fn (Builder $builder) => $builder
                ->whereDate('student_enrolments.created_at', '>=', $filters['from']))
            ->when(isset($filters['to']), fn (Builder $builder) => $builder
                ->whereDate('student_enrolments.created_at', '<=', $filters['to']));

        return $query;
    }
}
