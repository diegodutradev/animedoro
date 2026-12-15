<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function emailExistsForAnotherUser(string $email, int $userId): bool
    {
        return User::where('email', $email)
            ->where('id', '!=', $userId)
            ->exists();
    }

    public function save(User $user): bool
    {
        return $user->save();
    }
}
