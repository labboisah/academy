<x-layouts.public title="Certificate verification">
    <main class="mx-auto max-w-2xl px-4 py-12">
        <section class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
            @if ($isValid)
                <h1 class="text-2xl font-semibold text-emerald-800">Certificate verified</h1>
                <dl class="mt-6 grid gap-4">
                    <div><dt class="text-sm text-slate-500">Certificate number</dt><dd class="font-medium">{{ $certificate->certificate_number }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Issued to</dt><dd class="font-medium">{{ $certificate->studentEnrolment->student->user->name }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Programme</dt><dd class="font-medium">{{ $certificate->studentEnrolment->programme->name }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Issued on</dt><dd class="font-medium">{{ $certificate->issued_at->toDateString() }}</dd></div>
                </dl>
            @else
                <h1 class="text-2xl font-semibold text-red-800">Certificate is not valid</h1>
                <p class="mt-3 text-slate-700">This certificate was revoked. Contact the academy for assistance.</p>
            @endif
        </section>
    </main>
</x-layouts.public>
