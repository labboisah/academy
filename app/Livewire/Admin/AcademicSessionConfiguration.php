<?php

namespace App\Livewire\Admin;

use App\Domain\Identity\Actions\RecordActivity;
use App\Models\AcademicSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class AcademicSessionConfiguration extends Component
{
    public array $session = [];

    public function mount(): void
    {
        $this->authorizeAccess();
        $this->session = [
            'name' => '',
            'code' => '',
            'starts_on' => '',
            'ends_on' => '',
            'is_current' => false,
            'status' => 'active',
        ];
    }

    public function saveSession(RecordActivity $activity): void
    {
        $this->authorizeAccess();
        $data = $this->validate([
            'session.name' => ['required', 'string', 'max:100'],
            'session.code' => ['required', 'string', 'max:30', 'unique:academic_sessions,code'],
            'session.starts_on' => ['required', 'date'],
            'session.ends_on' => ['required', 'date', 'after:session.starts_on'],
            'session.is_current' => ['boolean'],
            'session.status' => ['required', Rule::in(['draft', 'active', 'archived'])],
        ])['session'];

        DB::transaction(function () use ($data, $activity): void {
            if ($data['is_current']) {
                AcademicSession::query()->update(['is_current' => false]);
            }

            $session = AcademicSession::query()->create($data);
            $activity->execute(auth()->user(), 'academic_session.created', $session);
        });

        $this->reset('session');
        session()->flash('status', 'Academic session created.');
    }

    public function archiveSession(int $id, RecordActivity $activity): void
    {
        $this->authorizeAccess();
        $session = AcademicSession::query()->findOrFail($id);
        $session->update(['status' => 'archived', 'is_current' => false]);
        $activity->execute(auth()->user(), 'academic_session.archived', $session);
        session()->flash('status', 'Academic session archived.');
    }

    public function render()
    {
        $this->authorizeAccess();

        return view('livewire.admin.academic-session-configuration', [
            'sessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
        ]);
    }

    private function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);
    }
}
