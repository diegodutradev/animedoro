<?php

namespace Tests\Feature\Livewire;

use App\Domain\Avatar;
use App\Livewire\Profile;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\VerifyEmail;
use Illuminate\Auth\Events\OtherDeviceLogout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Drawer\Utils;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_the_profile_page(): void
    {
        $this->get('/perfil')->assertRedirect('/login');
    }

    public function test_unverified_users_can_access_the_profile_page(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/perfil')
            ->assertOk()
            ->assertSeeLivewire(Profile::class);
    }

    public function test_an_unverified_user_can_update_the_profile_through_the_livewire_endpoint(): void
    {
        $user = User::factory()->unverified()->create(['name' => 'Nome Antigo']);

        $html = $this->actingAs($user)
            ->get('/perfil')
            ->assertOk()
            ->getContent();

        $snapshot = Utils::extractAttributeDataFromHtml($html, 'wire:snapshot');

        $this->assertNotEmpty($snapshot);

        $response = $this->postJson('/livewire/update', [
            'components' => [[
                'snapshot' => json_encode($snapshot),
                'updates' => ['name' => 'Nome Novo'],
                'calls' => [
                    ['path' => '', 'method' => 'updateName', 'params' => []],
                ],
            ]],
        ]);

        $response->assertOk();
        $this->assertSame('Nome Novo', $user->fresh()->name);
    }

    public function test_the_profile_warns_when_the_email_is_not_verified(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->assertSee('ainda não foi confirmado');
    }

    public function test_a_user_can_update_their_name(): void
    {
        $user = User::factory()->create(['name' => 'Nome Antigo']);
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->assertSet('name', 'Nome Antigo')
            ->set('name', '  Nome Novo  ')
            ->call('updateName')
            ->assertHasNoErrors()
            ->assertSet('name', 'Nome Novo');

        $this->assertSame('Nome Novo', $user->fresh()->name);

        $entry = AuditLog::where('event', 'profile.name_updated')->sole();

        $this->assertSame($user->id, $entry->user_id);
    }

    public function test_the_name_cannot_be_blank(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->set('name', '   ')
            ->call('updateName')
            ->assertHasErrors('name');

        $this->assertSame($user->name, $user->fresh()->name);
        $this->assertSame(0, AuditLog::where('event', 'profile.name_updated')->count());
    }

    public function test_changing_the_email_requires_the_current_password(): void
    {
        $user = User::factory()->create(['email' => 'atual@example.com']);
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->set('email', 'novo@example.com')
            ->set('email_current_password', 'senha-errada')
            ->call('updateEmail')
            ->assertHasErrors('email_current_password');

        $this->assertSame('atual@example.com', $user->fresh()->email);
        $this->assertSame(0, AuditLog::where('event', 'profile.email_updated')->count());
    }

    public function test_changing_the_email_resets_verification_and_resends_the_link(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'atual@example.com']);
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->set('email', 'novo@example.com')
            ->set('email_current_password', 'password')
            ->call('updateEmail')
            ->assertHasNoErrors()
            ->assertSet('email', 'novo@example.com')
            ->assertSet('email_current_password', '')
            ->assertSee('ainda não foi confirmado');

        $user->refresh();

        $this->assertSame('novo@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);

        $entry = AuditLog::where('event', 'profile.email_updated')->sole();

        $this->assertSame($user->id, $entry->user_id);
        $this->assertStringNotContainsString(
            'novo@example.com',
            json_encode($entry->properties)
        );
    }

    public function test_after_changing_the_email_the_app_requires_verification_again(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->set('email', 'novo@example.com')
            ->set('email_current_password', 'password')
            ->call('updateEmail');

        $this->get('/')->assertRedirect('/email/verify');
    }

    public function test_a_user_cannot_take_an_email_already_used_by_someone_else(): void
    {
        $other = User::factory()->create(['email' => 'ocupado@example.com']);
        $user = User::factory()->create(['email' => 'atual@example.com']);
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->set('email', 'ocupado@example.com')
            ->set('email_current_password', 'password')
            ->call('updateEmail')
            ->assertHasErrors('email');

        $this->assertSame('atual@example.com', $user->fresh()->email);
        $this->assertSame('ocupado@example.com', $other->fresh()->email);
    }

    public function test_the_new_email_must_differ_from_the_current_one(): void
    {
        $user = User::factory()->create(['email' => 'atual@example.com']);
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->set('email_current_password', 'password')
            ->call('updateEmail')
            ->assertHasErrors('email');
    }

    public function test_changing_the_password_requires_the_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('senha-antiga-123')]);
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->set('current_password', 'senha-errada')
            ->set('password', 'senha-nova-456')
            ->set('password_confirmation', 'senha-nova-456')
            ->call('updatePassword')
            ->assertHasErrors('current_password');

        $this->assertTrue(Hash::check('senha-antiga-123', $user->fresh()->password));
    }

    public function test_a_user_can_change_their_password_and_other_sessions_are_revoked(): void
    {
        Event::fake([OtherDeviceLogout::class]);

        $user = User::factory()->create(['password' => Hash::make('senha-antiga-123')]);
        $oldHash = $user->getAuthPassword();
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->set('current_password', 'senha-antiga-123')
            ->set('password', 'senha-nova-456')
            ->set('password_confirmation', 'senha-nova-456')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSet('current_password', '')
            ->assertSet('password', '')
            ->assertSet('password_confirmation', '');

        $user->refresh();

        $this->assertTrue(Hash::check('senha-nova-456', $user->password));
        Event::assertDispatched(OtherDeviceLogout::class);

        $entry = AuditLog::where('event', 'profile.password_updated')->sole();

        $this->assertSame($user->id, $entry->user_id);
        $this->assertStringNotContainsString($user->password, json_encode($entry->properties));

        // A sessão atual continua autenticada...
        $this->get('/perfil')->assertOk();

        // ...mas uma sessão que ainda carrega o hash antigo é desconectada.
        $this->flushSession()->withSession(['password_hash_web' => $oldHash]);
        $this->get('/perfil')->assertRedirect('/login');
    }

    public function test_the_new_password_must_differ_from_the_current_one(): void
    {
        $user = User::factory()->create(['password' => Hash::make('senha-atual-123')]);
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->set('current_password', 'senha-atual-123')
            ->set('password', 'senha-atual-123')
            ->set('password_confirmation', 'senha-atual-123')
            ->call('updatePassword')
            ->assertHasErrors('password');
    }

    public function test_the_new_password_must_follow_the_password_rules(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->set('current_password', 'password')
            ->set('password', 'curta')
            ->set('password_confirmation', 'curta')
            ->call('updatePassword')
            ->assertHasErrors('password');
    }

    public function test_the_profile_lists_the_available_avatars_and_marks_the_current_one(): void
    {
        $user = User::factory()->create(['avatar' => '4']);
        $this->actingAs($user);

        $this->get('/perfil')
            ->assertOk()
            ->assertSee('Avatar')
            ->assertSee('avatares/4.jpg', false)
            ->assertSee('avatares/21.jpg', false)
            // 21 avatares fecham linhas completas em 3 colunas (mobile) e 7 colunas (desktop).
            ->assertSee('grid-cols-3 sm:grid-cols-7', false)
            ->assertDontSee('col-start-2', false)
            ->assertDontSee('col-start-3', false);

        Livewire::test(Profile::class)
            ->assertSet('avatar', '4');
    }

    public function test_a_user_can_change_their_avatar_and_the_change_is_audited(): void
    {
        $user = User::factory()->create(['avatar' => '2']);
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->assertSet('avatar', '2')
            ->set('avatar', '17')
            ->call('updateAvatar')
            ->assertHasNoErrors()
            ->assertSet('avatar', '17')
            ->assertDispatched('avatar-updated', url: Avatar::from('17')->url())
            ->assertDispatched('toast');

        $this->assertSame(Avatar::from('17'), $user->fresh()->avatar);

        $entry = AuditLog::where('event', 'profile.avatar_updated')->sole();

        $this->assertSame($user->id, $entry->user_id);
        $this->assertSame('17', $entry->properties['avatar']);
    }

    public function test_an_invalid_avatar_is_rejected_by_the_server(): void
    {
        $user = User::factory()->create(['avatar' => '3']);
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->set('avatar', '22')
            ->call('updateAvatar')
            ->assertHasErrors('avatar');

        Livewire::test(Profile::class)
            ->set('avatar', '../../etc/passwd')
            ->call('updateAvatar')
            ->assertHasErrors('avatar');

        $this->assertSame(Avatar::from('3'), $user->fresh()->avatar);
    }

    public function test_a_user_can_opt_out_of_the_monthly_ranking(): void
    {
        $user = User::factory()->create(['show_in_ranking' => true]);
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->assertSet('show_in_ranking', true)
            ->set('show_in_ranking', false)
            ->call('updateRankingPreference')
            ->assertHasNoErrors()
            ->assertSet('show_in_ranking', false);

        $this->assertFalse($user->fresh()->show_in_ranking);

        $entry = AuditLog::where('event', 'profile.ranking_preference_updated')->sole();

        $this->assertSame($user->id, $entry->user_id);
        $this->assertFalse($entry->properties['show_in_ranking']);
    }
}
