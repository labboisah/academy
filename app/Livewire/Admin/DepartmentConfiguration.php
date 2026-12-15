<?php

namespace App\Livewire\Admin;

use App\Domain\Identity\Actions\RecordActivity;
use App\Models\Department;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class DepartmentConfiguration extends Component
{
    public array $department = [];

    public function mount(): void
    {
        $this->authorizeAccess();
        $this->department = ['name' => '', 'code' => '', 'is_active' => true];
    }

    public function saveDepartment(RecordActivity $activity): void
    {
        $this->authorizeAccess();
        $data = $this->validate([
            'department.name' => ['required', 'string', 'max:255'],
            'department.code' => ['required', 'string', 'max:30', 'unique:departments,code'],
            'department.is_active' => ['boolean'],
        ])['department'];

        $department = Department::query()->create($data);
        $activity->execute(auth()->user(), 'department.created', $department);
        $this->reset('department');
        session()->flash('status', 'Department created.');
    }

    public function archiveDepartment(int $id, RecordActivity $activity): void
    {
        $this->authorizeAccess();
        $department = Department::query()->findOrFail($id);
        $department->update(['is_active' => false]);
        $activity->execute(auth()->user(), 'department.archived', $department);
        session()->flash('status', 'Department archived.');
    }

    public function render(): View
    {
        $this->authorizeAccess();

        return view('livewire.admin.department-configuration', [
            'departments' => Department::query()->orderBy('name')->orderBy('id')->get(),
        ]);
    }

    private function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);
    }
}
