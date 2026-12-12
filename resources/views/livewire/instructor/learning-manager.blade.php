<div class="mx-auto max-w-7xl space-y-8 px-4 py-10">
    <header>
        <h1 class="text-3xl font-bold">Learning management</h1>
        <p class="mt-2 text-slate-600">Review submissions and submit course results for independent approval.</p>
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

    <section aria-labelledby="modules-heading" class="rounded-lg border border-slate-200 bg-white p-5">
        <h2 id="modules-heading" class="text-xl font-semibold">Course modules</h2>
        @forelse ($modules as $module)
            <article wire:key="module-{{ $module->id }}" class="mt-4 border-t border-slate-200 pt-4">
                <h3 class="font-medium">{{ $module->title }}</h3>
                @forelse ($module->lessons as $lesson)
                    <p wire:key="lesson-{{ $lesson->id }}" class="mt-2 text-sm text-slate-600">
                        {{ $lesson->sort_order }}. {{ $lesson->title }} ({{ $lesson->status }})
                    </p>
                @empty
                    <p class="mt-2 text-sm text-slate-600">No lessons have been added to this module.</p>
                @endforelse
            </article>
        @empty
            <p class="mt-3 text-sm text-slate-600">No modules are assigned to your course offerings.</p>
        @endforelse
    </section>

    <section aria-labelledby="assignments-heading">
        <h2 id="assignments-heading" class="text-xl font-semibold">Assignment submissions</h2>
        @forelse ($assignments as $assignment)
            <article wire:key="grading-assignment-{{ $assignment->id }}" class="mt-4 rounded-lg border border-slate-200 bg-white p-5">
                <h3 class="font-semibold">{{ $assignment->title }}</h3>
                <p class="mt-1 text-sm text-slate-600">{{ $assignment->offering->course->name }}</p>
                @forelse ($assignment->submissions as $submission)
                    @php($feedback = $submission->feedback->first())
                    <div wire:key="submission-{{ $submission->id }}" class="mt-4 rounded-md bg-slate-50 p-4">
                        <h4 class="font-medium">{{ $submission->courseEnrolment->studentEnrolment->student->user->name }}</h4>
                        <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $submission->answer_text }}</p>
                        @if ($submission->original_name)
                            <p class="mt-2 text-sm text-slate-600">Attached file: {{ $submission->original_name }}</p>
                        @endif
                        @if ($feedback)
                            <p class="mt-2 text-sm text-slate-600">
                                Previous grade: {{ $feedback->grade }} / {{ $feedback->maximum_grade }}
                                @if ($feedback->feedback)
                                    · {{ $feedback->feedback }}
                                @endif
                            </p>
                        @endif
                        <form wire:submit="gradeSubmission({{ $submission->id }})" class="mt-4 grid gap-3 sm:grid-cols-2">
                            <label for="grade-{{ $submission->id }}" class="grid gap-1 text-sm font-medium">
                                Grade (0–100)
                                <input id="grade-{{ $submission->id }}" type="number" min="0" max="100" step="0.01" value="{{ $feedback?->grade }}" wire:model="grades.{{ $submission->id }}" required class="rounded-md border-slate-300">
                            </label>
                            <label for="feedback-{{ $submission->id }}" class="grid gap-1 text-sm font-medium">
                                Feedback
                                <textarea id="feedback-{{ $submission->id }}" wire:model="feedbackText.{{ $submission->id }}" maxlength="5000" rows="2" class="rounded-md border-slate-300">{{ $feedback?->feedback }}</textarea>
                            </label>
                            @error('grades.'.$submission->id)
                                <p class="text-sm text-red-700 sm:col-span-2" role="alert">{{ $message }}</p>
                            @enderror
                            <button type="submit" wire:loading.attr="disabled" wire:target="gradeSubmission" class="w-fit rounded-md bg-indigo-700 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-700 disabled:opacity-60 sm:col-span-2">
                                <span wire:loading.remove wire:target="gradeSubmission">Save grade</span>
                                <span wire:loading wire:target="gradeSubmission">Saving…</span>
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="mt-3 text-sm text-slate-600">No student submissions have been received.</p>
                @endforelse
            </article>
        @empty
            <p class="mt-4 rounded-lg border border-slate-200 bg-white p-5 text-slate-600">
                No assignments are available for your assigned offerings.
            </p>
        @endforelse
    </section>

    <section aria-labelledby="results-heading">
        <h2 id="results-heading" class="text-xl font-semibold">Course results</h2>
        @forelse ($courseEnrolments as $courseEnrolment)
            @php($components = $assessmentComponents->get($courseEnrolment->course_offering_id, collect()))
            <article wire:key="result-enrolment-{{ $courseEnrolment->id }}" class="mt-4 rounded-lg border border-slate-200 bg-white p-5">
                <h3 class="font-semibold">{{ $courseEnrolment->offering->course->name }}</h3>
                <p class="mt-1 text-sm text-slate-600">{{ $courseEnrolment->studentEnrolment->student->user->name }}</p>

                @if ($courseEnrolment->courseResult && $courseEnrolment->courseResult->status !== 'draft')
                    <p class="mt-3 text-sm" role="status">
                        Result {{ ucfirst($courseEnrolment->courseResult->status) }}:
                        {{ $courseEnrolment->courseResult->raw_score }} / {{ $courseEnrolment->courseResult->maximum_score }}
                        @if ($courseEnrolment->courseResult->grade)
                            ({{ $courseEnrolment->courseResult->grade }})
                        @endif
                    </p>
                @elseif ($components->isEmpty())
                    <p class="mt-3 text-sm text-amber-800">Configure active assessment components with weights totaling 100% before submitting this result.</p>
                @elseif ($gradingScales->isEmpty())
                    <p class="mt-3 text-sm text-amber-800">An active grading scale is required before submitting this result.</p>
                @else
                    <form wire:submit="submitCourseResult({{ $courseEnrolment->id }})" class="mt-4 grid gap-4">
                        <label for="scale-{{ $courseEnrolment->id }}" class="grid gap-1 text-sm font-medium">
                            Grading scale
                            <select id="scale-{{ $courseEnrolment->id }}" wire:model="gradingScaleIds.{{ $courseEnrolment->id }}" required class="rounded-md border-slate-300">
                                <option value="">Select a grading scale</option>
                                @foreach ($gradingScales as $gradingScale)
                                    <option value="{{ $gradingScale->id }}">{{ $gradingScale->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($components as $component)
                                <label wire:key="score-component-{{ $component->id }}-{{ $courseEnrolment->id }}" for="score-{{ $courseEnrolment->id }}-{{ $component->id }}" class="grid gap-1 text-sm font-medium">
                                    {{ $component->name }} ({{ $component->weight }}%, max {{ $component->maximum_score }})
                                    <input id="score-{{ $courseEnrolment->id }}-{{ $component->id }}" type="number" min="0" max="{{ $component->maximum_score }}" step="0.01" wire:model="assessmentScores.{{ $courseEnrolment->id }}.{{ $component->id }}" required class="rounded-md border-slate-300">
                                    @error('assessmentScores.'.$courseEnrolment->id.'.'.$component->id)
                                        <span class="text-sm text-red-700" role="alert">{{ $message }}</span>
                                    @enderror
                                </label>
                            @endforeach
                        </div>
                        @error('assessmentScores.'.$courseEnrolment->id)
                            <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                        <button type="submit" wire:loading.attr="disabled" wire:target="submitCourseResult" class="w-fit rounded-md bg-indigo-700 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-700 disabled:opacity-60">
                            <span wire:loading.remove wire:target="submitCourseResult">Calculate and submit result</span>
                            <span wire:loading wire:target="submitCourseResult">Submitting…</span>
                        </button>
                    </form>
                @endif
            </article>
        @empty
            <p class="mt-4 rounded-lg border border-slate-200 bg-white p-5 text-slate-600">
                No active students are enrolled in your course offerings.
            </p>
        @endforelse
    </section>
</div>
