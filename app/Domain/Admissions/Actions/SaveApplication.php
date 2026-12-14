<?php

namespace App\Domain\Admissions\Actions;

use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\CourseModule;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class SaveApplication
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, TemporaryUploadedFile|null>  $documents
     */
    public function execute(
        User $actor,
        Application $application,
        array $data,
        array $documents,
        bool $submit,
    ): Application {
        if ($actor->status !== 'active') {
            throw new AuthorizationException;
        }

        if ($application->user_id !== $actor->id) {
            abort(404);
        }

        return DB::transaction(function () use ($actor, $application, $data, $documents, $submit): Application {
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);
            if ($application->status !== 'In Progress') {
                throw ValidationException::withMessages([
                    'application' => 'Complete payment before editing application information.',
                ]);
            }

            $selectedModules = $this->selectedModules($application, $data, $submit);
            $tuitionTotal = BigDecimal::zero();
            $moduleSnapshots = [];

            foreach ($selectedModules as $module) {
                if ($module->tuition_fee === null) {
                    if ($submit) {
                        throw ValidationException::withMessages([
                            'selected_module_ids' => 'A tuition fee has not been configured for every selected module.',
                        ]);
                    }

                    $moduleSnapshots = [];
                    $tuitionTotal = null;
                    break;
                }

                $tuitionTotal = $tuitionTotal->plus((string) $module->tuition_fee);
                $moduleSnapshots[$module->id] = [
                    'tuition_amount' => (string) $module->tuition_fee,
                ];
            }

            $this->storeDocuments($application, $documents);
            $application->modules()->sync($moduleSnapshots);

            $application->fill([
                'personal_information' => $data['personal_information'],
                'contact_information' => $data['contact_information'],
                'education_background' => $data['education_background'],
                'experience_interest_outcome' => $data['experience_interest_outcome'],
                'guardian_information' => $data['guardian_information'],
                'module_selection_mode' => $data['module_selection_mode'],
                'tuition_total' => $tuitionTotal?->toScale(2)->__toString(),
            ]);

            if ($submit) {
                $profile = $this->saveApplicantProfile($actor, $application, $data);
                $this->assertRequiredDocumentsExist($application);
                $this->assertConsent($data);

                $application->fill([
                    'applicant_profile_id' => $profile->id,
                    'student_consent' => true,
                    'guardian_consent' => (bool) ($data['guardian_consent'] ?? false),
                    'consent_version' => 'admissions-2026-12-13-v1',
                    'consented_at' => now(),
                    'status' => 'Submitted',
                    'submitted_at' => now(),
                ]);
            }

            $application->save();

            if ($submit) {
                $application->histories()->create([
                    'from_status' => 'In Progress',
                    'to_status' => 'Submitted',
                    'actor_id' => $actor->id,
                    'created_at' => now(),
                ]);
            }

            return $application->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, CourseModule>
     */
    private function selectedModules(Application $application, array $data, bool $submit)
    {
        $availableModules = CourseModule::query()
            ->where('status', 'active')
            ->whereHas('course.programmeMappings', fn ($query) => $query
                ->where('admission_programme_id', $application->admission_programme_id))
            ->with('course')
            ->orderBy('course_id')
            ->orderBy('sort_order')
            ->get();

        if ($availableModules->isEmpty()) {
            if ($submit) {
                throw ValidationException::withMessages([
                    'selected_module_ids' => 'No active modules are configured for this programme.',
                ]);
            }

            return $availableModules;
        }

        if ($data['module_selection_mode'] === 'all') {
            return $availableModules;
        }

        $selectedIds = array_values(array_unique(array_map('intval', $data['selected_module_ids'] ?? [])));
        if ($submit && $selectedIds === []) {
            throw ValidationException::withMessages([
                'selected_module_ids' => 'Select at least one module or choose all modules.',
            ]);
        }

        $selectedModules = $availableModules->whereIn('id', $selectedIds)->values();
        if ($selectedModules->count() !== count($selectedIds)) {
            throw ValidationException::withMessages([
                'selected_module_ids' => 'One or more selected modules are not available for this programme.',
            ]);
        }

        return $selectedModules;
    }

    /**
     * @param  array<string, TemporaryUploadedFile|null>  $documents
     */
    private function storeDocuments(Application $application, array $documents): void
    {
        $types = [
            'photo' => 'Photo',
            'nin_document' => 'NIN',
            'indigene_document' => 'Indigene',
            'birth_certificate' => 'Birth Certificate',
        ];

        foreach ($types as $key => $type) {
            $file = $documents[$key] ?? null;
            if (! $file instanceof TemporaryUploadedFile) {
                continue;
            }

            $existing = ApplicationDocument::query()
                ->where('application_id', $application->id)
                ->where('document_type', $type)
                ->first();
            $oldPath = $existing?->path;
            $path = $file->store('admissions/applications/'.$application->id, 'private');
            $record = ApplicationDocument::query()->updateOrCreate(
                ['application_id' => $application->id, 'document_type' => $type],
                [
                    'disk' => 'private',
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    'size' => $file->getSize(),
                    'uploaded_at' => now(),
                ],
            );

            if ($oldPath !== null && $oldPath !== $record->path) {
                DB::afterCommit(fn () => Storage::disk('private')->delete($oldPath));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveApplicantProfile(
        User $actor,
        Application $application,
        array $data,
    ): ApplicantProfile {
        if ($application->applicant_profile_id !== null) {
            $managedProfile = ApplicantProfile::query()
                ->whereKey($application->applicant_profile_id)
                ->where('guardian_user_id', $actor->id)
                ->where('is_managed', true)
                ->firstOrFail();

            $managedProfile->fill([
                'first_name' => $data['personal_information']['first_name'],
                'last_name' => $data['personal_information']['last_name'],
                'phone' => $data['contact_information']['phone'],
                'date_of_birth' => $data['personal_information']['date_of_birth'],
                'address' => $data['contact_information']['address'],
            ])->save();

            return $managedProfile;
        }

        $profile = ApplicantProfile::query()
            ->where('user_id', $actor->id)
            ->first();

        if (! $profile) {
            $profile = ApplicantProfile::query()
                ->where('email', mb_strtolower($actor->email))
                ->first();

            if ($profile && $profile->user_id !== null && $profile->user_id !== $actor->id) {
                abort(404);
            }

            if ($profile && ! $actor->hasVerifiedEmail()) {
                throw ValidationException::withMessages([
                    'contact_information.email' => 'Verify this account email before claiming an existing applicant profile.',
                ]);
            }

            $profile ??= new ApplicantProfile;
        }

        if ($profile->exists && Application::query()
            ->where('applicant_profile_id', $profile->id)
            ->where('admission_programme_id', $application->admission_programme_id)
            ->where('academic_session_id', $application->academic_session_id)
            ->where('id', '!=', $application->id)
            ->exists()) {
            throw ValidationException::withMessages([
                'application' => 'An application for this programme and session already exists on this account.',
            ]);
        }

        $profile->fill([
            'user_id' => $actor->id,
            'first_name' => $data['personal_information']['first_name'],
            'last_name' => $data['personal_information']['last_name'],
            'email' => mb_strtolower($actor->email),
            'phone' => $data['contact_information']['phone'],
            'date_of_birth' => $data['personal_information']['date_of_birth'],
            'address' => $data['contact_information']['address'],
        ])->save();

        return $profile;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertRequiredDocumentsExist(Application $application): void
    {
        $requiredTypes = ['Photo', 'NIN', 'Indigene', 'Birth Certificate'];
        $existingTypes = $application->documents()->pluck('document_type')->all();
        $missingTypes = array_diff($requiredTypes, $existingTypes);

        if ($missingTypes !== []) {
            throw ValidationException::withMessages([
                'documents' => 'Upload all required documents: '.implode(', ', $missingTypes).'.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertConsent(array $data): void
    {
        if (! ($data['student_consent'] ?? false)) {
            throw ValidationException::withMessages([
                'student_consent' => 'You must accept the application declaration before submission.',
            ]);
        }

        $dateOfBirth = Carbon::parse($data['personal_information']['date_of_birth']);
        if ($dateOfBirth->age < 18) {
            $guardian = $data['guardian_information'];
            if (blank($guardian['name'] ?? null)
                || blank($guardian['relationship'] ?? null)
                || blank($guardian['phone'] ?? null)) {
                throw ValidationException::withMessages([
                    'guardian.name' => 'Complete guardian name, relationship, and phone for applicants under 18.',
                ]);
            }

            if (! ($data['guardian_consent'] ?? false)) {
                throw ValidationException::withMessages([
                    'guardian_consent' => 'Guardian consent is required for applicants under 18.',
                ]);
            }
        }
    }
}
