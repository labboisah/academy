<div class="mx-auto max-w-5xl">
    @if (session('status'))
        <p class="mb-5 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="mb-5 rounded-md bg-red-50 p-4 text-sm text-red-800" role="alert">
            <p class="font-semibold">Please review the highlighted information.</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! $application)
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-2xl font-bold text-brand-navy">Start an application</h2>
            <p class="mt-2 text-sm text-slate-600">Choose a programme family and programme. The family application fee is paid securely through Flutterwave before the application form opens.</p>

            @if (! auth()->check())
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('login') }}" class="rounded-lg bg-brand-navy px-5 py-3 font-semibold text-white">Sign in to apply</a>
                    <a href="{{ route('register') }}" class="rounded-lg border border-brand-navy px-5 py-3 font-semibold text-brand-navy">Create an account</a>
                </div>
            @elseif ($families->isEmpty())
                <p class="mt-6 rounded-md bg-amber-50 p-4 text-sm text-amber-900" role="status">No active programme families are available yet. Please check back later.</p>
            @else
                @php($selectedFamily = $families->firstWhere('id', (int) $programmeFamilyId))
                @php($feeCurrency = $selectedFamily?->fee_currency ?? config('finance.currency', 'NGN'))
                <div x-data="flutterwavePaymentForm()">
                    @if ($paymentMessage)
                        <div class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900" role="status">
                            <p class="font-semibold">{{ $paymentMessage }}</p>
                            @if ($paymentReference)
                                <p class="mt-1">Payment reference: {{ $paymentReference }}</p>
                            @endif
                            @if ($paymentInstruction)
                                <p class="mt-3">{{ $paymentInstruction['note'] ?? 'Follow the payment instructions to complete your transaction.' }}</p>
                                @if (! empty($paymentInstruction['account_number']))
                                    <dl class="mt-3 grid gap-2 sm:grid-cols-2">
                                        <div><dt class="font-semibold">Bank</dt><dd>{{ $paymentInstruction['account_bank_name'] ?? 'Flutterwave MFB' }}</dd></div>
                                        <div><dt class="font-semibold">Account number</dt><dd class="font-mono">{{ $paymentInstruction['account_number'] }}</dd></div>
                                        @if (! empty($paymentInstruction['expires_at']))
                                            <div><dt class="font-semibold">Account expiry</dt><dd>{{ $paymentInstruction['expires_at'] }}</dd></div>
                                        @endif
                                    </dl>
                                @endif
                            @endif
                        </div>
                    @endif


                    <p x-cloak x-show="error" x-text="error" class="mt-4 rounded-md bg-red-50 p-3 text-sm text-red-800" role="alert"></p>

                    <form x-on:submit.prevent="submitPayment" class="mt-6 grid gap-5 sm:grid-cols-2">
                        <label class="grid gap-1 text-sm font-medium">
                            Programme family
                            <select wire:model.live="programmeFamilyId" class="rounded-md border-slate-300">
                                <option value="">Select a programme family</option>
                                @foreach ($families as $family)
                                    <option wire:key="family-{{ $family->id }}" value="{{ $family->id }}">{{ $family->name }}</option>
                                @endforeach
                            </select>
                            @error('programmeFamilyId')<span class="text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="grid gap-1 text-sm font-medium">
                            Programme
                            <select wire:model="programmeId" wire:key="programmes-{{ $programmeFamilyId ?? 'none' }}" class="rounded-md border-slate-300" @disabled(! $programmeFamilyId)>
                                <option value="">Select a programme</option>
                                @foreach ($programmes as $programme)
                                    <option wire:key="programme-{{ $programme->id }}" value="{{ $programme->id }}">{{ $programme->name }}</option>
                                @endforeach
                            </select>
                            @error('programmeId')<span class="text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="grid gap-1 text-sm font-medium">
                            Academic session
                            <select wire:model="academicSessionId" class="rounded-md border-slate-300">
                                <option value="">Select an academic session</option>
                                @foreach ($sessions as $session)
                                    <option wire:key="session-{{ $session->id }}" value="{{ $session->id }}">{{ $session->name }}</option>
                                @endforeach
                            </select>
                            @error('academicSessionId')<span class="text-red-700">{{ $message }}</span>@enderror
                        </label>
                        @if ($selectedFamily)
                            <p class="self-end rounded-md bg-slate-50 p-3 text-sm text-slate-700">
                                Application fee:
                                <strong>{{ $selectedFamily->fee_currency }} {{ $selectedFamily->application_fee }}</strong>
                            </p>
                        @endif

                        @error('programme_family_id')<p class="text-sm text-red-700 sm:col-span-2">{{ $message }}</p>@enderror
                        <button type="submit" :disabled="processing" wire:loading.attr="disabled" wire:target="start" class="rounded-lg bg-brand-navy px-5 py-3 font-semibold text-white disabled:opacity-60 sm:col-span-2">
                            <span wire:loading.remove wire:target="start">Generate invoice</span>
                            <span wire:loading wire:target="start">Generating invoice…</span>
                        </button>
                    </form>
                </div>
            @endif
        </section>
    @else
        <section class="mb-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wide text-brand-red">Application {{ $application->reference }}</p>
            <h2 class="mt-1 text-2xl font-bold text-brand-navy">{{ $application->programme->name }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ $application->family->name }} · {{ $application->session->name }} · Application fee paid</p>
            <p class="mt-1 text-sm text-slate-600">
                {{ $isSpecificSkills ? 'Specific Skills' : 'General Skills' }} programme
                @if (! $isSpecificSkills && $application->programme->fee_amount !== null)
                    · Tuition {{ $application->programme->fee_currency }} {{ $application->programme->fee_amount }}
                @endif
            </p>
        </section>

        <form wire:submit="submit" class="grid gap-6">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-4">
                    <p class="text-sm font-semibold text-brand-navy">Step {{ $displayStep }} of {{ count($displaySectionTitles) }}</p>
                    <p class="text-sm text-slate-600">{{ $displaySectionTitles[$displayStep - 1] }}</p>
                </div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-brand-navy transition-all" style="width: {{ ($displayStep / count($displaySectionTitles)) * 100 }}%"></div>
                </div>
            </div>

            @if ($currentStep === 1)
            <section class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="text-xl font-bold text-brand-navy">1. Personal information</h2>
                    <p class="mt-1 text-sm text-slate-600">Enter your details as shown on your identification documents.</p>
                </div>
                <label class="grid gap-1 text-sm font-medium">First name
                    <input type="text" wire:model="personal.first_name" autocomplete="given-name" class="rounded-md border-slate-300">
                    @error('personal.first_name')<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm font-medium">Middle name (optional)
                    <input type="text" wire:model="personal.middle_name" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Last name
                    <input type="text" wire:model="personal.last_name" autocomplete="family-name" class="rounded-md border-slate-300">
                    @error('personal.last_name')<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm font-medium">Date of birth
                    <input type="date" wire:model="personal.date_of_birth" class="rounded-md border-slate-300">
                    @error('personal.date_of_birth')<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm font-medium">Gender
                    <select wire:model="personal.gender" class="rounded-md border-slate-300">
                        <option value="">Select</option>
                        <option value="Female">Female</option>
                        <option value="Male">Male</option>
                        <option value="Prefer not to say">Prefer not to say</option>
                    </select>
                    @error('personal.gender')<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm font-medium">Nationality
                    <input type="text" wire:model="personal.nationality" class="rounded-md border-slate-300">
                    @error('personal.nationality')<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
            </section>
            @endif

            @if ($currentStep === 2)
            <section class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="text-xl font-bold text-brand-navy">2. Contact information</h2>
                </div>
                <label class="grid gap-1 text-sm font-medium">Account email
                    <input type="email" value="{{ auth()->user()->email }}" readonly class="rounded-md border-slate-300 bg-slate-50">
                </label>
                <label class="grid gap-1 text-sm font-medium">Phone
                    <input type="tel" wire:model="contact.phone" autocomplete="tel" class="rounded-md border-slate-300">
                    @error('contact.phone')<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm font-medium">Alternative phone (optional)
                    <input type="tel" wire:model="contact.alternate_phone" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium sm:col-span-2">Residential address
                    <textarea wire:model="contact.address" rows="3" class="rounded-md border-slate-300"></textarea>
                    @error('contact.address')<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm font-medium">State
                    <select wire:model.live="contact.state" class="rounded-md border-slate-300">
                        <option value="">Select a state</option>
                        @foreach ($nigeriaStates as $state)
                            <option wire:key="state-{{ Str::slug($state) }}" value="{{ $state }}">{{ $state }}</option>
                        @endforeach
                    </select>
                    @error('contact.state')<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm font-medium">Local government area
                    <select wire:model="contact.local_government_area" class="rounded-md border-slate-300" @disabled($contact['state'] === '' || empty($nigeriaLgas))>
                        <option value="">Select an LGA</option>
                        @foreach ($nigeriaLgas as $lga)
                            <option wire:key="lga-{{ Str::slug($lga) }}" value="{{ $lga }}">{{ $lga }}</option>
                        @endforeach
                    </select>
                    @error('contact.local_government_area')<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
            </section>
            @endif

            @if ($currentStep === 3)
            <section class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="text-xl font-bold text-brand-navy">3. Education background</h2>
                </div>
                <label class="grid gap-1 text-sm font-medium">Highest qualification
                    <input type="text" wire:model="education.highest_qualification" class="rounded-md border-slate-300">
                    @error('education.highest_qualification')<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm font-medium">Institution
                    <input type="text" wire:model="education.institution" class="rounded-md border-slate-300">
                    @error('education.institution')<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm font-medium">Graduation year (optional)
                    <input type="number" wire:model="education.graduation_year" min="1950" max="{{ now()->year }}" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium sm:col-span-2">Qualification details (optional)
                    <textarea wire:model="education.qualification_details" rows="3" class="rounded-md border-slate-300"></textarea>
                </label>
            </section>
            @endif

            @if ($currentStep === 4)
            <section class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <div>
                    <h2 class="text-xl font-bold text-brand-navy">4. Experience, interests and expected outcome</h2>
                </div>
                <label class="grid gap-1 text-sm font-medium">Relevant experience (optional)
                    <textarea wire:model="experience.experience" rows="3" class="rounded-md border-slate-300"></textarea>
                </label>
                <label class="grid gap-1 text-sm font-medium">Interests
                    <textarea wire:model="experience.interests" rows="3" class="rounded-md border-slate-300"></textarea>
                    @error('experience.interests')<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm font-medium">What do you expect to achieve from this programme?
                    <textarea wire:model="experience.expected_outcome" rows="3" class="rounded-md border-slate-300"></textarea>
                    @error('experience.expected_outcome')<span class="text-red-700">{{ $message }}</span>@enderror
                </label>
            </section>
            @endif

            @if ($currentStep === 5)
            <section class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="text-xl font-bold text-brand-navy">5. Skills selection and programme tuition</h2>
                    <p class="mt-1 text-sm text-slate-600">Choose all skills or select a custom set. The programme tuition total is calculated from your selected skills.</p>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="radio" wire:model.live="skillSelectionMode" value="all">
                    All skills
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="radio" wire:model.live="skillSelectionMode" value="custom">
                    Custom skill selection
                </label>
                <div class="grid gap-2 sm:col-span-2">
                    @forelse ($skills as $skill)
                        <label wire:key="skill-{{ $skill->id }}" class="flex items-start gap-3 rounded-md border border-slate-200 p-3 text-sm">
                            <input type="checkbox" wire:model="selectedSkillIds" value="{{ $skill->id }}" class="mt-1" @checked($skillSelectionMode === 'all') @disabled($skillSelectionMode === 'all')>
                            <span class="grid gap-1">
                                <span class="font-semibold">{{ $skill->name }}</span>
                                @if ($skill->description)
                                    <span class="text-slate-600">{{ $skill->description }}</span>
                                @endif
                                <span class="text-slate-600">{{ $application->programme->fee_currency }} {{ $skill->fee_amount }}</span>
                                <span class="text-slate-600">{{ $skill->duration_weeks > 0 ? $skill->duration_weeks.' weeks' : 'Training duration not configured' }}</span>
                            </span>
                        </label>
                    @empty
                        <p class="text-sm text-amber-800" role="status">No active skills are configured for this programme.</p>
                    @endforelse
                </div>
                @error('selectedSkillIds')<p class="text-sm text-red-700 sm:col-span-2">{{ $message }}</p>@enderror
                @if ($tuitionTotal !== null)
                    <p class="rounded-md bg-slate-50 p-3 text-sm sm:col-span-2">Programme tuition/registration fee: <strong>{{ $application->programme->fee_currency }} {{ $tuitionTotal }}</strong></p>
                @else
                    <p class="rounded-md bg-amber-50 p-3 text-sm text-amber-900 sm:col-span-2" role="status">Select at least one active skill to calculate programme tuition.</p>
                @endif
                @if ($trainingDurationWeeks !== null)
                    <p class="rounded-md bg-slate-50 p-3 text-sm sm:col-span-2">Selected skills training duration: <strong>{{ $trainingDurationWeeks }} weeks</strong></p>
                @elseif ($hasUnconfiguredSkillDuration)
                    <p class="rounded-md bg-amber-50 p-3 text-sm text-amber-900 sm:col-span-2" role="status">A training duration must be configured for every selected skill before you can submit.</p>
                @endif
            </section>
            @endif

            @if ($currentStep === 6)
            <section class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="text-xl font-bold text-brand-navy">{{ $displayStep }}. Required document uploads</h2>
                    <p class="mt-1 text-sm text-slate-600">Files are stored privately and are only available to authorized admissions staff.</p>
                </div>
                @foreach ([
                    'photo' => ['Photo', 'JPG or PNG image, max 2 MB.'],
                    'ninDocument' => ['NIN', 'PDF, JPG or PNG, max 5 MB.'],
                    'indigeneDocument' => ['Indigene certificate', 'PDF, JPG or PNG, max 5 MB.'],
                    'birthCertificate' => ['Birth certificate', 'PDF, JPG or PNG, max 5 MB.'],
                ] as $key => [$label, $help])
                    <label class="grid gap-1 text-sm font-medium">
                        {{ $label }}
                        @if (in_array($key === 'photo' ? 'Photo' : ($key === 'ninDocument' ? 'NIN' : ($key === 'indigeneDocument' ? 'Indigene' : 'Birth Certificate')), $uploadedDocumentTypes, true))
                            <span class="text-xs font-normal text-emerald-700">Already uploaded; choose a file only to replace it.</span>
                        @endif
                        <input type="file" wire:model="{{ $key }}" accept="{{ $key === 'photo' ? '.jpg,.jpeg,.png' : '.pdf,.jpg,.jpeg,.png' }}" class="rounded-md border-slate-300">
                        <span class="text-xs font-normal text-slate-500">{{ $help }}</span>
                        @error($key)<span class="text-red-700">{{ $message }}</span>@enderror
                    </label>
                @endforeach
            </section>
            @endif

            @if ($currentStep === 7)
            <section class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="text-xl font-bold text-brand-navy">{{ $displayStep }}. Guardian information</h2>
                    <p class="mt-1 text-sm text-slate-600">Required for applicants under 18; optional otherwise.</p>
                </div>
                <label class="grid gap-1 text-sm font-medium">Guardian name
                    <input type="text" wire:model="guardian.name" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Relationship
                    <input type="text" wire:model="guardian.relationship" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Guardian phone
                    <input type="tel" wire:model="guardian.phone" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Guardian email (optional)
                    <input type="email" wire:model="guardian.email" class="rounded-md border-slate-300">
                </label>
            </section>
            @endif

            @if ($currentStep === 8)
            <section class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-bold text-brand-navy">{{ $displayStep }}. Student or guardian consent</h2>
                <label class="flex items-start gap-3 text-sm">
                    <input type="checkbox" wire:model="studentConsent" class="mt-1">
                    <span>I confirm that the information and documents provided are accurate, and I consent to their use for processing this application.</span>
                </label>
                @error('studentConsent')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
                <label class="flex items-start gap-3 text-sm">
                    <input type="checkbox" wire:model="guardianConsent" class="mt-1">
                    <span>For applicants under 18, I confirm that my guardian has reviewed and consents to this application.</span>
                </label>
                @error('guardianConsent')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
            </section>
            @endif

            @error('application')<p class="rounded-md bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
            @error('documents')<p class="rounded-md bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="button" wire:click="previousStep" @disabled($currentStep === 1) class="rounded-lg border border-slate-300 px-5 py-3 font-semibold text-slate-700 disabled:cursor-not-allowed disabled:opacity-50">
                    Previous
                </button>
                <div class="flex flex-wrap justify-end gap-3">
                    <button type="button" wire:click="saveDraft" wire:loading.attr="disabled" wire:target="saveDraft" class="rounded-lg border border-brand-navy px-5 py-3 font-semibold text-brand-navy disabled:opacity-60">
                        <span wire:loading.remove wire:target="saveDraft">Save draft</span>
                        <span wire:loading wire:target="saveDraft">Saving…</span>
                    </button>
                    @if (! $isLastStep)
                        <button type="button" wire:click="saveAndContinue" wire:loading.attr="disabled" wire:target="saveAndContinue" class="rounded-lg border border-brand-navy px-5 py-3 font-semibold text-brand-navy disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveAndContinue">Save and continue</span>
                            <span wire:loading wire:target="saveAndContinue">Saving…</span>
                        </button>
                        <button type="button" wire:click="nextStep" wire:loading.attr="disabled" wire:target="nextStep" class="rounded-lg bg-brand-navy px-5 py-3 font-semibold text-white disabled:opacity-60">
                            <span wire:loading.remove wire:target="nextStep">Next</span>
                            <span wire:loading wire:target="nextStep">Checking…</span>
                        </button>
                    @else
                        <button type="submit" wire:loading.attr="disabled" wire:target="submit" class="rounded-lg bg-brand-navy px-5 py-3 font-semibold text-white disabled:opacity-60">
                            <span wire:loading.remove wire:target="submit">Submit application</span>
                            <span wire:loading wire:target="submit">Submitting…</span>
                        </button>
                    @endif
                </div>
            </div>
        </form>
    @endif
</div>
