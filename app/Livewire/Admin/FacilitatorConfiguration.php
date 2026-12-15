<?php

namespace App\Livewire\Admin;

use App\Domain\Identity\Actions\RecordActivity;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class FacilitatorConfiguration extends Component
{
    use WithPagination;

    public string $name = '';

    public string $email = '';

    public function createFacilitator(RecordActivity $activity): void
    {
        $this->authorizeAccess();
        $this->email = mb_strtolower(trim($this->email));
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);

        $facilitator = DB::transaction(function () use ($data, $activity): User {
            $user = User::query()->create([
                'name' => trim($data['name']),
                'email' => $data['email'],
                'password' => Str::random(64),
                'status' => 'active',
                'activated_at' => now(),
            ]);
            $user->assignRole('Instructor');
            $activity->execute(auth()->user(), 'facilitator.created', $user);

            return $user;
        });

        event(new Registered($facilitator));
        $this->reset(['name', 'email']);
        $this->resetPage();
        session()->flash('status', 'Facilitator account created. An email verification link has been sent.');
    }

    public function render(): View
    {
        $this->authorizeAccess();

        return view('livewire.admin.facilitator-configuration', [
            'facilitators' => User::query()
                ->role('Instructor')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(10),
        ]);
    }

    private function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
    }
}
