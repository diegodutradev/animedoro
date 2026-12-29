<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\HtmlString;

#[Queue('emails')]
#[Tries(3)]
#[Backoff(10, 30)]
class ResetPassword extends BaseResetPassword implements ShouldQueue
{
    /**
     * Build the branded reset email while preserving Laravel's token URL and
     * the static callback hooks from the base class.
     */
    public function toMail($notifiable)
    {
        if (static::$toMailCallback) {
            return call_user_func(static::$toMailCallback, $notifiable, $this->token);
        }

        $resetUrl = $this->resetUrl($notifiable);

        $data = [
            'name' => $notifiable->name,
            'nameText' => new HtmlString($notifiable->name),
            'resetUrl' => $resetUrl,
            'resetUrlText' => new HtmlString($resetUrl),
            'expiresInMinutes' => (int) Config::get(
                'auth.passwords.'.Config::get('auth.defaults.passwords').'.expire',
                60
            ),
        ];

        return (new MailMessage)
            ->subject('Redefina sua senha no Animedoro')
            ->view([
                'html' => 'emails.reset-password',
                'text' => 'emails.reset-password-text',
            ], $data);
    }
}
