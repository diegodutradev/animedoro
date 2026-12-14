<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;
use Throwable;

class ForgotPassword extends Component
{
    public string $email = '';

    public ?string $status = null;

    public function sendResetLink(): void
    {
        $this->validate([
            'email' => 'required|email',
        ]);

        $this->status = null;

        $throttleKey = 'password-email:'.Str::transliterate(
            Str::lower($this->email).'|'.request()->ip()
        );

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            $this->addError(
                'email',
                "Muitas solicitações de redefinição. Tente novamente em {$seconds} segundos."
            );

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        try {
            Password::sendResetLink(['email' => $this->email]);
        } catch (Throwable $exception) {
            report($exception);

            $this->addError('email', 'Não foi possível enviar o e-mail agora. Tente novamente.');

            return;
        }

        // Resposta genérica para não revelar se o e-mail está cadastrado.
        $this->status = 'Se este e-mail estiver cadastrado, enviaremos um link para redefinir a senha.';
    }

    public function render()
    {
        return view('livewire.forgot-password');
    }
}
