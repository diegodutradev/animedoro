<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ResetPassword extends Component
{
    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request()->query('email', '');
    }

    public function resetPassword(): void
    {
        $this->validate([
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $throttleKey = 'password-reset:'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            $this->addError(
                'email',
                "Muitas tentativas de redefinição. Tente novamente em {$seconds} segundos."
            );

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $status = Password::reset(
            [
                'email' => $this->email,
                'password' => $this->password,
                'password_confirmation' => $this->password_confirmation,
                'token' => $this->token,
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            $this->addError('email', match ($status) {
                Password::INVALID_TOKEN => 'Este link de redefinição é inválido ou expirou.',
                Password::INVALID_USER => 'Não encontramos uma conta com este e-mail.',
                default => 'Não foi possível redefinir a senha. Tente novamente.',
            });

            return;
        }

        RateLimiter::clear($throttleKey);

        session()->flash('notice', 'Senha redefinida! Entre com a nova senha.');

        $this->redirect('/login', navigate: false);
    }

    public function render()
    {
        return view('livewire.reset-password');
    }
}
