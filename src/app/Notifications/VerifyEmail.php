<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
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
class VerifyEmail extends BaseVerifyEmail implements ShouldQueue
{
    /**
     * Build the branded verification email while preserving Laravel's signed
     * verification URL and the static callback hooks from the base class.
     */
    public function toMail($notifiable)
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        if (static::$toMailCallback) {
            return call_user_func(static::$toMailCallback, $notifiable, $verificationUrl);
        }

        $data = [
            'name' => $notifiable->name,
            'nameText' => new HtmlString($notifiable->name),
            'verificationUrl' => $verificationUrl,
            'verificationUrlText' => new HtmlString($verificationUrl),
            'expiresInMinutes' => (int) Config::get('auth.verification.expire', 60),
        ];

        return (new MailMessage)
            ->subject('Confirme seu e-mail no Animedoro')
            ->view([
                'html' => 'emails.verify-email',
                'text' => 'emails.verify-email-text',
            ], $data);
    }
}
