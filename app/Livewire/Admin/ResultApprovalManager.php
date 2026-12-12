<?php

namespace App\Livewire\Admin;

use App\Domain\Assessments\Actions\TransitionCourseResult;
use App\Models\CourseResult;
use Livewire\Component;

class ResultApprovalManager extends Component
{
    public array $reasons = [];

    public function approve(TransitionCourseResult $service, int $resultId): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.results.approve'), 403);
        $validated = $this->validate([
            'reasons.'.$resultId => ['nullable', 'string', 'max:1000'],
        ]);
        $result = CourseResult::query()->findOrFail($resultId);

        $service->execute(
            auth()->user(),
            $result,
            'approved',
            data_get($validated, 'reasons.'.$resultId),
        );
        session()->flash('status', 'Course result approved.');
    }

    public function publish(TransitionCourseResult $service, int $resultId): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.results.publish'), 403);
        $result = CourseResult::query()->findOrFail($resultId);
        $service->execute(auth()->user(), $result, 'published');
        session()->flash('status', 'Course result published.');
    }

    public function render()
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.results.approve'), 403);

        return view('livewire.admin.result-approval-manager', [
            'submittedResults' => CourseResult::query()
                ->with([
                    'studentCourseEnrolment.studentEnrolment.student.user',
                    'studentCourseEnrolment.offering.course',
                ])
                ->where('status', 'submitted')
                ->orderBy('id')
                ->get(),
            'approvedResults' => CourseResult::query()
                ->with([
                    'studentCourseEnrolment.studentEnrolment.student.user',
                    'studentCourseEnrolment.offering.course',
                ])
                ->where('status', 'approved')
                ->orderBy('id')
                ->get(),
            'canPublishResults' => auth()->user()->hasPermissionTo('academics.results.publish'),
        ]);
    }
}
