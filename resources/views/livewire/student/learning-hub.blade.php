<div class="mx-auto max-w-7xl space-y-8 px-4 py-10">
    <header>
        <h1 class="text-3xl font-bold">My learning</h1>
        <p class="mt-2 text-slate-600">View course schedules and lessons, and submit your assignments.</p>
    </header>

    @if (session('status'))
        <p class="rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="rounded-md bg-red-50 p-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section aria-labelledby="enrolled-courses-heading">
        <h2 id="enrolled-courses-heading" class="text-2xl font-semibold">Enrolled courses</h2>
        @forelse ($courseEnrolments as $courseEnrolment)
            <article wire:key="learning-course-{{ $courseEnrolment->id }}" class="mt-5 rounded-lg border border-slate-200 bg-white p-5">
                <h3 class="text-xl font-semibold">{{ $courseEnrolment->offering->course->name }}</h3>
                <p class="mt-1 text-sm text-slate-600">
                    {{ ucfirst($courseEnrolment->offering->delivery_mode) }} delivery
                    · {{ $courseEnrolment->offering->batch->name }}
                </p>

                <section class="mt-5" aria-labelledby="schedule-{{ $courseEnrolment->id }}">
                    <h4 id="schedule-{{ $courseEnrolment->id }}" class="font-semibold">Schedule</h4>
                    @forelse ($courseEnrolment->offering->schedules as $schedule)
                        <p class="mt-2 text-sm text-slate-700">
                            {{ ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$schedule->day_of_week] ?? 'Scheduled day' }}
                            · {{ substr($schedule->starts_at, 0, 5) }}–{{ substr($schedule->ends_at, 0, 5) }}
                            @if ($schedule->classroom)
                                · {{ $schedule->classroom->name }}
                            @endif
                            @if ($schedule->meeting_url)
                                · <a class="text-indigo-700 underline" href="{{ $schedule->meeting_url }}" target="_blank" rel="noopener noreferrer">Join online session</a>
                            @endif
                        </p>
                    @empty
                        <p class="mt-2 text-sm text-slate-600">No schedule has been published for this course yet.</p>
                    @endforelse
                </section>

                <section class="mt-6" aria-labelledby="lessons-{{ $courseEnrolment->id }}">
                    <h4 id="lessons-{{ $courseEnrolment->id }}" class="font-semibold">Lessons and resources</h4>
                    @forelse ($courseEnrolment->offering->course->modules as $module)
                        <div class="mt-3 rounded-md bg-slate-50 p-4">
                            <h5 class="font-medium">{{ $module->title }}</h5>
                            @forelse ($module->lessons as $lesson)
                                <article wire:key="lesson-{{ $lesson->id }}" class="mt-3 border-t border-slate-200 pt-3">
                                    <h6 class="font-medium">{{ $lesson->title }}</h6>
                                    @if ($lesson->body)
                                        <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $lesson->body }}</p>
                                    @endif
                                    @if ($lesson->external_url)
                                        <a class="mt-2 inline-block text-sm text-indigo-700 underline" href="{{ $lesson->external_url }}" target="_blank" rel="noopener noreferrer">Open lesson material</a>
                                    @endif
                                    @foreach ($lesson->resources as $resource)
                                        <p wire:key="resource-{{ $resource->id }}" class="mt-2 text-sm">
                                            @if ($resource->download_allowed)
                                                <a class="text-indigo-700 underline" href="{{ route('learning.resources.download', ['resource' => $resource, 'enrolment' => $courseEnrolment->id]) }}">
                                                    Download {{ $resource->title }}
                                                </a>
                                            @else
                                                <span>{{ $resource->title }} (download disabled)</span>
                                            @endif
                                        </p>
                                    @endforeach
                                </article>
                            @empty
                                <p class="mt-2 text-sm text-slate-600">No lessons have been published for this module yet.</p>
                            @endforelse
                        </div>
                    @empty
                        <p class="mt-2 text-sm text-slate-600">Course lessons will appear here when published.</p>
                    @endforelse
                </section>

                <section class="mt-6" aria-labelledby="assignments-{{ $courseEnrolment->id }}">
                    <h4 id="assignments-{{ $courseEnrolment->id }}" class="font-semibold">Assignments</h4>
                    @forelse ($courseEnrolment->offering->assignments as $assignment)
                        @php($submission = $assignment->submissions->firstWhere('student_course_enrolment_id', $courseEnrolment->id))
                        <article wire:key="assignment-{{ $assignment->id }}" class="mt-3 rounded-md border border-slate-200 p-4">
                            <h5 class="font-medium">{{ $assignment->title }}</h5>
                            <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $assignment->instructions }}</p>
                            @if ($assignment->due_at)
                                <p class="mt-2 text-sm text-slate-600">Due {{ $assignment->due_at->format('j M Y, H:i') }}</p>
                            @endif
                            @if ($submission)
                                <p class="mt-2 text-sm text-emerald-800" role="status">
                                    Submitted {{ $submission->submitted_at->format('j M Y, H:i') }}.
                                </p>
                                @if ($submission->feedback->isNotEmpty())
                                    @php($feedback = $submission->feedback->first())
                                    <p class="mt-2 text-sm text-slate-700">
                                        Feedback: {{ $feedback->feedback ?: 'No written feedback.' }}
                                        @if ($feedback->grade !== null)
                                            · Grade {{ $feedback->grade }} / {{ $feedback->maximum_grade }}
                                        @endif
                                    </p>
                                @endif
                            @endif
                            <form wire:submit="submitAssignment({{ $courseEnrolment->id }}, {{ $assignment->id }})" class="mt-4 grid gap-2">
                                <label for="answer-{{ $assignment->id }}" class="text-sm font-medium">Your answer</label>
                                <textarea id="answer-{{ $assignment->id }}" wire:model="answers.{{ $assignment->id }}" rows="4" maxlength="10000" required class="rounded-md border-slate-300"></textarea>
                                @error('answers.'.$assignment->id)
                                    <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
                                @enderror
                                <button type="submit" wire:loading.attr="disabled" wire:target="submitAssignment" class="w-fit rounded-md bg-indigo-700 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-700 disabled:opacity-60">
                                    <span wire:loading.remove wire:target="submitAssignment">{{ $submission ? 'Update submission' : 'Submit assignment' }}</span>
                                    <span wire:loading wire:target="submitAssignment">Submitting…</span>
                                </button>
                            </form>
                        </article>
                    @empty
                        <p class="mt-2 text-sm text-slate-600">No assignments have been published for this course yet.</p>
                    @endforelse
                </section>
            </article>
        @empty
            <p class="mt-4 rounded-lg border border-slate-200 bg-white p-5 text-slate-600">
                You are not enrolled in any active course offerings.
            </p>
        @endforelse
    </section>

    <section aria-labelledby="available-courses-heading">
        <h2 id="available-courses-heading" class="text-2xl font-semibold">Available courses</h2>
        @forelse ($availableOfferings as $offering)
            <article wire:key="available-course-{{ $offering->id }}" class="mt-4 flex flex-wrap items-center justify-between gap-4 rounded-lg border border-slate-200 bg-white p-5">
                <div>
                    <h3 class="font-semibold">{{ $offering->course->name }}</h3>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ ucfirst($offering->delivery_mode) }} delivery · {{ $offering->batch->name }}
                    </p>
                </div>
                <button type="button" wire:click="enrol({{ $offering->id }})" wire:loading.attr="disabled" wire:target="enrol" class="rounded-md bg-indigo-700 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-700 disabled:opacity-60">
                    Enrol
                </button>
            </article>
        @empty
            <p class="mt-4 rounded-lg border border-slate-200 bg-white p-5 text-slate-600">
                There are no additional course offerings available for your active programme and session.
            </p>
        @endforelse
    </section>
</div>
