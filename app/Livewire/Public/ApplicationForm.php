<?php

namespace App\Livewire\Public;

use App\Models\AcademicSession;
use App\Models\AdmissionProgramme;
use App\Models\ApplicantProfile;
use App\Models\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class ApplicationForm extends Component
{
    use WithFileUploads;

    public array $form = [
        'first_name' => '',
        'last_name' => '',
        'email' => '',
        'phone' => '',
        'date_of_birth' => '',
        'address' => '',
    ];

    public int|string|null $programme_id = null;

    public int|string|null $academic_session_id = null;

    public $document;

    public ?string $reference = null;

    public function submit(): void
    {
        $data = $this->validate([
            'form.first_name' => ['required', 'string', 'max:100'],
            'form.last_name' => ['required', 'string', 'max:100'],
            'form.email' => ['required', 'email', 'max:255'],
            'form.phone' => ['required', 'string', 'max:30'],
            'form.date_of_birth' => ['nullable', 'date', 'before:today'],
            'form.address' => ['nullable', 'string', 'max:1000'],
            'programme_id' => ['required', 'integer', Rule::exists('admission_programmes', 'id')->where('status', 'active')],
            'academic_session_id' => ['required', 'integer', Rule::exists('academic_sessions', 'id')->whereIn('status', ['draft', 'active'])],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:5120'],
        ])['form'];

        $data['email'] = Str::lower(trim($data['email']));
        if (ApplicantProfile::query()
            ->whereRaw('LOWER(email) = ?', [$data['email']])
            ->exists()) {
            throw ValidationException::withMessages([
                'form.email' => 'This email cannot be used to submit another application here. Sign in or contact admissions.',
            ]);
        }

        $application = DB::transaction(function () use ($data) {
            $applicant = ApplicantProfile::query()->firstOrCreate(
                ['email' => $data['email']],
                array_diff_key($data, ['email' => true]),
            );

            if (! $applicant->wasRecentlyCreated) {
                throw ValidationException::withMessages([
                    'form.email' => 'This email cannot be used to submit another application here. Sign in or contact admissions.',
                ]);
            }

            $application = Application::query()->create([
                'applicant_profile_id' => $applicant->id,
                'admission_programme_id' => $this->programme_id,
                'academic_session_id' => $this->academic_session_id,
                'reference' => 'KBA-'.now()->format('Y').'-'.Str::upper(Str::random(8)),
                'status' => 'Submitted',
                'submitted_at' => now(),
            ]);

            $application->histories()->create([
                'from_status' => null,
                'to_status' => 'Submitted',
                'actor_id' => null,
                'created_at' => now(),
            ]);

            if ($this->document) {
                $path = $this->document->store('admissions/documents', 'private');
                $application->documents()->create([
                    'document_type' => 'Supporting document',
                    'disk' => 'private',
                    'path' => $path,
                    'original_name' => $this->document->getClientOriginalName(),
                    'mime_type' => $this->document->getMimeType(),
                    'size' => $this->document->getSize(),
                    'uploaded_at' => now(),
                ]);
            }

            return $application;
        });

        $this->reference = $application->reference;
        $this->reset('document');
        session()->flash('status', 'Application submitted.');
    }

    public function render()
    {
        return view('livewire.public.application-form', [
            'programmes' => AdmissionProgramme::query()->where('status', 'active')->orderBy('name')->get(),
            'sessions' => AcademicSession::query()->whereIn('status', ['draft', 'active'])->orderByDesc('starts_on')->get(),
        ]);
    }
}
