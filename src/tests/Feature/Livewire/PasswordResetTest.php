<?php

namespace Tests\Feature\Livewire;

use App\Livewire\ForgotPassword;
use App\Livewire\ResetPassword;
use App\Models\User;
use App\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_password_reset_pages_render_for_guests(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSeeLivewire(ForgotPassword::class);

        $this->get('/reset-password/um-token-qualquer')
            ->assertOk()
            ->assertSeeLivewire(ResetPassword::class);
    }

    public function test_it_sends_the_reset_link_to_a_known_email(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        Livewire::test(ForgotPassword::class)
            ->set('email', $user->email)
            ->call('sendResetLink')
            ->assertHasNoErrors()
            ->assertSet('status', 'Se este e-mail estiver cadastrado, enviaremos um link para redefinir a senha.');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_the_reset_password_notification_is_queued_on_the_emails_queue(): void
    {
        Queue::fake();

        $user = User::factory()->create();

        Livewire::test(ForgotPassword::class)
            ->set('email', $user->email)
            ->call('sendResetLink')
            ->assertHasNoErrors()
            ->assertSet('status', 'Se este e-mail estiver cadastrado, enviaremos um link para redefinir a senha.');

        Queue::assertPushedOn('emails', SendQueuedNotifications::class, function (SendQueuedNotifications $job) use ($user): bool {
            return $job->notification instanceof ResetPasswordNotification
                && $job->notifiables->contains(fn ($notifiable): bool => $notifiable->is($user));
        });
    }

    public function test_the_reset_password_email_uses_the_branded_layout_and_link(): void
    {
        $user = User::factory()->create([
            'name' => 'Marina <script>alert(1)</script> Sato',
            'email' => 'marina@example.com',
        ]);

        $mail = (new ResetPasswordNotification('token-de-teste'))->toMail($user);

        $this->assertSame('Redefina sua senha no Animedoro', $mail->subject);
        $this->assertIsArray($mail->view);
        $this->assertSame('emails.reset-password', $mail->view['html']);
        $this->assertSame('emails.reset-password-text', $mail->view['text']);

        $html = $mail->render();

        $this->assertStringContainsString(
            'Redefina sua senha, Marina &lt;script&gt;alert(1)&lt;/script&gt; Sato.',
            $html
        );
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('Criar nova senha', $html);
        $this->assertStringContainsString('O link é válido por 60 minutos e só pode ser usado uma vez.', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('/reset-password/token-de-teste', $html);
        $this->assertStringContainsString('email=marina%40example.com', $html);

        $text = view($mail->view['text'], $mail->viewData)->render();

        $this->assertStringContainsString(
            'Olá, Marina <script>alert(1)</script> Sato!',
            $text
        );
        $this->assertStringContainsString('/reset-password/token-de-teste', $text);
        $this->assertStringContainsString('email=marina%40example.com', $text);
        $this->assertStringNotContainsString('&amp;', $text);
        $this->assertStringNotContainsString('&lt;', $text);
    }

    public function test_it_does_not_reveal_whether_an_email_is_registered(): void
    {
        Notification::fake();

        Livewire::test(ForgotPassword::class)
            ->set('email', 'nao-existe@example.com')
            ->call('sendResetLink')
            ->assertHasNoErrors()
            ->assertSet('status', 'Se este e-mail estiver cadastrado, enviaremos um link para redefinir a senha.');

        Notification::assertNothingSent();
    }

    public function test_password_reset_requests_are_rate_limited(): void
    {
        Notification::fake();

        $email = 'limitado@example.com';
        $throttleKey = 'password-email:'.Str::transliterate(
            Str::lower($email).'|127.0.0.1'
        );

        for ($attempt = 0; $attempt < 5; $attempt++) {
            RateLimiter::hit($throttleKey, 60);
        }

        Livewire::test(ForgotPassword::class)
            ->set('email', $email)
            ->call('sendResetLink')
            ->assertHasErrors('email')
            ->assertSet('status', null);

        Notification::assertNothingSent();
    }

    public function test_a_valid_token_resets_the_password(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)
            ->set('password', 'nova-senha-segura')
            ->set('password_confirmation', 'nova-senha-segura')
            ->call('resetPassword')
            ->assertHasNoErrors()
            ->assertRedirect('/login');

        $this->assertTrue(Hash::check('nova-senha-segura', $user->fresh()->password));
        $this->assertGuest();
    }

    public function test_an_invalid_token_is_rejected_without_changing_the_password(): void
    {
        $user = User::factory()->create();

        Livewire::test(ResetPassword::class, ['token' => 'token-invalido'])
            ->set('email', $user->email)
            ->set('password', 'nova-senha-segura')
            ->set('password_confirmation', 'nova-senha-segura')
            ->call('resetPassword')
            ->assertHasErrors('email')
            ->assertNoRedirect();

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_the_token_cannot_be_forged_from_the_client(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(ResetPassword::class, ['token' => 'token-do-email'])
            ->set('token', 'token-forjado');
    }

    public function test_a_reset_token_cannot_be_used_twice(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)
            ->set('password', 'nova-senha-segura')
            ->set('password_confirmation', 'nova-senha-segura')
            ->call('resetPassword')
            ->assertRedirect('/login');

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)
            ->set('password', 'outra-senha-segura')
            ->set('password_confirmation', 'outra-senha-segura')
            ->call('resetPassword')
            ->assertHasErrors('email');

        $this->assertTrue(Hash::check('nova-senha-segura', $user->fresh()->password));
    }
}
