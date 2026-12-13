<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function authenticate(): void
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $throttleKey = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            $this->addError(
                'email',
                "Muitas tentativas de login. Tente novamente em {$seconds} segundos."
            );

            return;
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($throttleKey, 60);

            $this->addError('email', 'E-mail ou senha incorretos.');

            return;
        }

        RateLimiter::clear($throttleKey);

        session()->regenerate();

        $this->redirect('/', navigate: false);
    }

    private function throttleKey(): string
    {
        return 'login:'.Str::transliterate(
            Str::lower($this->email).'|'.request()->ip()
        );
    }

    public function render()
    {
        return view('livewire.login');
    }
}
