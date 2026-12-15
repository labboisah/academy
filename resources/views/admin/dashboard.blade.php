<x-layouts.public title="Academy administration">
    <div class="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-brand-red">Administration</p>
                <h1 class="mt-2 text-3xl font-bold text-brand-navy">Academy configuration and management</h1>
                <p class="mt-2 max-w-3xl text-slate-600">Manage academy details, academic structure, admissions, and operational settings from one place.</p>
            </div>
            <a href="{{ route('admin.reports') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-brand-navy transition hover:border-brand-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                View reports
            </a>
        </header>

        @if (session('status'))
            <p class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
        @endif

        @if (auth()->user()?->can('academics.configuration.manage') || auth()->user()?->can('users.manage'))
            <section aria-labelledby="people-heading">
                <div class="mb-4">
                    <h2 id="people-heading" class="text-xl font-bold text-brand-navy">People and facilities</h2>
                    <p class="mt-1 text-sm text-slate-600">Manage departments, teaching spaces, and facilitator accounts.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @can('academics.configuration.manage')
                        <a href="{{ route('admin.departments') }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-navy hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                            <h3 class="font-bold text-brand-navy group-hover:text-brand-red">Department</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">Create and archive academy departments.</p>
                            <span class="mt-4 inline-block text-sm font-semibold text-brand-navy">Manage departments <span aria-hidden="true">→</span></span>
                        </a>
                        <a href="{{ route('admin.classrooms') }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-navy hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                            <h3 class="font-bold text-brand-navy group-hover:text-brand-red">Classroom</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">Manage teaching spaces and their capacity.</p>
                            <span class="mt-4 inline-block text-sm font-semibold text-brand-navy">Manage classrooms <span aria-hidden="true">→</span></span>
                        </a>
                    @endcan
                    @can('users.manage')
                        <a href="{{ route('admin.facilitators') }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-navy hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                            <h3 class="font-bold text-brand-navy group-hover:text-brand-red">Facilitator</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">Create and review Instructor accounts.</p>
                            <span class="mt-4 inline-block text-sm font-semibold text-brand-navy">Manage facilitators <span aria-hidden="true">→</span></span>
                        </a>
                    @endcan
                </div>
            </section>
        @endif

        <section aria-labelledby="setup-heading">
            <div class="mb-4">
                <h2 id="setup-heading" class="text-xl font-bold text-brand-navy">Configuration and settings</h2>
                <p class="mt-1 text-sm text-slate-600">Open only the areas your account is authorized to manage.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @can('academics.configuration.manage')
                    <a href="{{ route('admin.academy.profile') }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-navy hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                        <h3 class="font-bold text-brand-navy group-hover:text-brand-red">Academy Profile</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Set the academy name, contact information, timezone, locale, and currency.</p>
                        <span class="mt-4 inline-block text-sm font-semibold text-brand-navy">Manage profile <span aria-hidden="true">→</span></span>
                    </a>
                    <a href="{{ route('admin.academy.session') }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-navy hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                        <h3 class="font-bold text-brand-navy group-hover:text-brand-red">Academic Session</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Create and manage the academic periods used by programmes and enrolments.</p>
                        <span class="mt-4 inline-block text-sm font-semibold text-brand-navy">Manage sessions <span aria-hidden="true">→</span></span>
                    </a>
                    @if (auth()->user()?->hasRole('Super Admin'))
                        <a href="{{ route('admin.academy.payment-charges') }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-navy hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                            <h3 class="font-bold text-brand-navy group-hover:text-brand-red">Payment charges</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">Configure gateway charges and invoice VAT rates.</p>
                            <span class="mt-4 inline-block text-sm font-semibold text-brand-navy">Manage charges <span aria-hidden="true">→</span></span>
                        </a>
                    @endif
                    <a href="{{ route('admin.academy.grade-scale') }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-navy hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                        <h3 class="font-bold text-brand-navy group-hover:text-brand-red">Grade Scale</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Define score bands and the grades used to evaluate results.</p>
                        <span class="mt-4 inline-block text-sm font-semibold text-brand-navy">Manage grade scales <span aria-hidden="true">→</span></span>
                    </a>
                @endcan

                @can('admissions.configure')
                    <a href="{{ route('admin.admissions.setup') }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-navy hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                        <h3 class="font-bold text-brand-navy group-hover:text-brand-red">Programme families and fees</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Assign programmes to families and configure application fees and currencies.</p>
                        <span class="mt-4 inline-block text-sm font-semibold text-brand-navy">Configure admissions <span aria-hidden="true">→</span></span>
                    </a>
                @endcan

                @can('academics.structure.manage')
                    <a href="{{ route('admin.academics.catalog', ['section' => 'programmes']) }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-navy hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                        <h3 class="font-bold text-brand-navy group-hover:text-brand-red">Programmes, courses, and modules</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Manage programmes, courses, modules, mappings, batches, offerings, and delivery schedules.</p>
                        <span class="mt-4 inline-block text-sm font-semibold text-brand-navy">Manage academic structure <span aria-hidden="true">→</span></span>
                    </a>
                @endcan

                @can('admissions.view')
                    <a href="{{ route('admin.admissions') }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-navy hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                        <h3 class="font-bold text-brand-navy group-hover:text-brand-red">Application review</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Review candidate submissions and continue the admissions workflow.</p>
                        <span class="mt-4 inline-block text-sm font-semibold text-brand-navy">Review applications <span aria-hidden="true">→</span></span>
                    </a>
                @endcan

                @can('academics.results.approve')
                    <a href="{{ route('admin.results') }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-navy hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                        <h3 class="font-bold text-brand-navy group-hover:text-brand-red">Academic results</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Review and manage academic results.</p>
                        <span class="mt-4 inline-block text-sm font-semibold text-brand-navy">Manage academic outcomes <span aria-hidden="true">→</span></span>
                    </a>
                @endcan

                @can('certificates.view')
                    <a href="{{ route('admin.certificates') }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-navy hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                        <h3 class="font-bold text-brand-navy group-hover:text-brand-red">Certificates</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Review certificate eligibility and manage certificate records.</p>
                        <span class="mt-4 inline-block text-sm font-semibold text-brand-navy">Manage certificates <span aria-hidden="true">→</span></span>
                    </a>
                @endcan

                @can('audit.view')
                    <a href="{{ route('admin.audit') }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-navy hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
                        <h3 class="font-bold text-brand-navy group-hover:text-brand-red">Audit history</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Review the recorded history of sensitive academy and account changes.</p>
                        <span class="mt-4 inline-block text-sm font-semibold text-brand-navy">View audit history <span aria-hidden="true">→</span></span>
                    </a>
                @endcan
            </div>
        </section>

        <aside class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm leading-6 text-amber-950">
            Payment gateway credentials, mail credentials, and other deployment secrets must be managed through environment configuration or a secret manager, not stored in the academy database.
        </aside>

        <section aria-labelledby="reports-heading" class="space-y-4">
            <h2 id="reports-heading" class="text-xl font-bold text-brand-navy">Academy overview</h2>
            @livewire('shared.reports-dashboard')
        </section>
    </div>
</x-layouts.public>
