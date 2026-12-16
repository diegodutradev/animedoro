<?php

namespace App\Livewire;

use App\Exceptions\DomainRuleViolation;
use App\Exceptions\InvalidCurrentPassword;
use App\UseCases\Profile\UpdateProfileEmailUseCase;
use App\UseCases\Profile\UpdateProfileNameUseCase;
use App\UseCases\Profile\UpdateProfilePasswordUseCase;
use App\UseCases\Profile\UpdateRankingPreferenceUseCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Livewire\Component;

class Profile extends Component
{
    public string $name = '';

    public string $email = '';

    public string $email_current_password = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $show_in_ranking = true;

    public function mount(): void
    {
        $user = Auth::user();

        $this->name = $user->name;
        $this->email = $user->email;
        $this->show_in_ranking = (bool) $user->show_in_ranking;
    }

    public function updateName(UpdateProfileNameUseCase $useCase): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
        ]);

        try {
            $useCase->execute($this->name);
        } catch (DomainRuleViolation $exception) {
            $this->addError('name', $exception->getMessage());

            return;
        }

        $this->name = Auth::user()->name;
        $this->dispatch('toast', message: 'Nome atualizado.');
    }

    public function updateEmail(UpdateProfileEmailUseCase $useCase): void
    {
        $this->validate([
            'email' => 'required|email|max:255',
            'email_current_password' => 'required|string',
        ]);

        try {
            $useCase->execute($this->email, $this->email_current_password);
        } catch (InvalidCurrentPassword $exception) {
            $this->addError('email_current_password', $exception->getMessage());

            return;
        } catch (DomainRuleViolation $exception) {
            $this->addError('email', $exception->getMessage());

            return;
        }

        $this->email = Auth::user()->email;
        $this->reset('email_current_password');
        $this->dispatch(
            'toast',
            message: 'E-mail atualizado. Confirme o novo endereço para liberar o app novamente.',
            type: 'warning',
        );
    }

    public function updatePassword(UpdateProfilePasswordUseCase $useCase): void
    {
        $this->validate([
            'current_password' => 'required|string',
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        try {
            $useCase->execute($this->current_password, $this->password);
        } catch (InvalidCurrentPassword $exception) {
            $this->addError('current_password', $exception->getMessage());

            return;
        } catch (DomainRuleViolation $exception) {
            $this->addError('password', $exception->getMessage());

            return;
        }

        $this->reset('current_password', 'password', 'password_confirmation');
        $this->dispatch(
            'toast',
            message: 'Senha atualizada. As outras sessões foram encerradas.',
        );
    }

    public function updateRankingPreference(UpdateRankingPreferenceUseCase $useCase): void
    {
        $this->validate([
            'show_in_ranking' => 'boolean',
        ]);

        try {
            $useCase->execute((bool) $this->show_in_ranking);
        } catch (DomainRuleViolation $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'warning');

            return;
        }

        $this->dispatch(
            'toast',
            message: $this->show_in_ranking
                ? 'Você aparece nos rankings mensal e geral.'
                : 'Você não aparece mais nos rankings.',
        );
    }

    public function render()
    {
        return view('livewire.profile', [
            'emailVerified' => Auth::user()->hasVerifiedEmail(),
        ]);
    }
}
