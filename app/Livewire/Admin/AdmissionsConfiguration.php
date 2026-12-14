<?php

namespace App\Livewire\Admin;

use App\Domain\Admissions\Actions\ConfigureProgrammeFamily;
use App\Domain\Identity\Actions\RecordActivity;
use App\Models\Application;
use App\Models\ProgrammeFamily;
use Illuminate\Support\Facades\DB;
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

    public bool $showForm = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);
    }

    public function edit(int $familyId): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);
        $family = ProgrammeFamily::query()->findOrFail($familyId);
        $this->familyId = $family->id;
        $this->family = $family->only(['name', 'code', 'application_fee', 'fee_currency', 'status']);
        $this->resetValidation();
        $this->showForm = true;
    }

    public function startCreate(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);
        $this->resetForm();
        $this->showForm = true;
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
        ]);

        $existingFamily = $this->familyId
            ? ProgrammeFamily::query()->findOrFail($this->familyId)
            : null;
        $family = $configureProgrammeFamily->execute(
            auth()->user(),
            $existingFamily,
            [
                ...$validated['family'],
                'programme_ids' => $existingFamily?->programmes()->pluck('id')->all() ?? [],
            ],
        );
        $activity->execute(auth()->user(), 'programme_family.saved', $family);
        $this->resetForm();
        $this->showForm = false;
        session()->flash('status', 'Programme family and application fee saved.');
    }

    public function delete(int $familyId, RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);
        $family = ProgrammeFamily::query()->findOrFail($familyId);

        if ($family->programmes()->exists()
            || Application::query()->where('programme_family_id', $family->id)->exists()) {
            $this->addError('delete', 'This family is assigned to programmes or applications and cannot be deleted.');

            return;
        }

        DB::transaction(function () use ($family, $activity): void {
            $family->delete();
            $activity->execute(auth()->user(), 'programme_family.deleted', $family);
        });

        session()->flash('status', 'Programme family deleted.');
    }

    public function resetForm(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);
        $this->reset('familyId');
        $this->family = [
            'name' => '',
            'code' => '',
            'application_fee' => '',
            'fee_currency' => 'NGN',
            'status' => 'active',
        ];
        $this->resetValidation();
    }

    public function cancelForm(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);
        $this->resetForm();
        $this->showForm = false;
    }

    public function render()
    {
        abort_unless(auth()->user()?->hasPermissionTo('admissions.configure'), 403);

        return view('livewire.admin.admissions-configuration', [
            'families' => ProgrammeFamily::query()->withCount('programmes')->orderBy('name')->paginate(15),
        ]);
    }
}
