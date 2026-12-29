<?php

namespace App\Models;

use App\Domain\Avatar;
use App\Notifications\ResetPassword;
use App\Notifications\VerifyEmail;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use CanResetPassword, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'show_in_ranking',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'show_in_ranking' => 'boolean',
            'avatar' => Avatar::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $raw = $user->getAttributes()['avatar'] ?? null;

            if ($raw instanceof Avatar) {
                return;
            }

            if (! is_string($raw) || Avatar::tryFrom($raw) === null) {
                $user->setAttribute('avatar', Avatar::random()->value);
            }
        });
    }

    public function avatarUrl(): string
    {
        return ($this->avatar ?? Avatar::default())->url();
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmail);
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPassword($token));
    }
}
