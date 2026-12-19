<?php

namespace App\Livewire\Auth;

use App\Domain\Communication\SmsPhoneNumber;
use App\Models\User;
use Closure;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Component;

class Register extends Component
{
    public string $firstName = '';

    public string $lastName = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public function register(): mixed
    {
        $this->email = mb_strtolower(trim($this->email));
        $this->phone = trim($this->phone);
        $validated = $this->validate([
            'firstName' => ['required', 'string', 'max:100'],
            'lastName' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => [
                'bail',
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    try {
                        SmsPhoneNumber::normalize($value);
                    } catch (InvalidArgumentException) {
                        $fail('Enter a valid phone number, such as a Nigerian mobile number or an international number with country code.');
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8'],
            'passwordConfirmation' => ['required', 'same:password'],
        ]);
        $throttleKey = 'applicant-registration:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many account registration attempts. Please try again later.',
            ]);
        }
        RateLimiter::hit($throttleKey, 60);
        $user = User::query()->create([
            'name' => trim($validated['firstName'].' '.$validated['lastName']),
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'status' => 'active',
            'activated_at' => now(),
        ]);
        $user->assignRole('Applicant');
        event(new Registered($user));

        Auth::login($user);
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        return redirect()->route('verification.notice');
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
