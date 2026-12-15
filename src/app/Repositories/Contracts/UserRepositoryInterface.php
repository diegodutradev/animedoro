<?php

namespace App\Repositories\Contracts;

use App\Models\User;

interface UserRepositoryInterface
{
    public function emailExistsForAnotherUser(string $email, int $userId): bool;

    public function save(User $user): bool;
}
