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
        @if ($application->status === 'Approved')
            <section class="mt-6 rounded-lg border border-slate-200 bg-white p-6">
                <p class="text-sm font-bold uppercase tracking-wide text-emerald-700">Congratulations</p>
                <h2 class="mt-1 text-xl font-semibold text-brand-navy">Admission approved</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Academy Management has granted you admission into {{ $application->programme->name }}.
                    Accept your admission, complete the required payment, and download the documents below for compilation and submission to the School.
                </p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a href="{{ route('admissions.invoices') }}" class="inline-flex min-h-11 items-center rounded-lg bg-brand-navy px-4 py-2 font-semibold text-white">Accept admission and make payment</a>
                </div>
                <h3 class="mt-6 font-semibold text-brand-navy">Admission documents</h3>
                <p class="mt-1 text-sm text-slate-600">Download, print and submit these documents to the Academy.</p>
                <ul class="mt-4 grid gap-3">
                    @foreach ($documentTypes as $documentKey => $label)
                        <li>
                            <a
                                class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 px-4 py-2 font-medium text-indigo-700 hover:bg-slate-50"
                                href="{{ route('admissions.application.documents.download', ['application' => $application, 'document' => $documentKey]) }}"
                            >
                                <span>{{ $label }}</span>
                                <span aria-hidden="true">↓</span>
                                <span class="sr-only">PDF</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        <a href="{{ route('admissions.applications') }}" class="mt-5 inline-block font-semibold text-indigo-700">Back to my applications</a>
    </section>
</x-layouts.public>
