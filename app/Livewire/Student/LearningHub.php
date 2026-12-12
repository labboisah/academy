<?php

namespace App\Livewire\Student;

use App\Domain\Academics\Actions\EnrolStudentInCourseOffering;
use App\Domain\Learning\Actions\SubmitAssignment;
use App\Models\Assignment;
use App\Models\CourseOffering;
use App\Models\StudentCourseEnrolment;
use App\Models\StudentEnrolment;
use Livewire\Component;

class LearningHub extends Component
{
    public array $answers = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRole('Student'), 403);
    }

    public function enrol(EnrolStudentInCourseOffering $service, int $offeringId): void
    {
        abort_unless(auth()->user()?->hasRole('Student'), 403);

        $offering = CourseOffering::query()
            ->with('batch')
            ->where('status', 'active')
            ->findOrFail($offeringId);
        $studentEnrolment = StudentEnrolment::query()
            ->whereHas('student', fn ($query) => $query->where('user_id', auth()->id()))
            ->where('status', 'active')
            ->where('admission_programme_id', $offering->batch->admission_programme_id)
            ->where('academic_session_id', $offering->batch->academic_session_id)
            ->firstOrFail();

        $service->execute(auth()->user(), $studentEnrolment, $offering);
        session()->flash('status', 'You are now enrolled in the course.');
    }

    public function submitAssignment(
        SubmitAssignment $service,
        int $courseEnrolmentId,
        int $assignmentId,
    ): void {
        abort_unless(auth()->user()?->hasRole('Student'), 403);
        $answerKey = 'answers.'.$assignmentId;
        $validated = $this->validate([
            $answerKey => ['required', 'string', 'max:10000'],
        ]);
        $courseEnrolment = StudentCourseEnrolment::query()
            ->whereKey($courseEnrolmentId)
            ->whereHas('studentEnrolment.student', fn ($query) => $query->where('user_id', auth()->id()))
            ->firstOrFail();
        $assignment = Assignment::query()
            ->where('course_offering_id', $courseEnrolment->course_offering_id)
            ->findOrFail($assignmentId);

        $service->execute(
            auth()->user(),
            $assignment,
            $courseEnrolment,
            data_get($validated, $answerKey),
        );
        unset($this->answers[$assignmentId]);
        session()->flash('status', 'Your assignment has been submitted.');
    }

    public function render()
    {
        abort_unless(auth()->user()?->hasRole('Student'), 403);
        $studentEnrolments = StudentEnrolment::query()
            ->whereHas('student', fn ($query) => $query->where('user_id', auth()->id()))
            ->where('status', 'active')
            ->get();
        $courseEnrolments = StudentCourseEnrolment::query()
            ->with([
                'offering.batch',
                'offering.course.modules' => fn ($query) => $query
                    ->where('status', 'published')
                    ->with(['lessons' => fn ($lessons) => $lessons
                        ->where('status', 'published')
                        ->with('resources')]),
                'offering.schedules.classroom',
                'offering.assignments' => fn ($query) => $query
                    ->where('status', 'published')
                    ->with(['submissions' => fn ($submissions) => $submissions
                        ->whereHas(
                            'courseEnrolment.studentEnrolment.student',
                            fn ($student) => $student->where('user_id', auth()->id()),
                        )
                        ->with('feedback')]),
            ])
            ->whereHas('studentEnrolment', fn ($query) => $query->whereHas(
                'student',
                fn ($studentQuery) => $studentQuery->where('user_id', auth()->id()),
            ))
            ->where('status', 'active')
            ->get();
        $availableOfferings = collect();

        if ($studentEnrolments->isNotEmpty()) {
            $availableOfferings = CourseOffering::query()
                ->with(['course', 'batch', 'schedules.classroom'])
                ->where('status', 'active')
                ->whereHas('batch', function ($query) use ($studentEnrolments) {
                    $query->where(function ($pairs) use ($studentEnrolments) {
                        foreach ($studentEnrolments as $studentEnrolment) {
                            $pairs->orWhere(function ($pair) use ($studentEnrolment) {
                                $pair->where('admission_programme_id', $studentEnrolment->admission_programme_id)
                                    ->where('academic_session_id', $studentEnrolment->academic_session_id);
                            });
                        }
                    });
                })
                ->whereDoesntHave('studentEnrolments', fn ($query) => $query
                    ->whereIn('student_enrolment_id', $studentEnrolments->modelKeys()))
                ->orderBy('course_id')
                ->get();
        }

        return view('livewire.student.learning-hub', [
            'courseEnrolments' => $courseEnrolments,
            'availableOfferings' => $availableOfferings,
        ]);
    }
}
