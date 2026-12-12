<x-layouts.public title="Assessment result">
    <section class="mx-auto max-w-2xl px-4 py-12">
        <h1 class="text-3xl font-bold">{{ $exam->title }}</h1>
        @if (session('status'))
            <p class="mt-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
        @endif
        @if ($courseResult)
            <dl class="mt-6 grid gap-4 rounded-lg border border-slate-200 bg-white p-6">
                <div><dt class="text-sm text-slate-500">Score</dt><dd class="text-xl font-semibold">{{ $courseResult->raw_score }} / {{ $courseResult->maximum_score }}</dd></div>
                <div><dt class="text-sm text-slate-500">Grade</dt><dd class="text-xl font-semibold">{{ $courseResult->grade ?? 'Pending' }}</dd></div>
                <div><dt class="text-sm text-slate-500">Status</dt><dd>{{ ucfirst($courseResult->status) }}</dd></div>
            </dl>
        @else
            <p class="mt-6 rounded-lg border border-slate-200 bg-white p-6 text-slate-600">Your result is being received or is awaiting publication.</p>
        @endif
    </section>
</x-layouts.public>
