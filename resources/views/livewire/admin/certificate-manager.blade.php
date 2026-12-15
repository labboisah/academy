<section class="mx-auto max-w-7xl space-y-8 px-4 py-10">
    <header>
        <h1 class="text-3xl font-semibold">{{ $pageTitle }}</h1>
        <p class="mt-2 text-slate-600">{{ $pageDescription }}</p>
    </header>

    @if (session('status'))
        <p role="status" class="rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">
            <p class="font-medium">The operation could not be completed.</p>
            <ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if ($page === 'templates')
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-xl font-semibold">Create a certificate template</h2>
            <form wire:submit="createTemplate" class="mt-5 grid gap-4 md:grid-cols-2">
                <label class="grid gap-1 text-sm font-medium">Template name
                    <input wire:model="templateName" required maxlength="120" class="border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Certificate title
                    <input wire:model="templateTitle" required maxlength="160" class="border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium md:col-span-2">Certificate text
                    <textarea wire:model="templateBody" required rows="3" maxlength="5000" class="border-slate-300"></textarea>
                    <span class="font-normal text-slate-500">Placeholders: {student_name}, {programme}, {certificate_number}, {issued_on}.</span>
                </label>
                <label class="grid gap-1 text-sm font-medium">Signatory name
                    <input wire:model="signatoryName" required maxlength="120" class="border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Signatory title
                    <input wire:model="signatoryTitle" required maxlength="120" class="border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Programme (optional)
                    <select wire:model="programmeId" class="border-slate-300">
                        <option value="">All programmes</option>
                        @foreach ($programmes as $programme)
                            <option value="{{ $programme->id }}">{{ $programme->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium">Passing score (%)
                    <input wire:model="passingScore" type="number" min="0" max="100" step="0.01" required class="border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Minimum attendance (%) (optional)
                    <input wire:model="attendanceMinimum" type="number" min="0" max="100" step="0.01" class="border-slate-300">
                </label>
                <div class="grid gap-2 md:col-span-2">
                    <label class="flex items-center gap-2"><input wire:model="requiresFinancialClearance" type="checkbox" class="rounded border-slate-300"> Require financial clearance or an authorized waiver</label>
                    <label class="flex items-center gap-2"><input wire:model="requiresGradedAssignments" type="checkbox" class="rounded border-slate-300"> Require all active assignments in mandatory courses to pass</label>
                </div>
                <button type="submit" class="rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white hover:bg-indigo-800 disabled:opacity-50" wire:loading.attr="disabled">Create template</button>
            </form>
        </section>

        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <h2 class="p-6 text-xl font-semibold">Existing templates</h2>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left"><tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Title</th><th class="px-4 py-3">Programme</th><th class="px-4 py-3">Passing score</th><th class="px-4 py-3">Status</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($templates as $template)
                        <tr wire:key="certificate-template-{{ $template->id }}">
                            <td class="px-4 py-3">{{ $template->name }}</td>
                            <td class="px-4 py-3">{{ $template->title }}</td>
                            <td class="px-4 py-3">{{ $template->programme?->name ?? 'All programmes' }}</td>
                            <td class="px-4 py-3">{{ $template->passing_score }}%</td>
                            <td class="px-4 py-3">{{ ucfirst($template->status) }}</td>
                        </tr>
                    @empty
                        <tr><td class="px-4 py-6 text-slate-500" colspan="5">No certificate templates have been created.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $templates->links() }}</div>
        </section>
    @endif

    @if ($page === 'issue')
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-xl font-semibold">Issue certificate</h2>
            @if ($enrolments->isEmpty())
                <p class="mt-3 text-slate-600">No active student enrolments are available.</p>
            @elseif ($templates->isEmpty())
                <p class="mt-3 text-slate-600">
                    No active certificate templates are available.
                    @can('certificates.manage')
                        <a class="font-medium text-indigo-700 underline" href="{{ route('admin.certificates.templates') }}">Create a template</a>
                    @else
                        Contact an administrator to create a template.
                    @endcan
                </p>
            @endif
            <form wire:submit="issue" class="mt-5 grid gap-4 md:grid-cols-2">
                <label class="grid gap-1 text-sm font-medium">Student enrolment
                    <select wire:model="studentEnrolmentId" required class="border-slate-300">
                        <option value="">Select an active enrolment</option>
                        @foreach ($enrolments as $enrolment)
                            <option value="{{ $enrolment->id }}">{{ $enrolment->student->student_number }} — {{ $enrolment->student->user->name }} — {{ $enrolment->programme->name }} ({{ $enrolment->session->name }})</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium">Template
                    <select wire:model="templateId" required class="border-slate-300">
                        <option value="">Select a template</option>
                        @foreach ($templates as $template)
                            <option value="{{ $template->id }}">{{ $template->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="w-fit rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white hover:bg-indigo-800 disabled:opacity-50" wire:loading.attr="disabled">Check eligibility and issue</button>
            </form>
            <div class="mt-3">{{ $enrolments->links() }}</div>
        </section>
    @endif

    @if ($page === 'waiver')
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-xl font-semibold">Record a financial waiver</h2>
            <form wire:submit="waive" class="mt-5 grid gap-4 md:max-w-2xl">
                <label class="grid gap-1 text-sm font-medium">Student enrolment
                    <select wire:model="waiverEnrolmentId" required class="border-slate-300">
                        <option value="">Select enrolment</option>
                        @foreach ($enrolments as $enrolment)
                            <option value="{{ $enrolment->id }}">{{ $enrolment->student->student_number }} — {{ $enrolment->student->user->name }} — {{ $enrolment->programme->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium">Reason
                    <textarea wire:model="waiverReason" required maxlength="1000" rows="3" class="border-slate-300"></textarea>
                </label>
                <button type="submit" class="w-fit rounded-lg border border-slate-300 px-4 py-2 font-semibold" wire:loading.attr="disabled">Record waiver</button>
            </form>
            <div class="mt-3">{{ $enrolments->links() }}</div>
        </section>

        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <h2 class="p-6 text-xl font-semibold">Waiver register</h2>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left"><tr><th class="px-4 py-3">Student</th><th class="px-4 py-3">Programme</th><th class="px-4 py-3">Authorized by</th><th class="px-4 py-3">Date</th><th class="px-4 py-3">Reason</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($waivers as $waiver)
                        <tr wire:key="certificate-waiver-{{ $waiver->id }}">
                            <td class="px-4 py-3">{{ $waiver->studentEnrolment->student->user->name }}</td>
                            <td class="px-4 py-3">{{ $waiver->studentEnrolment->programme->name }}</td>
                            <td class="px-4 py-3">{{ $waiver->authorizer->name }}</td>
                            <td class="px-4 py-3">{{ $waiver->waived_at->toDateString() }}</td>
                            <td class="px-4 py-3">{{ $waiver->reason }}</td>
                        </tr>
                    @empty
                        <tr><td class="px-4 py-6 text-slate-500" colspan="5">No financial waivers have been recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $waivers->links() }}</div>
        </section>
    @endif

    @if ($page === 'revoke')
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-xl font-semibold">Revoke an issued certificate</h2>
            @if ($issuedCertificates->isEmpty())
                <p class="mt-3 text-slate-600">There are no issued certificates available to revoke.</p>
            @endif
            <form wire:submit="revoke" class="mt-5 grid gap-4 md:max-w-2xl">
                <label class="grid gap-1 text-sm font-medium">Issued certificate
                    <select wire:model="revocationCertificateId" required class="border-slate-300">
                        <option value="">Select certificate</option>
                        @foreach ($issuedCertificates as $certificate)
                            <option value="{{ $certificate->id }}">{{ $certificate->certificate_number }} — {{ $certificate->studentEnrolment->student->user->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium">Revocation reason
                    <textarea wire:model="revocationReason" required maxlength="1000" rows="3" class="border-slate-300"></textarea>
                </label>
                <button type="submit" class="w-fit rounded-lg bg-red-700 px-4 py-2 font-semibold text-white hover:bg-red-800 disabled:opacity-50" wire:loading.attr="disabled">Revoke certificate</button>
            </form>
            <div class="mt-3">{{ $issuedCertificates->links() }}</div>
        </section>

        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <h2 class="p-6 text-xl font-semibold">Issued certificates</h2>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left"><tr><th class="px-4 py-3">Certificate</th><th class="px-4 py-3">Student</th><th class="px-4 py-3">Programme</th><th class="px-4 py-3">Issued</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($issuedCertificates as $certificate)
                        <tr wire:key="issued-certificate-{{ $certificate->id }}">
                            <td class="px-4 py-3">{{ $certificate->certificate_number }}</td>
                            <td class="px-4 py-3">{{ $certificate->studentEnrolment->student->user->name }}</td>
                            <td class="px-4 py-3">{{ $certificate->studentEnrolment->programme->name }}</td>
                            <td class="px-4 py-3">{{ $certificate->issued_at->toDateString() }}</td>
                        </tr>
                    @empty
                        <tr><td class="px-4 py-6 text-slate-500" colspan="4">No issued certificates are available.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @endif

    @if ($page === 'register')
        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <h2 class="p-6 text-xl font-semibold">Certificate register</h2>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left"><tr><th class="px-4 py-3">Certificate</th><th class="px-4 py-3">Student</th><th class="px-4 py-3">Programme</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Issued</th><th class="px-4 py-3">PDF</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($certificates as $certificate)
                        <tr wire:key="certificate-row-{{ $certificate->id }}">
                            <td class="px-4 py-3">{{ $certificate->certificate_number }}</td>
                            <td class="px-4 py-3">{{ $certificate->studentEnrolment->student->user->name }}</td>
                            <td class="px-4 py-3">{{ $certificate->studentEnrolment->programme->name }}</td>
                            <td class="px-4 py-3">{{ ucfirst($certificate->status) }}</td>
                            <td class="px-4 py-3">{{ $certificate->issued_at->toDateString() }}</td>
                            <td class="px-4 py-3">
                                @if ($certificate->status === 'issued')
                                    <a class="text-indigo-700 underline" href="{{ route('certificates.download', $certificate) }}">Download</a>
                                @else
                                    <span class="text-slate-500">Revoked</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="px-4 py-6 text-slate-500" colspan="6">No certificates have been issued.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $certificates->links() }}</div>
        </section>
    @endif
</section>
