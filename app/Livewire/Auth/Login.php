<?php

namespace App\Livewire\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(): mixed
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($this->email).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            event(new Lockout(request()));
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey), 'minutes' => 1]),
            ]);
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $user = Auth::user();
        if ($user->status !== 'active') {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'This account is not active.']);
        }

        RateLimiter::clear($throttleKey);
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if ($user->hasRole('Student')) {
            return redirect()->intended(route('student.dashboard'));
        }
        if ($user->hasRole('Instructor')) {
            return redirect()->intended(route('instructor.dashboard'));
        }
        if ($user->hasAnyRole(['Applicant', 'Student'])) {
            return redirect()->intended(route('admissions.applications'));
        }
        if ($user->hasAnyRole([
            'Super Admin',
            'Academy Admin',
            'Admissions Officer',
            'Registrar',
            'Finance Officer',
        ])) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended(route('admissions.applications'));
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
