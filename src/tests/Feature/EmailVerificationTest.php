<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Drawer\Utils;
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
