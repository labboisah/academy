<section class="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold">{{ $overviewOnly ? 'Academic overview' : 'Dashboard and reports' }}</h1>
            <p class="mt-2 text-slate-600">
                {{ $overviewOnly ? 'A concise summary of current programmes, courses, students, facilities, facilitators, and admissions.' : 'Aggregates are calculated from current academy records and scoped to your role.' }}
            </p>
        </div>
        @if ($overviewOnly)
            <a href="{{ route('admin.reports') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-brand-navy transition hover:border-brand-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                View reports
            </a>
        @endif
    </header>
    @if (!$overviewOnly && $errors->any())
        <div class="rounded-md bg-red-50 p-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif
    @if (!$overviewOnly)
        <form wire:submit="applyFilters" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 md:grid-cols-4">
            <label class="grid gap-1 text-sm font-medium">From
                <input type="date" wire:model="from" class="border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium">To
                <input type="date" wire:model="to" class="border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium">Programme
                <select wire:model="programmeId" class="border-slate-300"><option value="">All programmes</option>@foreach ($programmes as $programme)<option value="{{ $programme->id }}">{{ $programme->name }}</option>@endforeach</select>
            </label>
            <label class="grid gap-1 text-sm font-medium">Academic session
                <select wire:model="sessionId" class="border-slate-300"><option value="">All sessions</option>@foreach ($sessions as $session)<option value="{{ $session->id }}">{{ $session->name }}</option>@endforeach</select>
            </label>
            <p class="text-sm text-slate-500 md:col-span-4">Filters apply to the displayed summaries and enrolment register where records are linked to a programme, session, or date range.</p>
            <button type="submit" wire:loading.attr="disabled" wire:target="applyFilters" class="w-fit rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white disabled:opacity-60 md:col-span-4">
                <span wire:loading.remove wire:target="applyFilters">Apply filters</span>
                <span wire:loading wire:target="applyFilters">Applying…</span>
            </button>
        </form>
    @endif

    @if (count($report) > 0)
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($report as $category => $metrics)
                <article wire:key="report-{{ $category }}" class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="text-lg font-semibold">{{ ucfirst(str_replace('_', ' ', $category)) }}</h2>
                    <dl class="mt-4 grid gap-3">
                        @foreach ($metrics as $label => $value)
                            @if (is_array($value))
                                <div class="border-t border-slate-100 pt-3">
                                    <dt class="font-medium">{{ ucfirst(str_replace('_', ' ', $label)) }}</dt>
                                    @foreach ($value as $nestedLabel => $nestedValue)
                                        <dd class="mt-1 flex justify-between gap-4 text-sm text-slate-600"><span>{{ ucfirst(str_replace('_', ' ', (string) $nestedLabel)) }}</span><span class="font-medium text-slate-900">{{ $nestedValue }}</span></dd>
                                    @endforeach
                                </div>
                            @else
                                <div class="flex justify-between gap-4">
                                    <dt class="text-sm text-slate-600">{{ ucfirst(str_replace('_', ' ', (string) $label)) }}</dt>
                                    <dd class="font-semibold">{{ $value }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </article>
            @endforeach
        </div>
    @else
        <p class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-slate-600">
            {{ $overviewOnly ? 'No academic overview metrics are available for this account.' : 'No report metrics are available for this account.' }}
        </p>
    @endif

    @if ($canExport && !$overviewOnly)
        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <div class="flex flex-wrap items-center justify-between gap-3 p-5">
                <div><h2 class="text-xl font-semibold">Enrolment register</h2><p class="mt-1 text-sm text-slate-600">Names and student numbers are limited to your authorized enrolment scope.</p></div>
                <a href="{{ route('reports.enrolments.export', array_filter(['from' => $from, 'to' => $to, 'programme_id' => $programmeId, 'session_id' => $sessionId])) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Export CSV</a>
            </div>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <caption class="sr-only">Enrolments within your authorized scope</caption>
                <thead class="bg-slate-50 text-left"><tr><th scope="col" class="px-4 py-3">Student</th><th scope="col" class="px-4 py-3">Student number</th><th scope="col" class="px-4 py-3">Programme</th><th scope="col" class="px-4 py-3">Session</th><th scope="col" class="px-4 py-3">Status</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($enrolments as $enrolment)
                        <tr wire:key="report-enrolment-{{ $enrolment->id }}"><td class="px-4 py-3">{{ $enrolment->student->user->name }}</td><td class="px-4 py-3">{{ $enrolment->student->student_number }}</td><td class="px-4 py-3">{{ $enrolment->programme->name }}</td><td class="px-4 py-3">{{ $enrolment->session->name }}</td><td class="px-4 py-3">{{ ucfirst($enrolment->status) }}</td></tr>
                    @empty
                        <tr><td class="px-4 py-6 text-slate-500" colspan="5">No enrolments match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $enrolments->links() }}</div>
        </section>
    @endif
</section>
