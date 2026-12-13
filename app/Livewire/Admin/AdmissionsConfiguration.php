<?php

namespace App\Livewire\Admin;

use App\Domain\Admissions\Actions\ConfigureProgrammeFamily;
use App\Domain\Identity\Actions\RecordActivity;
use App\Models\AdmissionProgramme;
use App\Models\ProgrammeFamily;
use Illuminate\Validation\Rule;
use Livewire\Component;

class AdmissionsConfiguration extends Component
{
    public ?int $familyId = null;

    public array $family = [
        'name' => '',
        'code' => '',
        'application_fee' => '',
        'fee_currency' => 'NGN',
        'status' => 'active',
    ];

    /** @var array<int, int|string> */
    public array $programmeIds = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);
    }

    public function edit(int $familyId): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);
        $family = ProgrammeFamily::query()->with('programmes')->findOrFail($familyId);
        $this->familyId = $family->id;
        $this->family = $family->only(['name', 'code', 'application_fee', 'fee_currency', 'status']);
        $this->programmeIds = $family->programmes->modelKeys();
    }

    public function save(
        ConfigureProgrammeFamily $configureProgrammeFamily,
        RecordActivity $activity,
    ): void {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);

        $validated = $this->validate([
            'family.name' => ['required', 'string', 'max:255'],
            'family.code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('programme_families', 'code')->ignore($this->familyId),
            ],
            'family.application_fee' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'family.fee_currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'family.status' => ['required', Rule::in(['active', 'inactive'])],
            'programmeIds' => ['array'],
            'programmeIds.*' => ['required', 'integer', 'distinct', 'exists:admission_programmes,id'],
        ]);

        $family = $configureProgrammeFamily->execute(
            auth()->user(),
            $this->familyId ? ProgrammeFamily::query()->findOrFail($this->familyId) : null,
            [
                ...$validated['family'],
                'programme_ids' => array_map('intval', $validated['programmeIds'] ?? []),
            ],
        );
        $activity->execute(auth()->user(), 'programme_family.saved', $family);
        $this->resetForm();
        session()->flash('status', 'Programme family and application fee saved.');
    }

    public function resetForm(): void
    {
        $this->reset('familyId', 'programmeIds');
        $this->family = [
            'name' => '',
            'code' => '',
            'application_fee' => '',
            'fee_currency' => 'NGN',
            'status' => 'active',
        ];
    }

    public function render()
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);

        return view('livewire.admin.admissions-configuration', [
            'families' => ProgrammeFamily::query()->with('programmes')->orderBy('name')->get(),
            'programmes' => AdmissionProgramme::query()->orderBy('name')->get(),
        ]);
    }
}
