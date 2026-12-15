<?php

namespace App\UseCases\Profile;

use App\Exceptions\DomainRuleViolation;
use App\Exceptions\InvalidCurrentPassword;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\UseCases\Concerns\DispatchesDomainActivity;
use App\UseCases\Concerns\ResolvesAuthenticatedUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UpdateProfilePasswordUseCase
{
    use DispatchesDomainActivity, ResolvesAuthenticatedUser;

    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function execute(string $currentPassword, string $newPassword): void
    {
        $user = $this->authenticatedUser();

        if (! Hash::check($currentPassword, $user->getAuthPassword())) {
            throw new InvalidCurrentPassword('A senha atual não confere.');
        }

        if (Hash::check($newPassword, $user->getAuthPassword())) {
            throw new DomainRuleViolation('A nova senha precisa ser diferente da atual.');
        }

        // Validação mínima no domínio; as regras completas (confirmação,
        // força e mensagens) ficam no componente Livewire.
        if (mb_strlen($newPassword) < 8) {
            throw new DomainRuleViolation('A senha deve ter pelo menos 8 caracteres.');
        }

        $user->password = Hash::make($newPassword);
        $this->users->save($user);

        // Regera o hash da senha e invalida as outras sessões no próximo
        // request de cada uma (via AuthenticateSession). A sessão atual é
        // regravada pelo middleware ao final desta requisição.
        Auth::logoutOtherDevices($newPassword);

        $this->recordActivity('profile.password_updated', $user, [
            'other_sessions_revoked' => true,
        ]);
    }
}
