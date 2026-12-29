<?php

namespace Tests\Feature;

use App\Livewire\Register;
use App\Models\Anime;
use App\Models\User;
use App\Notifications\VerifyEmail as BrandedVerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Livewire\Drawer\Utils;
use Livewire\Livewire;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_users_are_redirected_to_the_verification_notice(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $response = $this->actingAs($user)->get('/');

        $response->assertRedirect('/email/verify');
    }

    public function test_a_valid_signed_link_verifies_the_email(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)->get($url)->assertRedirect('/');

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_registration_sends_the_branded_verification_email(): void
    {
        Notification::fake();
        RateLimiter::clear('register:'.request()->ip());

        Livewire::test(Register::class)
            ->set('name', 'Marina Sato')
            ->set('email', 'marina.nova@example.com')
            ->set('password', 'senha-segura-123')
            ->set('password_confirmation', 'senha-segura-123')
            ->call('register')
            ->assertRedirect('/email/verify');

        $user = User::where('email', 'marina.nova@example.com')->sole();

        Notification::assertSentTo($user, BrandedVerifyEmail::class);
    }

    public function test_registration_queues_the_verification_email_on_the_emails_queue(): void
    {
        Queue::fake();
        RateLimiter::clear('register:'.request()->ip());

        Livewire::test(Register::class)
            ->set('name', 'Marina Sato')
            ->set('email', 'marina.fila@example.com')
            ->set('password', 'senha-segura-123')
            ->set('password_confirmation', 'senha-segura-123')
            ->call('register')
            ->assertRedirect('/email/verify');

        $user = User::where('email', 'marina.fila@example.com')->sole();

        Queue::assertPushedOn('emails', SendQueuedNotifications::class, function (SendQueuedNotifications $job) use ($user): bool {
            return $job->notification instanceof BrandedVerifyEmail
                && $job->notification instanceof ShouldQueue
                && $job->notifiables->contains(fn ($notifiable): bool => $notifiable->is($user));
        });
    }

    public function test_the_queued_verification_notification_is_stored_in_the_database_queue(): void
    {
        config(['queue.default' => 'database']);

        $user = User::factory()->create(['email_verified_at' => null]);

        $user->sendEmailVerificationNotification();

        $job = DB::table('jobs')->sole();
        $payload = json_decode($job->payload, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('emails', $job->queue);
        $this->assertSame(BrandedVerifyEmail::class, $payload['displayName']);
        $this->assertSame(SendQueuedNotifications::class, $payload['data']['commandName']);
        $this->assertStringContainsString(BrandedVerifyEmail::class, $payload['data']['command']);
        $this->assertSame(3, $payload['maxTries']);
    }

    public function test_the_verification_email_uses_the_branded_layout_and_signed_link(): void
    {
        $user = User::factory()->create([
            'name' => 'Marina <script>alert(1)</script> Sato',
            'email' => 'marina@example.com',
            'email_verified_at' => null,
        ]);

        $mail = (new BrandedVerifyEmail)->toMail($user);

        $this->assertSame('Confirme seu e-mail no Animedoro', $mail->subject);
        $this->assertIsArray($mail->view);
        $this->assertSame('emails.verify-email', $mail->view['html']);
        $this->assertSame('emails.verify-email-text', $mail->view['text']);

        $html = $mail->render();

        $this->assertStringContainsString(
            'Falta só confirmar seu e-mail, Marina &lt;script&gt;alert(1)&lt;/script&gt; Sato.',
            $html
        );
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('Conta criada', $html);
        $this->assertStringContainsString('Confirmar meu e-mail', $html);
        $this->assertStringContainsString('O que você desbloqueia', $html);
        $this->assertStringContainsString('O link é válido por 60 minutos.', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('/email/verify/'.$user->id.'/', $html);

        $text = view($mail->view['text'], $mail->viewData)->render();

        $this->assertStringContainsString(
            'Olá, Marina <script>alert(1)</script> Sato!',
            $text
        );
        $this->assertStringContainsString('/email/verify/'.$user->id.'/', $text);
        $this->assertStringContainsString('signature=', $text);
        $this->assertStringNotContainsString('&amp;', $text);
        $this->assertStringNotContainsString('&lt;', $text);

        preg_match('/href="([^"]*\/email\/verify\/[^"]+)"/', $html, $matches);

        $this->assertNotEmpty($matches);
        $verificationUrl = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->actingAs($user)->get($verificationUrl)->assertRedirect('/');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_verified_middleware_is_reapplied_to_livewire_update_requests(): void
    {
        $verified = User::factory()->create();
        $unverified = User::factory()->create(['email_verified_at' => null]);

        Anime::factory()->create([
            'user_id' => $unverified->id,
            'status' => Anime::STATUS_WATCHING,
        ]);

        $html = $this->actingAs($verified)->get('/')->assertOk()->getContent();

        $snapshot = Utils::extractAttributeDataFromHtml($html, 'wire:snapshot');

        $this->assertNotEmpty($snapshot);

        $this->actingAs($unverified);

        // A sessão anterior era do usuário verificado; sem limpá-la, o
        // AuthenticateSession derrubaria a requisição antes do `verified`.
        $this->flushSession();

        $response = $this->postJson('/livewire/update', [
            'components' => [[
                'snapshot' => json_encode($snapshot),
                'updates' => [],
                'calls' => [
                    ['path' => '', 'method' => 'start', 'params' => []],
                ],
            ]],
        ]);

        $response->assertForbidden();

        $this->assertDatabaseCount('focus_sessions', 0);
    }
}
