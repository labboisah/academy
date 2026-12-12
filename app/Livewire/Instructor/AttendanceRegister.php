<?php

namespace App\Livewire\Instructor;

use App\Domain\Attendance\Actions\MarkAttendance;
use App\Models\AttendanceSession;
use App\Models\StudentCourseEnrolment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class AttendanceRegister extends Component
{
    public ?int $sessionId = null;

    public array $statuses = [];

    public function updatedSessionId(): void
    {
        $this->reset('statuses');
    }

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('attendance.mark'), 403);
    }

    public function mark(MarkAttendance $service): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('attendance.mark'), 403);
        $session = AttendanceSession::query()->findOrFail($this->sessionId);
        $validated = $this->validate([
            'statuses' => ['required', 'array', 'min:1'],
            'statuses.*' => ['required', Rule::in(['Present', 'Absent', 'Late', 'Excused'])],
        ]);
        $courseEnrolmentIds = array_map('intval', array_keys($validated['statuses']));
        $courseEnrolments = StudentCourseEnrolment::query()
            ->whereIn('id', $courseEnrolmentIds)
            ->where('course_offering_id', $session->course_offering_id)
            ->where('status', 'active')
            ->get()
            ->keyBy('id');

        if ($courseEnrolments->count() !== count($courseEnrolmentIds)) {
            $this->addError('statuses', 'One or more selected students are not enrolled in this attendance session.');

            return;
        }

        DB::transaction(function () use ($service, $session, $validated, $courseEnrolments) {
            foreach ($validated['statuses'] as $courseEnrolmentId => $status) {
                $service->execute(
                    auth()->user(),
                    $session,
                    $courseEnrolments->get((int) $courseEnrolmentId),
                    $status,
                );
            }
        });
        session()->flash('status', 'Attendance saved.');
    }

    public function render()
    {
        abort_unless(auth()->user()?->hasPermissionTo('attendance.mark'), 403);
        $sessions = AttendanceSession::query()
            ->with(['offering.course', 'records.courseEnrolment.studentEnrolment.student.user'])
            ->whereHas('offering', fn ($query) => $query->where('instructor_id', auth()->id()))
            ->orderByDesc('session_date')
            ->get();

        $courseEnrolments = $this->sessionId
            ? StudentCourseEnrolment::query()
                ->with([
                    'studentEnrolment.student.user',
                    'attendanceRecords' => fn ($query) => $query->where(
                        'attendance_session_id',
                        $this->sessionId,
                    ),
                ])
                ->where('course_offering_id', (int) optional(
                    $sessions->firstWhere('id', $this->sessionId)
                )->course_offering_id)
                ->where('status', 'active')
                ->get()
            : collect();

        return view('livewire.instructor.attendance-register', [
            'sessions' => $sessions,
            'courseEnrolments' => $courseEnrolments,
        ]);
    }
}
