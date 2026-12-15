<?php

namespace App\UseCases\Profile;

use App\Exceptions\DomainRuleViolation;
use App\Exceptions\EmailAlreadyInUse;
use App\Exceptions\InvalidCurrentPassword;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\UseCases\Concerns\DispatchesDomainActivity;
use App\UseCases\Concerns\ResolvesAuthenticatedUser;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;

class UpdateProfileEmailUseCase
{
    use DispatchesDomainActivity, ResolvesAuthenticatedUser;

    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function execute(string $email, string $currentPassword): void
    {
        $user = $this->authenticatedUser();

        // Confere a senha antes de qualquer consulta de e-mail: evita que uma
        // sessão sequestrada descubra quais endereços estão cadastrados.
        if (! Hash::check($currentPassword, $user->getAuthPassword())) {
            throw new InvalidCurrentPassword('A senha atual não confere.');
        }

        $email = trim($email);

        if ($email === $user->email) {
            throw new DomainRuleViolation('Informe um e-mail diferente do atual.');
        }

        if ($this->users->emailExistsForAnotherUser($email, $user->id)) {
            throw new EmailAlreadyInUse('Este e-mail já está em uso por outra conta.');
        }

        $originalEmail = $user->email;
        $originalVerifiedAt = $user->email_verified_at;

        $user->email = $email;
        $user->email_verified_at = null;

        try {
            $this->users->save($user);
        } catch (UniqueConstraintViolationException) {
            // A constraint única do banco cobre a corrida entre dois pedidos
            // simultâneos; devolvemos o mesmo erro de validação ao usuário.
            $user->email = $originalEmail;
            $user->email_verified_at = $originalVerifiedAt;

            throw new EmailAlreadyInUse('Este e-mail já está em uso por outra conta.');
        }

        // O endereço só volta a ser confiável depois de clicar no novo link.
        $user->sendEmailVerificationNotification();

        $this->recordActivity('profile.email_updated', $user, [
            'requires_reverification' => true,
        ]);
    }
}
