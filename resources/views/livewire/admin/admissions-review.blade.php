<div class="mx-auto max-w-7xl px-4 py-10">
    <h1 class="text-3xl font-bold">Admissions review</h1>
    @if (session('status'))
        <p class="mt-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
    @endif

    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left">Reference</th>
                    <th class="px-4 py-3 text-left">Applicant</th>
                    <th class="px-4 py-3 text-left">Programme family</th>
                    <th class="px-4 py-3 text-left">Programme</th>
                    <th class="px-4 py-3 text-left">Session</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($applications as $application)
                    <tr wire:key="application-{{ $application->id }}">
                        <td class="px-4 py-3">{{ $application->reference }}</td>
                        <td class="px-4 py-3">{{ $application->applicant->first_name }} {{ $application->applicant->last_name }}</td>
                        <td class="px-4 py-3">{{ $application->family?->name }}</td>
                        <td class="px-4 py-3">{{ $application->programme->name }}</td>
                        <td class="px-4 py-3">{{ $application->session->name }}</td>
                        <td class="px-4 py-3">{{ $application->status }}</td>
                        <td class="px-4 py-3">
                            <button type="button" wire:click="viewApplication({{ $application->id }})" wire:loading.attr="disabled" class="font-semibold text-indigo-700 disabled:opacity-50">View</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No submitted applications.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($selectedApplication)
        <div class="mt-6 rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="font-semibold">Application {{ $selectedApplication->reference }}</h2>
            <div class="mt-4 grid gap-4 border-b border-slate-200 pb-5 sm:grid-cols-2">
                <div>
                    <h3 class="font-semibold">Personal information</h3>
                    <p class="mt-1 text-sm">{{ data_get($selectedApplication->personal_information, 'first_name') }} {{ data_get($selectedApplication->personal_information, 'middle_name') }} {{ data_get($selectedApplication->personal_information, 'last_name') }}</p>
                    <p class="text-sm">{{ data_get($selectedApplication->personal_information, 'date_of_birth') }} · {{ data_get($selectedApplication->personal_information, 'gender') }}</p>
                </div>
                <div>
                    <h3 class="font-semibold">Contact information</h3>
                    <p class="mt-1 text-sm">{{ $selectedApplication->applicant?->email }} · {{ data_get($selectedApplication->contact_information, 'phone') }}</p>
                    <p class="text-sm">{{ data_get($selectedApplication->contact_information, 'address') }}</p>
                </div>
                <div>
                    <h3 class="font-semibold">Education background</h3>
                    <p class="mt-1 text-sm">{{ data_get($selectedApplication->education_background, 'highest_qualification') }} · {{ data_get($selectedApplication->education_background, 'institution') }}</p>
                    <p class="text-sm">{{ data_get($selectedApplication->education_background, 'qualification_details') }}</p>
                </div>
                <div>
                    <h3 class="font-semibold">Experience and outcomes</h3>
                    <p class="mt-1 text-sm">Experience: {{ data_get($selectedApplication->experience_interest_outcome, 'experience') }}</p>
                    <p class="text-sm">Interests: {{ data_get($selectedApplication->experience_interest_outcome, 'interests') }}</p>
                    <p class="text-sm">Expected outcome: {{ data_get($selectedApplication->experience_interest_outcome, 'expected_outcome') }}</p>
                </div>
                <div>
                    <h3 class="font-semibold">Guardian</h3>
                    <p class="mt-1 text-sm">{{ data_get($selectedApplication->guardian_information, 'name') }} · {{ data_get($selectedApplication->guardian_information, 'relationship') }}</p>
                    <p class="text-sm">{{ data_get($selectedApplication->guardian_information, 'phone') }} · {{ data_get($selectedApplication->guardian_information, 'email') }}</p>
                </div>
                <div>
                    <h3 class="font-semibold">Consent and programme skills</h3>
                    <p class="mt-1 text-sm">Student consent: {{ $selectedApplication->student_consent ? 'Recorded' : 'Missing' }} · Guardian consent: {{ $selectedApplication->guardian_consent ? 'Recorded' : 'Not required' }}</p>
                    @if ($selectedApplication->skills->isNotEmpty())
                        <p class="text-sm">{{ $selectedApplication->skill_selection_mode === 'all' ? 'All skills' : 'Custom skills' }} · Tuition {{ $selectedApplication->tuition_currency ?? $selectedApplication->fee_currency }} {{ $selectedApplication->tuition_total }} · Duration {{ $selectedApplication->training_duration_weeks !== null ? $selectedApplication->training_duration_weeks.' weeks' : 'Not recorded' }}</p>
                        <ul class="mt-1 list-inside list-disc text-sm">
                            @foreach ($selectedApplication->skills as $skill)
                                <li wire:key="review-skill-{{ $skill->id }}">{{ $skill->name }} — {{ $selectedApplication->tuition_currency ?? $selectedApplication->fee_currency }} {{ $skill->pivot->fee_amount }} · {{ $skill->pivot->duration_weeks !== null ? $skill->pivot->duration_weeks.' weeks' : 'Duration not recorded' }}</li>
                            @endforeach
                        </ul>
                    @elseif ($selectedApplication->modules->isNotEmpty())
                        <p class="text-sm">Legacy module selection · Tuition {{ $selectedApplication->fee_currency }} {{ $selectedApplication->tuition_total }}</p>
                    @else
                        <p class="text-sm">General Skills tuition · {{ $selectedApplication->tuition_currency ?? $selectedApplication->fee_currency }} {{ $selectedApplication->tuition_total }}</p>
                    @endif
                </div>
                <div class="sm:col-span-2">
                    <h3 class="font-semibold">Uploaded documents</h3>
                    <ul class="mt-1 flex flex-wrap gap-3 text-sm">
                        @foreach ($selectedApplication->documents as $document)
                            <li wire:key="review-document-{{ $document->id }}">
                                <a href="{{ route('admissions.documents.download', $document) }}" class="font-semibold text-indigo-700">{{ $document->document_type }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            @if (in_array($selectedApplication->status, ['Submitted', 'Under Review'], true))
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <label class="grid gap-1 text-sm">Status
                        <select wire:model.change="actionStatus" class="rounded-md border-slate-300">
                            <option value="">Select</option>
                            @if ($selectedApplication->status === 'Submitted')
                                <option value="Under Review">Under Review</option>
                            @else
                                <option value="Approved">Approved</option>
                            @endif
                            <option value="Rejected">Rejected</option>
                        </select>
                    </label>
                    <label class="grid gap-1 text-sm sm:col-span-2">Reason
                        <input type="text" wire:model="reason" class="rounded-md border-slate-300">
                        <span class="text-xs text-slate-500">Required when approving or rejecting.</span>
                    </label>
                </div>
                @error('actionStatus')<p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                @error('status')<p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                @error('reason')<p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                <div class="mt-4 flex flex-wrap gap-3">
                    <button type="button" wire:click="updateApplicationStatus()" wire:loading.attr="disabled" wire:target="updateApplicationStatus" class="rounded-md bg-indigo-700 px-4 py-2 text-sm text-white disabled:opacity-50">
                        <span wire:loading.remove wire:target="updateApplicationStatus">Update status</span>
                        <span wire:loading wire:target="updateApplicationStatus">Updating...</span>
                    </button>
                </div>
            @else
                <p class="mt-4 text-sm text-slate-600">This application has a final status and cannot be changed.</p>
            @endif
            <div class="mt-4 flex flex-wrap gap-3">
                @if ($selectedApplication->status === 'Approved' && ! $selectedApplication->student)
                    <button type="button" wire:click="convertApplicationToStudent()" wire:loading.attr="disabled" wire:target="convertApplicationToStudent" class="rounded-md border border-indigo-700 px-4 py-2 text-sm text-indigo-700 disabled:opacity-50">
                        <span wire:loading.remove wire:target="convertApplicationToStudent">Convert to student</span>
                        <span wire:loading wire:target="convertApplicationToStudent">Registering...</span>
                    </button>
                @elseif ($selectedApplication->student)
                    <p class="self-center text-sm font-medium text-emerald-700">Registered as {{ $selectedApplication->student->student_number }}</p>
                @else
                    <p class="self-center text-sm text-slate-600">Approve this application before converting it to a student.</p>
                @endif
            </div>
        </div>
    @endif
</div>
