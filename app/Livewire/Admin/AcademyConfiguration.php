<?php

namespace App\Livewire\Admin;

use App\Domain\Identity\Actions\RecordActivity;
use App\Models\AcademyProfile;
use Livewire\Component;

class AcademyConfiguration extends Component
{
    public array $profile = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);

        $profile = AcademyProfile::query()->first();
        $this->profile = $profile ? $profile->toArray() : [
            'name' => config('academy.name'),
            'short_name' => null,
            'email' => null,
            'phone' => null,
            'address' => null,
            'timezone' => config('academy.timezone'),
            'locale' => 'en',
            'currency' => config('academy.currency'),
        ];
    }

    public function saveProfile(RecordActivity $activity): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);
        $data = $this->validate([
            'profile.name' => ['required', 'string', 'max:255'],
            'profile.short_name' => ['nullable', 'string', 'max:100'],
            'profile.email' => ['nullable', 'email', 'max:255'],
            'profile.phone' => ['nullable', 'string', 'max:30'],
            'profile.address' => ['nullable', 'string', 'max:1000'],
            'profile.timezone' => ['required', 'timezone:all'],
            'profile.locale' => ['required', 'string', 'size:2'],
            'profile.currency' => ['required', 'string', 'size:3'],
        ])['profile'];

        $profile = AcademyProfile::query()->first() ?? new AcademyProfile;
        $profile->fill($data)->save();
        $activity->execute(auth()->user(), 'academy_profile.updated', $profile);
        session()->flash('status', 'Academy profile saved.');
    }

    public function render()
    {
        abort_unless(auth()->user()?->hasPermissionTo('academics.configuration.manage'), 403);

        return view('livewire.admin.academy-configuration');
    }
}
