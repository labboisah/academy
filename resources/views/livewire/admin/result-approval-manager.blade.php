<div class="mx-auto max-w-7xl space-y-8 px-4 py-10">
    <header>
        <h1 class="text-3xl font-bold">Course result approvals</h1>
        <p class="mt-2 text-slate-600">Review submitted results independently before publication.</p>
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

    <section aria-labelledby="submitted-results-heading">
        <h2 id="submitted-results-heading" class="text-xl font-semibold">Awaiting approval</h2>
        @forelse ($submittedResults as $result)
            <article wire:key="submitted-result-{{ $result->id }}" class="mt-4 rounded-lg border border-slate-200 bg-white p-5">
                <h3 class="font-semibold">{{ $result->studentCourseEnrolment->studentEnrolment->student->user->name }}</h3>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $result->studentCourseEnrolment->offering->course->name }}
                    · {{ $result->raw_score }} / {{ $result->maximum_score }}
                    · {{ $result->grade ?: 'Ungraded' }}
                </p>
                @if ($result->submitted_by === auth()->id())
                    <p class="mt-3 text-sm text-amber-800">You submitted this result. Another authorized reviewer must approve it.</p>
                @else
                    <form wire:submit="approve({{ $result->id }})" class="mt-4 grid gap-3 sm:grid-cols-[1fr_auto]">
                        <label for="approval-reason-{{ $result->id }}" class="grid gap-1 text-sm font-medium">
                            Review note (optional)
                            <input id="approval-reason-{{ $result->id }}" type="text" maxlength="1000" wire:model="reasons.{{ $result->id }}" class="rounded-md border-slate-300">
                        </label>
                        @error('reasons.'.$result->id)
                            <p class="text-sm text-red-700 sm:col-span-2" role="alert">{{ $message }}</p>
                        @enderror
                        <button type="submit" wire:loading.attr="disabled" wire:target="approve" class="self-end rounded-md bg-indigo-700 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-700 disabled:opacity-60">
                            Approve result
                        </button>
                    </form>
                @endif
            </article>
        @empty
            <p class="mt-4 rounded-lg border border-slate-200 bg-white p-5 text-slate-600">There are no submitted results awaiting approval.</p>
        @endforelse
    </section>

    <section aria-labelledby="approved-results-heading">
        <h2 id="approved-results-heading" class="text-xl font-semibold">Approved results</h2>
        @forelse ($approvedResults as $result)
            <article wire:key="approved-result-{{ $result->id }}" class="mt-4 flex flex-wrap items-center justify-between gap-4 rounded-lg border border-slate-200 bg-white p-5">
                <div>
                    <h3 class="font-semibold">{{ $result->studentCourseEnrolment->studentEnrolment->student->user->name }}</h3>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ $result->studentCourseEnrolment->offering->course->name }}
                        · {{ $result->raw_score }} / {{ $result->maximum_score }}
                        · {{ $result->grade ?: 'Ungraded' }}
                    </p>
                </div>
                @if ($canPublishResults)
                    <button type="button" wire:click="publish({{ $result->id }})" wire:loading.attr="disabled" wire:target="publish" class="rounded-md bg-indigo-700 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-700 disabled:opacity-60">
                        Publish result
                    </button>
                @endif
            </article>
        @empty
            <p class="mt-4 rounded-lg border border-slate-200 bg-white p-5 text-slate-600">There are no approved results awaiting publication.</p>
        @endforelse
    </section>
</div>
