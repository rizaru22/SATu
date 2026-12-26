<?php

namespace App\Livewire\Staff;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Fortify\Features;
use Livewire\Component;

class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function submit(): void
    {
        $this->email = Str::lower(trim($this->email));

        $this->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $throttleKey = Str::transliterate($this->email.'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('email', "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.");

            return;
        }

        $user = User::query()->where('email', $this->email)->first();

        if ($user === null || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            $this->addError('email', 'Email atau password tidak sesuai.');

            return;
        }

        if (! $user->isActive()) {
            $this->addError('email', 'Akun staf Anda sedang dinonaktifkan.');

            return;
        }

        RateLimiter::clear($throttleKey);

        if (
            Features::enabled(Features::twoFactorAuthentication())
            && $user->hasEnabledTwoFactorAuthentication()
        ) {
            session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => $this->remember,
            ]);

            $this->redirectRoute('two-factor.login');

            return;
        }

        Auth::login($user, $this->remember);
        session()->regenerate();

        $this->redirectIntended(route('dashboard'));
    }

    public function render(): View
    {
        return view('livewire.staff.login')
            ->layout('layouts.exam', ['title' => 'Login Staf']);
    }
}
