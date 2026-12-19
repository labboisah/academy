<?php

namespace App\Livewire\Shared;

use App\Domain\Communication\SmsPhoneNumber;
use App\Domain\Identity\Actions\UpdateUserProfile;
use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithFileUploads;

class ProfileSettings extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $email = '';

    public ?string $phone = null;

    public string $currentPassword = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public $avatar = null;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone;
    }

    public function save(UpdateUserProfile $updateUserProfile): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $this->name = trim($this->name);
        $this->email = mb_strtolower(trim($this->email));
        $this->phone = filled(trim((string) $this->phone))
            ? trim((string) $this->phone)
            : null;

        $emailChanged = $this->email !== $user->email;
        $passwordChanged = $this->password !== '';
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone' => [
                'nullable',
                'string',
                'max:30',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }

                    try {
                        SmsPhoneNumber::normalize($value);
                    } catch (InvalidArgumentException) {
                        $fail('Enter a valid phone number, such as a Nigerian mobile number or an international number with country code.');
                    }
                },
            ],
            'currentPassword' => ($emailChanged || $passwordChanged)
                ? ['required', 'current_password']
                : ['nullable', 'string'],
            'password' => $passwordChanged
                ? ['required', 'string', 'min:8']
                : ['nullable', 'string'],
            'passwordConfirmation' => $passwordChanged
                ? ['required', 'same:password']
                : ['nullable', 'same:password'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'currentPassword.required' => 'Enter your current password to change your email or password.',
            'currentPassword.current_password' => 'Your current password is incorrect.',
            'passwordConfirmation.required' => 'Confirm your new password.',
            'passwordConfirmation.same' => 'The new password confirmation does not match.',
        ]);

        $updateUserProfile->execute($user, [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'] ?? null,
        ], $this->avatar);

        $this->reset('currentPassword', 'password', 'passwordConfirmation', 'avatar');
        session()->flash(
            'status',
            $emailChanged
                ? 'Your profile was updated. Check your new email address to verify it.'
                : 'Your profile has been updated.',
        );

        return redirect()->route('profile.edit');
    }

    public function render(): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return view('livewire.shared.profile-settings', [
            'user' => $user->loadMissing('userProfile'),
        ]);
    }
}
