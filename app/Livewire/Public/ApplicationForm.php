<?php

namespace App\Livewire\Public;

use App\Domain\Admissions\Actions\SaveApplication;
use App\Domain\Admissions\Actions\StartApplication;
use App\Domain\Finance\Actions\GenerateApplicationInvoice;
use App\Models\AcademicSession;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\ProgrammeFamily;
use App\Models\ProgrammeSkill;
use App\Support\NigeriaLocations;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class ApplicationForm extends Component
{
    use WithFileUploads;

    public ?int $applicationId = null;

    public int|string|null $programmeFamilyId = null;

    public int|string|null $programmeId = null;

    public int|string|null $academicSessionId = null;

    public ?int $pendingPaymentId = null;

    public ?string $paymentReference = null;

    public ?string $paymentMessage = null;

    public ?array $paymentInstruction = null;

    public int $currentStep = 1;

    /** @var array<int, string> */
    public array $sectionTitles = [
        1 => 'Personal information',
        2 => 'Contact information',
        3 => 'Education background',
        4 => 'Experience, interests and expected outcome',
        5 => 'Skills selection',
        6 => 'Document uploads',
        7 => 'Guardian information',
        8 => 'Consent',
    ];

    public array $personal = [
        'first_name' => '',
        'middle_name' => '',
        'last_name' => '',
        'date_of_birth' => '',
        'gender' => '',
        'nationality' => 'Nigerian',
    ];

    public array $contact = [
        'phone' => '',
        'alternate_phone' => '',
        'address' => '',
        'state' => '',
        'local_government_area' => '',
    ];

    public array $education = [
        'highest_qualification' => '',
        'institution' => '',
        'graduation_year' => '',
        'qualification_details' => '',
    ];

    public array $experience = [
        'experience' => '',
        'interests' => '',
        'expected_outcome' => '',
    ];

    public array $guardian = [
        'name' => '',
        'relationship' => '',
        'phone' => '',
        'email' => '',
    ];

    public string $skillSelectionMode = 'all';

    /** @var array<int, int|string> */
    public array $selectedSkillIds = [];

    public bool $studentConsent = false;

    public bool $guardianConsent = false;

    public $photo;

    public $ninDocument;

    public $indigeneDocument;

    public $birthCertificate;

    public function mount(?int $applicationId = null): void
    {
        $this->applicationId = $applicationId;

        if ($applicationId === null) {
            $this->prefillAuthenticatedUser();
            $this->prefillActiveManagedChild();

            $retryApplicationId = request()->query('application');
            if (is_numeric($retryApplicationId)) {
                $application = Application::query()
                    ->where('user_id', auth()->id())
                    ->where('status', 'Awaiting Payment')
                    ->findOrFail((int) $retryApplicationId);

                $this->programmeFamilyId = $application->programme_family_id;
                $this->programmeId = $application->admission_programme_id;
                $this->academicSessionId = $application->academic_session_id;
            }

            return;
        }

        $application = $this->ownedApplication();
        abort_unless($application->status === 'In Progress', 404);

        $this->prefillAuthenticatedUser();
        $this->prefillActiveManagedChild();
        $this->personal = array_merge($this->personal, $application->personal_information ?? []);
        $this->contact = array_merge($this->contact, $application->contact_information ?? []);
        $this->education = array_merge($this->education, $application->education_background ?? []);
        $this->experience = array_merge($this->experience, $application->experience_interest_outcome ?? []);
        $this->guardian = array_merge($this->guardian, $application->guardian_information ?? []);
        $this->skillSelectionMode = $application->skill_selection_mode ?? 'all';
        $this->selectedSkillIds = $application->skills()->pluck('programme_skills.id')->all();
        $this->studentConsent = $application->student_consent;
        $this->guardianConsent = $application->guardian_consent;
    }

    public function updatedProgrammeFamilyId(): void
    {
        $this->programmeId = null;
    }

    private function prefillAuthenticatedUser(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $profile = $user->applicantProfile()->first();
        $name = preg_split('/\s+/', trim((string) $user->name), 2) ?: [];

        $this->personal['first_name'] = $profile?->first_name
            ?: ($name[0] ?? '');
        $this->personal['last_name'] = $profile?->last_name
            ?: ($name[1] ?? '');
        $this->personal['date_of_birth'] = $profile?->date_of_birth?->format('Y-m-d') ?: '';

        $this->contact['phone'] = $profile?->phone ?: '';
        $this->contact['address'] = $profile?->address ?: '';
    }

    private function prefillActiveManagedChild(): void
    {
        $profileId = session('managed_applicant_profile_id');
        if (! is_numeric($profileId)) {
            return;
        }

        $profile = ApplicantProfile::query()
            ->whereKey((int) $profileId)
            ->where('guardian_user_id', auth()->id())
            ->where('is_managed', true)
            ->first();
        if (! $profile) {
            session()->forget('managed_applicant_profile_id');

            return;
        }

        $this->personal['first_name'] = $profile->first_name;
        $this->personal['last_name'] = $profile->last_name;
        $this->personal['date_of_birth'] = $profile->date_of_birth?->format('Y-m-d') ?: '';
        $this->contact['phone'] = $profile->phone;
        $this->contact['address'] = $profile->address ?: '';
    }

    public function updatedContactState(): void
    {
        $this->contact['local_government_area'] = '';
    }

    public function start(
        StartApplication $startApplication,
        GenerateApplicationInvoice $generateInvoice,
    ): mixed {
        abort_unless(auth()->check(), 403);
        $validated = $this->validate([
            'programmeFamilyId' => [
                'required',
                'integer',
                Rule::exists('programme_families', 'id')->where('status', 'active'),
            ],
            'programmeId' => [
                'required',
                'integer',
                Rule::exists('admission_programmes', 'id')
                    ->where('programme_family_id', $this->programmeFamilyId)
                    ->where('status', 'active'),
            ],
            'academicSessionId' => [
                'required',
                'integer',
                Rule::exists('academic_sessions', 'id')->where('status', 'active'),
            ],
        ]);

        $application = $startApplication->execute(
            auth()->user(),
            (int) $validated['programmeFamilyId'],
            (int) $validated['programmeId'],
            (int) $validated['academicSessionId'],
            is_numeric(session('managed_applicant_profile_id'))
                ? (int) session('managed_applicant_profile_id')
                : null,
        );

        if ($application->status === 'In Progress') {
            return redirect()->route('admissions.application.edit', $application);
        }

        $invoice = $generateInvoice->execute(auth()->user(), $application);

        return redirect()->route('admissions.invoices.show', $invoice);
    }

    public function saveDraft(SaveApplication $saveApplication): void
    {
        $validated = $this->validate($this->applicationRules(submit: false));
        $saveApplication->execute(
            auth()->user(),
            $this->ownedApplication(),
            $this->applicationData($validated),
            $this->uploadedDocuments(),
            false,
        );

        $this->resetUploads();
        session()->flash('status', 'Your application draft has been saved.');
    }

    public function previousStep(): void
    {
        if ($this->currentStep > 1) {
            $this->currentStep--;

            if ($this->currentStep === 5 && ! $this->isSpecificSkillsApplication()) {
                $this->currentStep--;
            }
        }
    }

    public function saveAndContinue(SaveApplication $saveApplication): void
    {
        $this->validate($this->stepRules($this->currentStep, submit: false));
        $this->saveDraftAndResetUploads($saveApplication);
        $this->nextStep();
    }

    public function nextStep(): void
    {
        $this->validate($this->stepRules($this->currentStep, submit: false));

        if ($this->currentStep < count($this->sectionTitles)) {
            $this->currentStep++;

            if ($this->currentStep === 5 && ! $this->isSpecificSkillsApplication()) {
                $this->currentStep++;
            }
        }
    }

    private function saveDraftAndResetUploads(SaveApplication $saveApplication): void
    {
        $validated = $this->validate($this->applicationRules(submit: false));
        $saveApplication->execute(
            auth()->user(),
            $this->ownedApplication(),
            $this->applicationData($validated),
            $this->uploadedDocuments(),
            false,
        );

        $this->resetUploads();
        session()->flash('status', 'Your application draft has been saved.');
    }

    public function submit(SaveApplication $saveApplication): mixed
    {
        $validated = $this->validate($this->applicationRules(submit: true));
        $application = $saveApplication->execute(
            auth()->user(),
            $this->ownedApplication(),
            $this->applicationData($validated),
            $this->uploadedDocuments(),
            true,
        );

        return redirect()->route('admissions.applications')
            ->with('status', 'Your application was submitted successfully. Download acknowledgement '.$application->reference.'.');
    }

    public function render()
    {
        $families = ProgrammeFamily::query()
            ->where('status', 'active')
            ->whereHas('programmes', fn ($query) => $query->where('status', 'active'))
            ->with(['programmes' => fn ($query) => $query
                ->where('status', 'active')
                ->orderBy('name')])
            ->orderBy('name')
            ->get();

        $application = $this->applicationId ? $this->ownedApplication() : null;
        $isSpecificSkills = $application?->programme->skills_mode === 'specific';
        $skills = $isSpecificSkills
            ? $this->availableSkills($application)
            : collect();
        $selectedSkills = $this->skillSelectionMode === 'all'
            ? $skills
            : $skills->whereIn('id', array_map('intval', $this->selectedSkillIds));
        $tuitionTotal = null;
        $trainingDurationWeeks = null;
        $hasUnconfiguredSkillDuration = false;

        if ($application && $isSpecificSkills && $selectedSkills->isNotEmpty()) {
            $tuitionTotal = BigDecimal::zero();
            foreach ($selectedSkills as $skill) {
                $tuitionTotal = $tuitionTotal->plus((string) $skill->fee_amount);
            }
            $tuitionTotal = $tuitionTotal->toScale(2)->__toString();
            $hasUnconfiguredSkillDuration = $selectedSkills->contains(fn ($skill) => $skill->duration_weeks === null || $skill->duration_weeks < 1);

            if (! $hasUnconfiguredSkillDuration) {
                $trainingDurationWeeks = (int) $selectedSkills->sum('duration_weeks');
            }
        } elseif ($application && ! $isSpecificSkills && $application->programme->fee_amount !== null) {
            $tuitionTotal = (string) $application->programme->fee_amount;
        }

        $displaySectionTitles = $isSpecificSkills
            ? array_values($this->sectionTitles)
            : array_values(array_diff_key($this->sectionTitles, [5 => true]));
        $displayStep = ! $isSpecificSkills && $this->currentStep > 5
            ? $this->currentStep - 1
            : $this->currentStep;

        return view('livewire.public.application-form', [
            'families' => $families,
            'programmes' => $families
                ->firstWhere('id', (int) $this->programmeFamilyId)
                ?->programmes ?? collect(),
            'sessions' => AcademicSession::query()
                ->where('status', 'active')
                ->orderByDesc('starts_on')
                ->get(),
            'nigeriaStates' => array_keys(NigeriaLocations::states()),
            'nigeriaLgas' => NigeriaLocations::lgas((string) ($this->contact['state'] ?? '')),
            'skills' => $skills,
            'selectedSkills' => $selectedSkills,
            'isSpecificSkills' => $isSpecificSkills,
            'tuitionTotal' => $tuitionTotal,
            'trainingDurationWeeks' => $trainingDurationWeeks,
            'hasUnconfiguredSkillDuration' => $hasUnconfiguredSkillDuration,
            'displaySectionTitles' => $displaySectionTitles,
            'displayStep' => $displayStep,
            'isLastStep' => $this->currentStep === count($this->sectionTitles),
            'application' => $application,
            'uploadedDocumentTypes' => $application
                ? $application->documents()->pluck('document_type')->all()
                : [],
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function stepRules(int $step, bool $submit): array
    {
        $required = $submit ? 'required' : 'nullable';

        return match ($step) {
            1 => [
                'personal.first_name' => [$required, 'string', 'max:100'],
                'personal.middle_name' => ['nullable', 'string', 'max:100'],
                'personal.last_name' => [$required, 'string', 'max:100'],
                'personal.date_of_birth' => [$required, 'date', 'before:today'],
                'personal.gender' => [$required, Rule::in(['Female', 'Male', 'Prefer not to say'])],
                'personal.nationality' => [$required, 'string', 'max:100'],
            ],
            2 => [
                'contact.phone' => [$required, 'string', 'max:30'],
                'contact.alternate_phone' => ['nullable', 'string', 'max:30'],
                'contact.address' => [$required, 'string', 'max:1000'],
                'contact.state' => [$required, 'string', Rule::in(array_keys(NigeriaLocations::states()))],
                'contact.local_government_area' => [
                    $required,
                    'string',
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        $lgas = NigeriaLocations::lgas((string) $this->contact['state']);
                        if (! in_array($value, $lgas, true)) {
                            $fail('Select a valid local government area for the selected state.');
                        }
                    },
                ],
            ],
            3 => [
                'education.highest_qualification' => [$required, 'string', 'max:150'],
                'education.institution' => [$required, 'string', 'max:255'],
                'education.graduation_year' => ['nullable', 'integer', 'between:1950,'.now()->year],
                'education.qualification_details' => ['nullable', 'string', 'max:2000'],
            ],
            4 => [
                'experience.experience' => ['nullable', 'string', 'max:5000'],
                'experience.interests' => [$required, 'string', 'max:3000'],
                'experience.expected_outcome' => [$required, 'string', 'max:3000'],
            ],
            5 => [
                ...($this->isSpecificSkillsApplication() ? [
                    'skillSelectionMode' => [$required, Rule::in(['all', 'custom'])],
                    'selectedSkillIds' => ['array'],
                    'selectedSkillIds.*' => ['integer', 'distinct'],
                ] : []),
            ],
            6 => [
                'photo' => $this->uploadRules($submit, 'Photo', ['jpg', 'jpeg', 'png'], true),
                'ninDocument' => $this->uploadRules($submit, 'NIN', ['pdf', 'jpg', 'jpeg', 'png']),
                'indigeneDocument' => $this->uploadRules($submit, 'Indigene', ['pdf', 'jpg', 'jpeg', 'png']),
                'birthCertificate' => $this->uploadRules($submit, 'Birth Certificate', ['pdf', 'jpg', 'jpeg', 'png']),
            ],
            7 => [
                'guardian.name' => ['nullable', 'string', 'max:255'],
                'guardian.relationship' => ['nullable', 'string', 'max:100'],
                'guardian.phone' => ['nullable', 'string', 'max:30'],
                'guardian.email' => ['nullable', 'email', 'max:255'],
            ],
            8 => [
                'studentConsent' => $submit ? ['accepted'] : ['boolean'],
                'guardianConsent' => ['boolean'],
            ],
            default => [],
        };
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function applicationRules(bool $submit): array
    {
        $required = $submit ? 'required' : 'nullable';

        $rules = [
            'personal.first_name' => [$required, 'string', 'max:100'],
            'personal.middle_name' => ['nullable', 'string', 'max:100'],
            'personal.last_name' => [$required, 'string', 'max:100'],
            'personal.date_of_birth' => [$required, 'date', 'before:today'],
            'personal.gender' => [$required, Rule::in(['Female', 'Male', 'Prefer not to say'])],
            'personal.nationality' => [$required, 'string', 'max:100'],
            'contact.phone' => [$required, 'string', 'max:30'],
            'contact.alternate_phone' => ['nullable', 'string', 'max:30'],
            'contact.address' => [$required, 'string', 'max:1000'],
            'contact.state' => [$required, 'string', Rule::in(array_keys(NigeriaLocations::states()))],
            'contact.local_government_area' => [
                $required,
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $lgas = NigeriaLocations::lgas((string) $this->contact['state']);
                    if (! in_array($value, $lgas, true)) {
                        $fail('Select a valid local government area for the selected state.');
                    }
                },
            ],
            'education.highest_qualification' => [$required, 'string', 'max:150'],
            'education.institution' => [$required, 'string', 'max:255'],
            'education.graduation_year' => ['nullable', 'integer', 'between:1950,'.now()->year],
            'education.qualification_details' => ['nullable', 'string', 'max:2000'],
            'experience.experience' => ['nullable', 'string', 'max:5000'],
            'experience.interests' => [$required, 'string', 'max:3000'],
            'experience.expected_outcome' => [$required, 'string', 'max:3000'],
            'guardian.name' => ['nullable', 'string', 'max:255'],
            'guardian.relationship' => ['nullable', 'string', 'max:100'],
            'guardian.phone' => ['nullable', 'string', 'max:30'],
            'guardian.email' => ['nullable', 'email', 'max:255'],
            'studentConsent' => $submit ? ['accepted'] : ['boolean'],
            'guardianConsent' => ['boolean'],
            'photo' => $this->uploadRules(
                submit: $submit,
                documentType: 'Photo',
                allowed: ['jpg', 'jpeg', 'png'],
                image: true,
            ),
            'ninDocument' => $this->uploadRules(
                submit: $submit,
                documentType: 'NIN',
                allowed: ['pdf', 'jpg', 'jpeg', 'png'],
            ),
            'indigeneDocument' => $this->uploadRules(
                submit: $submit,
                documentType: 'Indigene',
                allowed: ['pdf', 'jpg', 'jpeg', 'png'],
            ),
            'birthCertificate' => $this->uploadRules(
                submit: $submit,
                documentType: 'Birth Certificate',
                allowed: ['pdf', 'jpg', 'jpeg', 'png'],
            ),
        ];

        if ($this->isSpecificSkillsApplication()) {
            $rules['skillSelectionMode'] = [$required, Rule::in(['all', 'custom'])];
            $rules['selectedSkillIds'] = ['array'];
            $rules['selectedSkillIds.*'] = ['integer', 'distinct'];
        }

        return $rules;
    }

    /**
     * @param  array<int, string>  $allowed
     * @return array<int, mixed>
     */
    private function uploadRules(bool $submit, string $documentType, array $allowed, bool $image = false): array
    {
        $alreadyUploaded = $this->ownedApplication()
            ->documents()
            ->where('document_type', $documentType)
            ->exists();
        $rules = [$submit && ! $alreadyUploaded ? 'required' : 'nullable', 'file'];

        if ($image) {
            $rules[] = 'image';
        }

        $rules[] = 'mimes:'.implode(',', $allowed);
        $rules[] = 'extensions:'.implode(',', $allowed);
        $rules[] = 'max:'.($image ? '2048' : '5120');

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function applicationData(array $validated): array
    {
        $data = [
            'personal_information' => $validated['personal'],
            'contact_information' => $validated['contact'],
            'education_background' => $validated['education'],
            'experience_interest_outcome' => $validated['experience'],
            'guardian_information' => $validated['guardian'],
            'student_consent' => (bool) ($validated['studentConsent'] ?? false),
            'guardian_consent' => (bool) ($validated['guardianConsent'] ?? false),
        ];

        if (array_key_exists('skillSelectionMode', $validated)) {
            $data['skill_selection_mode'] = $validated['skillSelectionMode'];
            $data['selected_skill_ids'] = $validated['selectedSkillIds'] ?? [];
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function uploadedDocuments(): array
    {
        return [
            'photo' => $this->photo,
            'nin_document' => $this->ninDocument,
            'indigene_document' => $this->indigeneDocument,
            'birth_certificate' => $this->birthCertificate,
        ];
    }

    private function resetUploads(): void
    {
        $this->reset('photo', 'ninDocument', 'indigeneDocument', 'birthCertificate');
    }

    private function ownedApplication(): Application
    {
        abort_unless(
            auth()->check()
                && auth()->user()->status === 'active'
                && $this->applicationId !== null,
            404,
        );

        $query = Application::query()
            ->where('user_id', auth()->id())
            ->whereKey($this->applicationId);
        $managedProfileId = session('managed_applicant_profile_id');
        if (is_numeric($managedProfileId)) {
            $query->where('applicant_profile_id', (int) $managedProfileId);
        }

        return $query->firstOrFail();
    }

    private function ownedApplicationForPayment(): Application
    {
        return Application::query()
            ->where('user_id', auth()->id())
            ->whereHas('payments', fn ($query) => $query
                ->whereKey($this->pendingPaymentId)
                ->where('provider', 'flutterwave'))
            ->firstOrFail();
    }

    /**
     * @return Collection<int, ProgrammeSkill>
     */
    private function availableSkills(Application $application): Collection
    {
        return ProgrammeSkill::query()
            ->where('status', 'active')
            ->where('admission_programme_id', $application->admission_programme_id)
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    private function isSpecificSkillsApplication(): bool
    {
        return $this->applicationId !== null
            && $this->ownedApplication()->programme->skills_mode === 'specific';
    }
}
