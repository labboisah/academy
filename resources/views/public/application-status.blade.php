<x-layouts.public title="Application status">
    <section class="mx-auto max-w-2xl px-4 py-12">
        <h1 class="text-3xl font-bold">Application status</h1>
        <dl class="mt-6 grid gap-4 rounded-lg border border-slate-200 bg-white p-6">
            <div><dt class="text-sm text-slate-500">Reference</dt><dd class="font-medium">{{ $application->reference }}</dd></div>
            <div><dt class="text-sm text-slate-500">Programme family</dt><dd class="font-medium">{{ $application->family?->name }}</dd></div>
            <div><dt class="text-sm text-slate-500">Programme</dt><dd class="font-medium">{{ $application->programme->name }}</dd></div>
            <div><dt class="text-sm text-slate-500">Session</dt><dd class="font-medium">{{ $application->session->name }}</dd></div>
            <div><dt class="text-sm text-slate-500">Status</dt><dd class="font-medium">{{ $application->status }}</dd></div>
            @if ($application->paid_at)
                <div><dt class="text-sm text-slate-500">Application fee</dt><dd class="font-medium">{{ $application->fee_currency }} {{ $application->application_fee }} · verified</dd></div>
            @endif
            @if ($application->status_reason)
                <div><dt class="text-sm text-slate-500">Reason</dt><dd>{{ $application->status_reason }}</dd></div>
            @endif
        </dl>
        <a href="{{ route('admissions.applications') }}" class="mt-5 inline-block font-semibold text-indigo-700">Back to my applications</a>
    </section>
</x-layouts.public>
