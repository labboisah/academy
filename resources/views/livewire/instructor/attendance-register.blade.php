<div class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-3xl font-bold">Attendance register</h1>
    @if (session('status'))
        <p class="mt-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded-md bg-red-50 p-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <label class="mt-6 grid max-w-xl gap-1 text-sm">Attendance session
        <select wire:model.live="sessionId" class="rounded-md border-slate-300">
            <option value="">Select session</option>
            @foreach ($sessions as $session)
                <option wire:key="attendance-session-{{ $session->id }}" value="{{ $session->id }}">
                    {{ $session->session_date->format('Y-m-d') }} - {{ $session->offering->course->name }}
                </option>
            @endforeach
        </select>
    </label>

    @if ($sessionId)
        <div class="mt-6 rounded-lg border border-slate-200 bg-white p-5">
            @foreach ($courseEnrolments as $courseEnrolment)
                <div wire:key="course-enrolment-{{ $courseEnrolment->id }}" class="grid gap-3 border-b py-3 sm:grid-cols-2">
                    <span class="self-center">{{ $courseEnrolment->studentEnrolment->student->user->name }}</span>
                    @if ($courseEnrolment->attendanceRecords->isNotEmpty())
                        <p class="self-center text-sm text-slate-700" role="status">
                            Already marked: {{ $courseEnrolment->attendanceRecords->first()->status }}
                        </p>
                    @else
                        <label for="attendance-{{ $courseEnrolment->id }}" class="grid gap-1 text-sm font-medium">
                            Attendance status
                            <select id="attendance-{{ $courseEnrolment->id }}" wire:model="statuses.{{ $courseEnrolment->id }}" required class="rounded-md border-slate-300">
                                <option value="">Select a status</option>
                                <option value="Present">Present</option>
                                <option value="Absent">Absent</option>
                                <option value="Late">Late</option>
                                <option value="Excused">Excused</option>
                            </select>
                        </label>
                    @endif
                </div>
            @endforeach
            @if ($courseEnrolments->contains(fn ($enrolment) => $enrolment->attendanceRecords->isEmpty()))
                <form wire:submit="mark" class="mt-5">
                    <button type="submit" wire:loading.attr="disabled" wire:target="mark" class="rounded-md bg-indigo-700 px-4 py-2 text-sm font-medium text-white disabled:opacity-60">
                        <span wire:loading.remove wire:target="mark">Save attendance</span>
                        <span wire:loading wire:target="mark">Saving…</span>
                    </button>
                </form>
            @endif
        </div>
    @endif
</div>
