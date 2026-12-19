<?php

namespace App\Domain\Admissions\Actions;

use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ProgrammeSkill;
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

            $programme = $application->programme;
            $tuitionTotal = null;
            $trainingDurationWeeks = null;
            $skillSnapshots = [];
            $skillSelectionMode = null;

            if ($programme->skills_mode === 'specific') {
                $skillSelectionMode = $data['skill_selection_mode'] ?? null;
                $selectedSkills = $this->selectedSkills($application, $data, $submit);

                if ($selectedSkills->isEmpty()) {
                    if ($submit) {
                        throw ValidationException::withMessages([
                            'selectedSkillIds' => 'Select at least one skill or choose all skills.',
                        ]);
                    }
                } else {
                    $tuitionTotal = BigDecimal::zero();
                    $configuredDurationWeeks = 0;
                    $allSelectedSkillsHaveDuration = true;

                    foreach ($selectedSkills as $skill) {
                        $tuitionTotal = $tuitionTotal->plus((string) $skill->fee_amount);
                        if ($skill->duration_weeks === null || $skill->duration_weeks < 1) {
                            $allSelectedSkillsHaveDuration = false;
                        } else {
                            $configuredDurationWeeks += $skill->duration_weeks;
                        }

                        $skillSnapshots[$skill->id] = [
                            'fee_amount' => (string) $skill->fee_amount,
                            'duration_weeks' => $skill->duration_weeks,
                        ];
                    }

                    if ($submit && ! $allSelectedSkillsHaveDuration) {
                        throw ValidationException::withMessages([
                            'selectedSkillIds' => 'Configure a training duration for every selected skill before submission.',
                        ]);
                    }

                    if ($allSelectedSkillsHaveDuration) {
                        $trainingDurationWeeks = $configuredDurationWeeks;
                    }
                }
            } elseif ($programme->fee_amount !== null) {
                $tuitionTotal = BigDecimal::of((string) $programme->fee_amount);
            } elseif ($submit) {
                throw ValidationException::withMessages([
                    'tuition_total' => 'Configure a general skills tuition fee for this programme before submission.',
                ]);
            }

            $this->storeDocuments($application, $documents);
            $application->modules()->sync([]);
            $application->skills()->sync($skillSnapshots);

            $application->fill([
                'personal_information' => $data['personal_information'],
                'contact_information' => $data['contact_information'],
                'education_background' => $data['education_background'],
                'experience_interest_outcome' => $data['experience_interest_outcome'],
                'guardian_information' => $data['guardian_information'],
                'module_selection_mode' => null,
                'skill_selection_mode' => $skillSelectionMode,
                'tuition_total' => $tuitionTotal?->toScale(2)->__toString(),
                'tuition_currency' => $programme->fee_currency,
                'training_duration_weeks' => $trainingDurationWeeks,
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
                    'status' => 'Under Review',
                    'submitted_at' => now(),
                ]);
            }

            $application->save();

            if ($submit) {
                $application->histories()->create([
                    'from_status' => 'In Progress',
                    'to_status' => 'Under Review',
                    'actor_id' => $actor->id,
                    'created_at' => now(),
                ]);
            }

            return $application->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, ProgrammeSkill>
     */
    private function selectedSkills(Application $application, array $data, bool $submit): Collection
    {
        $availableSkills = ProgrammeSkill::query()
            ->where('status', 'active')
            ->where('admission_programme_id', $application->admission_programme_id)
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        if (! in_array($data['skill_selection_mode'] ?? null, ['all', 'custom'], true)) {
            throw ValidationException::withMessages([
                'skillSelectionMode' => 'Choose all skills or a custom skill selection.',
            ]);
        }

        if ($data['skill_selection_mode'] === 'all') {
            if ($submit && $availableSkills->isEmpty()) {
                throw ValidationException::withMessages([
                    'selectedSkillIds' => 'No active skills are configured for this programme.',
                ]);
            }

            return $availableSkills;
        }

        $selectedIds = array_values(array_unique(array_map('intval', $data['selected_skill_ids'] ?? [])));
        $selectedSkills = $availableSkills->whereIn('id', $selectedIds)->values();
        if ($selectedSkills->count() !== count($selectedIds)) {
            throw ValidationException::withMessages([
                'selectedSkillIds' => 'One or more selected skills are not available for this programme.',
            ]);
        }

        return $selectedSkills;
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
