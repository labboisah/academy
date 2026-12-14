<?php

namespace App\Livewire\Public;

use App\Domain\Admissions\Actions\SaveApplication;
use App\Domain\Admissions\Actions\StartApplication;
use App\Domain\Finance\Actions\StartApplicationPayment;
use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\CourseModule;
use App\Models\ProgrammeFamily;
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

    public string $moduleSelectionMode = 'all';

    /** @var array<int, int|string> */
    public array $selectedModuleIds = [];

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

        $this->personal = array_merge($this->personal, $application->personal_information ?? []);
        $this->contact = array_merge($this->contact, $application->contact_information ?? []);
        $this->education = array_merge($this->education, $application->education_background ?? []);
        $this->experience = array_merge($this->experience, $application->experience_interest_outcome ?? []);
        $this->guardian = array_merge($this->guardian, $application->guardian_information ?? []);
        $this->moduleSelectionMode = $application->module_selection_mode ?? 'all';
        $this->selectedModuleIds = $application->modules()->pluck('course_modules.id')->all();
        $this->studentConsent = $application->student_consent;
        $this->guardianConsent = $application->guardian_consent;
    }

    public function updatedProgrammeFamilyId(): void
    {
        $this->programmeId = null;
    }

    public function start(
        StartApplication $startApplication,
        StartApplicationPayment $startPayment,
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
        );

        if ($application->status === 'In Progress') {
            return redirect()->route('admissions.application.edit', $application);
        }

        $validatedPaymentMethod = ['type' => 'v3'];

        try {
            $nameParts = preg_split('/\s+/', trim((string) auth()->user()->name), 2) ?: [];
            $checkout = $startPayment->execute(
                auth()->user(),
                $application,
                [
                    'name' => [
                        'first' => $nameParts[0] ?? 'Applicant',
                        'last' => $nameParts[1] ?? '',
                    ],
                ],
                $validatedPaymentMethod,
            );
        } catch (ConnectionException|RequestException|\RuntimeException $exception) {
            report($exception);
            $message = $exception instanceof ConnectionException
                ? 'Flutterwave could not be reached due to a temporary network or DNS connection issue. Please try again.'
                : (str_contains($exception->getMessage(), 'Forbidden')
                || str_contains($exception->getMessage(), 'HTTP 403')
                    ? 'Flutterwave denied this payment request (403 Forbidden). Verify that the V4 sandbox credentials belong to the intended account and that direct-charge/payment-method features are approved for this account.'
                    : $exception->getMessage());
            $this->addError('paymentMethod', $message);

            return null;
        }

        $this->pendingPaymentId = $checkout['payment_id'];
        $this->paymentReference = $checkout['reference'];
        $this->paymentInstruction = is_array($checkout['next_action']['payment_instruction'] ?? null)
            ? $checkout['next_action']['payment_instruction']
            : null;
        $this->paymentMessage = $checkout['status'] === 'successful'
            ? 'Your application fee has been verified.'
            : 'Your payment is awaiting Flutterwave confirmation.';

        if ($checkout['status'] === 'successful') {
            return redirect()->route('admissions.application.edit', $application);
        }

        if (is_string($checkout['checkout_url']) && $checkout['checkout_url'] !== '') {
            return redirect()->away($checkout['checkout_url']);
        }

        return null;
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
        $modules = $application
            ? $this->availableModules($application)
            : collect();
        $selectedModules = $this->moduleSelectionMode === 'all'
            ? $modules
            : $modules->whereIn('id', array_map('intval', $this->selectedModuleIds));
        $tuitionTotal = BigDecimal::zero();
        $hasUnpricedModule = $selectedModules->isEmpty();

        foreach ($selectedModules as $module) {
            if ($module->tuition_fee === null) {
                $hasUnpricedModule = true;
                break;
            }

            $tuitionTotal = $tuitionTotal->plus((string) $module->tuition_fee);
        }

        return view('livewire.public.application-form', [
            'families' => $families,
            'programmes' => $families
                ->firstWhere('id', (int) $this->programmeFamilyId)
                ?->programmes ?? collect(),
            'sessions' => AcademicSession::query()
                ->where('status', 'active')
                ->orderByDesc('starts_on')
                ->get(),
            'modules' => $modules,
            'tuitionTotal' => $hasUnpricedModule ? null : $tuitionTotal->toScale(2)->__toString(),
            'application' => $application,
            'uploadedDocumentTypes' => $application
                ? $application->documents()->pluck('document_type')->all()
                : [],
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function applicationRules(bool $submit): array
    {
        $required = $submit ? 'required' : 'nullable';
        $application = $this->ownedApplication();

        return [
            'personal.first_name' => [$required, 'string', 'max:100'],
            'personal.middle_name' => ['nullable', 'string', 'max:100'],
            'personal.last_name' => [$required, 'string', 'max:100'],
            'personal.date_of_birth' => [$required, 'date', 'before:today'],
            'personal.gender' => [$required, Rule::in(['Female', 'Male', 'Prefer not to say'])],
            'personal.nationality' => [$required, 'string', 'max:100'],
            'contact.phone' => [$required, 'string', 'max:30'],
            'contact.alternate_phone' => ['nullable', 'string', 'max:30'],
            'contact.address' => [$required, 'string', 'max:1000'],
            'contact.state' => ['nullable', 'string', 'max:100'],
            'contact.local_government_area' => ['nullable', 'string', 'max:100'],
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
            'moduleSelectionMode' => [$required, Rule::in(['all', 'custom'])],
            'selectedModuleIds' => ['array'],
            'selectedModuleIds.*' => ['integer', 'distinct'],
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
        return [
            'personal_information' => $validated['personal'],
            'contact_information' => $validated['contact'],
            'education_background' => $validated['education'],
            'experience_interest_outcome' => $validated['experience'],
            'guardian_information' => $validated['guardian'],
            'module_selection_mode' => $validated['moduleSelectionMode'],
            'selected_module_ids' => $validated['selectedModuleIds'] ?? [],
            'student_consent' => (bool) ($validated['studentConsent'] ?? false),
            'guardian_consent' => (bool) ($validated['guardianConsent'] ?? false),
        ];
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

        return Application::query()
            ->where('user_id', auth()->id())
            ->findOrFail($this->applicationId);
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
     * @return Collection<int, CourseModule>
     */
    private function availableModules(Application $application)
    {
        return CourseModule::query()
            ->where('status', 'active')
            ->whereHas('course.programmeMappings', fn ($query) => $query
                ->where('admission_programme_id', $application->admission_programme_id))
            ->with('course')
            ->orderBy('course_id')
            ->orderBy('sort_order')
            ->get();
    }
}
