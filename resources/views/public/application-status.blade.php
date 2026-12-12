<x-layouts.public title="Application status">
    <section class="mx-auto max-w-2xl px-4 py-12">
        <h1 class="text-3xl font-bold">Application status</h1>
        <dl class="mt-6 grid gap-4 rounded-lg border border-slate-200 bg-white p-6">
            <div><dt class="text-sm text-slate-500">Reference</dt><dd class="font-medium">{{ $application->reference }}</dd></div>
            <div><dt class="text-sm text-slate-500">Programme</dt><dd class="font-medium">{{ $application->programme->name }}</dd></div>
            <div><dt class="text-sm text-slate-500">Session</dt><dd class="font-medium">{{ $application->session->name }}</dd></div>
            <div><dt class="text-sm text-slate-500">Status</dt><dd class="font-medium">{{ $application->status }}</dd></div>
            @if ($application->status_reason)
                <div><dt class="text-sm text-slate-500">Reason</dt><dd>{{ $application->status_reason }}</dd></div>
            @endif
        </dl>
    </section>
</x-layouts.public>
