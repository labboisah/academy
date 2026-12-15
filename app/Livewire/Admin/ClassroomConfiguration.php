<?php

namespace App\Livewire\Admin;

use App\Domain\Identity\Actions\RecordActivity;
use App\Models\Classroom;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ClassroomConfiguration extends Component
{
    public array $classroom = [];

    public function mount(): void
    {
        $this->authorizeAccess();
        $this->classroom = ['name' => '', 'code' => '', 'capacity' => null, 'location' => '', 'status' => 'active'];
    }

    public function saveClassroom(RecordActivity $activity): void
    {
        $this->authorizeAccess();
        $data = $this->validate([
            'classroom.name' => ['required', 'string', 'max:255'],
            'classroom.code' => ['required', 'string', 'max:30', 'unique:classrooms,code'],
            'classroom.capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'classroom.location' => ['nullable', 'string', 'max:255'],
            'classroom.status' => ['required', Rule::in(['active', 'inactive', 'archived'])],
        ])['classroom'];

        $classroom = Classroom::query()->create($data);
        $activity->execute(auth()->user(), 'classroom.created', $classroom);
        $this->reset('classroom');
        session()->flash('status', 'Classroom created.');
    }

    public function archiveClassroom(int $id, RecordActivity $activity): void
    {
        $this->authorizeAccess();
        $classroom = Classroom::query()->findOrFail($id);
        $classroom->update(['status' => 'archived']);
        $activity->execute(auth()->user(), 'classroom.archived', $classroom);
        session()->flash('status', 'Classroom archived.');
    }

    public function render(): View
    {
        $this->authorizeAccess();

        return view('livewire.admin.classroom-configuration', [
            'classrooms' => Classroom::query()->orderBy('name')->orderBy('id')->get(),
        ]);
    }

    private function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);
    }
}
