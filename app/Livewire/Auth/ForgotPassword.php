<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ForgotPassword extends Component
{
    public string $email = '';

    public string $status = '';

    public function sendResetLink(): void
    {
        $this->validate(['email' => ['required', 'email']]);

        $ipAddress = request()->ip() ?? 'unknown';
        $emailKey = 'password-reset:'.hash('sha256', Str::lower($this->email).'|'.$ipAddress);
        $ipKey = 'password-reset-ip:'.hash('sha256', $ipAddress);

        if (RateLimiter::tooManyAttempts($emailKey, 5) || RateLimiter::tooManyAttempts($ipKey, 10)) {
            throw ValidationException::withMessages([
                'email' => 'Too many reset requests. Please try again later.',
            ]);
        }

        RateLimiter::hit($emailKey, 60);
        RateLimiter::hit($ipKey, 60);

        Password::sendResetLink(['email' => $this->email]);
        $this->status = 'If an account exists for that email, a password reset link has been sent.';
    }

    public function render()
    {
        return view('livewire.auth.forgot-password');
    }
}
