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
                <div x-data="flutterwavePaymentForm({{ \Illuminate\Support\Js::from($encryptionKey) }})">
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

                    @if ($paymentChallenge === 'requires_pin')
                        <form class="mt-5 grid gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4" x-on:submit.prevent="submitAuthorization">
                            <label class="grid gap-1 text-sm font-medium">
                                Card PIN
                                <input type="password" x-model="pin" inputmode="numeric" autocomplete="off" required class="rounded-md border-slate-300">
                            </label>
                            <p class="text-sm text-amber-900">Your PIN is encrypted in this browser before it is sent for authorization.</p>
                            <button type="submit" :disabled="processing" class="rounded-lg bg-brand-navy px-5 py-3 font-semibold text-white disabled:opacity-60">Authorize payment</button>
                        </form>
                    @elseif ($paymentChallenge === 'requires_otp')
                        <form class="mt-5 grid gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4" x-on:submit.prevent="submitAuthorization">
                            <label class="grid gap-1 text-sm font-medium">
                                One-time passcode
                                <input type="text" wire:model="authorizationCode" inputmode="numeric" autocomplete="one-time-code" required class="rounded-md border-slate-300">
                                @error('authorizationCode')<span class="text-red-700">{{ $message }}</span>@enderror
                            </label>
                            <button type="submit" :disabled="processing" class="rounded-lg bg-brand-navy px-5 py-3 font-semibold text-white disabled:opacity-60">Verify passcode</button>
                        </form>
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

                        @if ($paymentDetailsStep)
                        <div class="grid gap-4 rounded-lg border border-slate-200 p-4 sm:col-span-2 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <h3 class="font-semibold text-brand-navy">Billing details</h3>
                                <p class="mt-1 text-sm text-slate-600">Flutterwave requires these details to create a secure payment request. Card numbers and CVV are encrypted in your browser and are not sent to the academy server.</p>
                            </div>
                            <label class="grid gap-1 text-sm font-medium">First name
                                <input type="text" wire:model="billing.first_name" autocomplete="given-name" required class="rounded-md border-slate-300">
                                @error('billing.first_name')<span class="text-red-700">{{ $message }}</span>@enderror
                            </label>
                            <label class="grid gap-1 text-sm font-medium">Last name
                                <input type="text" wire:model="billing.last_name" autocomplete="family-name" required class="rounded-md border-slate-300">
                                @error('billing.last_name')<span class="text-red-700">{{ $message }}</span>@enderror
                            </label>
                            <label class="grid gap-1 text-sm font-medium">Account email
                                <input type="email" value="{{ auth()->user()->email }}" readonly class="rounded-md border-slate-300 bg-slate-50">
                            </label>
                            <label class="grid gap-1 text-sm font-medium">Phone number (digits only)
                                <input type="tel" wire:model="billing.phone_number" inputmode="numeric" autocomplete="tel-national" required class="rounded-md border-slate-300">
                                @error('billing.phone_number')<span class="text-red-700">{{ $message }}</span>@enderror
                            </label>
                        </div>

                        <label class="grid gap-1 text-sm font-medium sm:col-span-2">
                            Payment method
                            <select wire:model.live="paymentMethod" x-on:change="clearCard" class="rounded-md border-slate-300">
                                @foreach ($paymentMethods as $value => $label)
                                    <option value="{{ $value }}" @disabled(! $supportsPaymentMethod($value, $feeCurrency))>
                                        {{ $label }}{{ $supportsPaymentMethod($value, $feeCurrency) ? '' : ' (unavailable for '.$feeCurrency.')' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('paymentMethod')<span class="text-red-700">{{ $message }}</span>@enderror
                        </label>

                        <section x-show="$wire.paymentMethod === 'card'" class="grid gap-4 rounded-lg border border-slate-200 p-4 sm:col-span-2 sm:grid-cols-2">
                            <h3 class="font-semibold text-brand-navy sm:col-span-2">Card details</h3>
                            <p class="text-xs text-slate-600 sm:col-span-2">Card data is encrypted in this browser before it is sent to Flutterwave.</p>
                            <label class="grid gap-1 text-sm font-medium sm:col-span-2">Card number
                                <input type="text" x-model="cardNumber" inputmode="numeric" autocomplete="cc-number" maxlength="23" x-bind:required="$wire.paymentMethod === 'card'" class="rounded-md border-slate-300">
                            </label>
                            <label class="grid gap-1 text-sm font-medium">Expiry month
                                <input type="text" x-model="expiryMonth" inputmode="numeric" autocomplete="cc-exp-month" maxlength="2" placeholder="MM" x-bind:required="$wire.paymentMethod === 'card'" class="rounded-md border-slate-300">
                            </label>
                            <label class="grid gap-1 text-sm font-medium">Expiry year
                                <input type="text" x-model="expiryYear" inputmode="numeric" autocomplete="cc-exp-year" maxlength="4" placeholder="YY or YYYY" x-bind:required="$wire.paymentMethod === 'card'" class="rounded-md border-slate-300">
                            </label>
                            <label class="grid gap-1 text-sm font-medium">CVV
                                <input type="password" x-model="cardCvv" inputmode="numeric" autocomplete="cc-csc" maxlength="4" x-bind:required="$wire.paymentMethod === 'card'" class="rounded-md border-slate-300">
                            </label>
                        </section>

                        @if ($paymentMethod === 'bank_transfer')
                            <p class="rounded-md bg-slate-50 p-3 text-sm text-slate-700 sm:col-span-2">A unique virtual bank account instruction will be generated for this payment.</p>
                        @elseif ($paymentMethod === 'mobile_money')
                            <div class="grid gap-4 rounded-lg border border-slate-200 p-4 sm:col-span-2 sm:grid-cols-2">
                                <label class="grid gap-1 text-sm font-medium">Mobile money country calling code
                                    <input type="text" wire:model="mobileMoney.country_code" inputmode="numeric" required class="rounded-md border-slate-300">
                                    @error('mobileMoney.country_code')<span class="text-red-700">{{ $message }}</span>@enderror
                                </label>
                                <label class="grid gap-1 text-sm font-medium">Mobile money network
                                    <input type="text" wire:model="mobileMoney.network" placeholder="For example, MTN" required class="rounded-md border-slate-300">
                                    @error('mobileMoney.network')<span class="text-red-700">{{ $message }}</span>@enderror
                                </label>
                                <label class="grid gap-1 text-sm font-medium">Mobile wallet phone number
                                    <input type="tel" wire:model="mobileMoney.phone_number" inputmode="numeric" required class="rounded-md border-slate-300">
                                    @error('mobileMoney.phone_number')<span class="text-red-700">{{ $message }}</span>@enderror
                                </label>
                            </div>
                        @elseif ($paymentMethod === 'ussd')
                            <div class="grid gap-3 rounded-lg border border-slate-200 p-4 sm:col-span-2">
                                <button type="button" wire:click="loadUssdBanks" wire:loading.attr="disabled" wire:target="loadUssdBanks" class="rounded-md border border-brand-navy px-3 py-2 text-sm font-semibold text-brand-navy justify-self-start disabled:opacity-60">Load supported banks</button>
                                @if ($bankListError)<p class="text-sm text-red-700">{{ $bankListError }}</p>@endif
                                <label class="grid gap-1 text-sm font-medium">Bank
                                    <select wire:model="ussdBankCode" required class="rounded-md border-slate-300" @disabled(empty($supportedBanks))>
                                        <option value="">Select a bank</option>
                                        @foreach ($supportedBanks as $bank)<option wire:key="bank-{{ $bank['code'] }}" value="{{ $bank['code'] }}">{{ $bank['name'] }}</option>@endforeach
                                    </select>
                                    @error('ussdBankCode')<span class="text-red-700">{{ $message }}</span>@enderror
                                </label>
                            </div>
                        @elseif ($paymentMethod === 'opay')
                            <p class="rounded-md bg-slate-50 p-3 text-sm text-slate-700 sm:col-span-2">Flutterwave will redirect you to OPay authorization when the charge is created.</p>
                        @endif
                        @endif

                        @error('programme_family_id')<p class="text-sm text-red-700 sm:col-span-2">{{ $message }}</p>@enderror
                        @if ($paymentDetailsStep)
                            <button type="submit" :disabled="processing" wire:loading.attr="disabled" wire:target="start" class="rounded-lg bg-brand-navy px-5 py-3 font-semibold text-white disabled:opacity-60 sm:col-span-2">
                                <span wire:loading.remove wire:target="start">Pay application fee with Flutterwave</span>
                                <span wire:loading wire:target="start">Preparing secure payment…</span>
                            </button>
                        @else
                            <button type="button" wire:click="proceedToPayment" wire:loading.attr="disabled" wire:target="proceedToPayment" class="rounded-lg bg-brand-navy px-5 py-3 font-semibold text-white disabled:opacity-60 sm:col-span-2">
                                <span wire:loading.remove wire:target="proceedToPayment">Proceed to payment</span>
                                <span wire:loading wire:target="proceedToPayment">Preparing payment details…</span>
                            </button>
                        @endif
                    </form>
                </div>
            @endif
        </section>
    @else
        <section class="mb-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wide text-brand-red">Application {{ $application->reference }}</p>
            <h2 class="mt-1 text-2xl font-bold text-brand-navy">{{ $application->programme->name }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ $application->family->name }} · {{ $application->session->name }} · Application fee paid</p>
        </section>

        <form wire:submit="submit" class="grid gap-6">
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
                <label class="grid gap-1 text-sm font-medium">State (optional)
                    <input type="text" wire:model="contact.state" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Local government area (optional)
                    <input type="text" wire:model="contact.local_government_area" class="rounded-md border-slate-300">
                </label>
            </section>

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

            <section class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="text-xl font-bold text-brand-navy">Programme modules and tuition</h2>
                    <p class="mt-1 text-sm text-slate-600">Choose all modules or select a custom set. Tuition is calculated from the selected modules.</p>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="radio" wire:model.live="moduleSelectionMode" value="all">
                    All modules
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="radio" wire:model.live="moduleSelectionMode" value="custom">
                    Custom selection
                </label>
                @if ($moduleSelectionMode === 'custom')
                    <div class="grid gap-2 sm:col-span-2">
                        @forelse ($modules as $module)
                            <label wire:key="module-{{ $module->id }}" class="flex items-start gap-3 rounded-md border border-slate-200 p-3 text-sm">
                                <input type="checkbox" wire:model="selectedModuleIds" value="{{ $module->id }}" class="mt-1">
                                <span class="grid gap-1">
                                    <span class="font-semibold">{{ $module->course->name }} — {{ $module->title }}</span>
                                    <span class="text-slate-600">{{ $module->tuition_fee === null ? 'Tuition fee not configured' : $application->fee_currency.' '.$module->tuition_fee }}</span>
                                </span>
                            </label>
                        @empty
                            <p class="text-sm text-amber-800" role="status">No active modules are configured for this programme.</p>
                        @endforelse
                    </div>
                @endif
                @error('selectedModuleIds')<p class="text-sm text-red-700 sm:col-span-2">{{ $message }}</p>@enderror
                @if ($tuitionTotal !== null)
                    <p class="rounded-md bg-slate-50 p-3 text-sm sm:col-span-2">Estimated tuition: <strong>{{ $application->fee_currency }} {{ $tuitionTotal }}</strong></p>
                @else
                    <p class="rounded-md bg-amber-50 p-3 text-sm text-amber-900 sm:col-span-2" role="status">Tuition will be available when module fees and your selection are configured.</p>
                @endif
            </section>

            <section class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="text-xl font-bold text-brand-navy">6. Required document uploads</h2>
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

            <section class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="text-xl font-bold text-brand-navy">7. Guardian information</h2>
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

            <section class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-bold text-brand-navy">7. Student or guardian consent</h2>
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

            @error('application')<p class="rounded-md bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
            @error('documents')<p class="rounded-md bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
            <div class="flex flex-wrap justify-end gap-3">
                <button type="button" wire:click="saveDraft" wire:loading.attr="disabled" wire:target="saveDraft" class="rounded-lg border border-brand-navy px-5 py-3 font-semibold text-brand-navy disabled:opacity-60">
                    <span wire:loading.remove wire:target="saveDraft">Save draft</span>
                    <span wire:loading wire:target="saveDraft">Saving…</span>
                </button>
                <button type="submit" wire:loading.attr="disabled" wire:target="submit" class="rounded-lg bg-brand-navy px-5 py-3 font-semibold text-white disabled:opacity-60">
                    <span wire:loading.remove wire:target="submit">Submit application</span>
                    <span wire:loading wire:target="submit">Submitting…</span>
                </button>
            </div>
        </form>
    @endif
</div>
