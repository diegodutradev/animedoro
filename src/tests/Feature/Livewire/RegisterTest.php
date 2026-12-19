<?php

namespace Tests\Feature\Livewire;

use App\Domain\Avatar;
use App\Livewire\Register;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_register_and_a_verification_event_is_dispatched(): void
    {
        Event::fake([Registered::class]);

        Livewire::test(Register::class)
            ->set('name', 'Fulano de Tal')
            ->set('email', 'fulano@example.com')
            ->set('password', 'senha-segura-123')
            ->set('password_confirmation', 'senha-segura-123')
            ->call('register')
            ->assertRedirect('/email/verify');

        $this->assertDatabaseHas('users', ['email' => 'fulano@example.com']);
        Event::assertDispatched(Registered::class);

        $user = User::where('email', 'fulano@example.com')->sole();
        $this->assertInstanceOf(Avatar::class, $user->avatar);
    }

    public function test_new_users_receive_a_random_avatar_from_the_catalog(): void
    {
        $assigned = [];

        for ($i = 0; $i < 40; $i++) {
            $user = User::factory()->create();
            $this->assertContains($user->fresh()->avatar, Avatar::cases());
            $assigned[$user->fresh()->avatar->value] = true;
        }

        // Com 40 sorteios entre 21 opções, é praticamente impossível sair sempre o mesmo.
        $this->assertGreaterThan(1, count($assigned));
    }

    public function test_a_created_user_without_an_explicit_avatar_gets_a_random_one(): void
    {
        $user = User::create([
            'name' => 'Sem Avatar',
            'email' => 'sem-avatar@example.com',
            'password' => 'senha-segura-123',
        ]);

        $this->assertInstanceOf(Avatar::class, $user->fresh()->avatar);
    }

    public function test_an_explicit_valid_avatar_is_preserved_on_creation(): void
    {
        $user = User::factory()->create(['avatar' => '12']);

        $this->assertSame(Avatar::from('12'), $user->fresh()->avatar);
    }

    public function test_the_register_form_links_existing_users_to_login(): void
    {
        Livewire::test(Register::class)
            ->assertSee(route('login'), false)
            ->assertSee('Já tem conta?');
    }

    public function test_registration_requires_a_unique_email(): void
    {
        User::factory()->create(['email' => 'existente@example.com']);

        Livewire::test(Register::class)
            ->set('name', 'Fulano')
            ->set('email', 'existente@example.com')
            ->set('password', 'senha-segura-123')
            ->set('password_confirmation', 'senha-segura-123')
            ->call('register')
            ->assertHasErrors(['email']);
    }

    public function test_registration_is_rate_limited_per_ip(): void
    {
        $throttleKey = 'register:'.request()->ip();

        RateLimiter::clear($throttleKey);

        User::factory()->create(['email' => 'existente@example.com']);

        foreach (range(1, 5) as $attempt) {
            Livewire::test(Register::class)
                ->set('name', 'Fulano')
                ->set('email', 'existente@example.com')
                ->set('password', 'senha-segura-123')
                ->set('password_confirmation', 'senha-segura-123')
                ->call('register')
                ->assertHasErrors(['email']);
        }

        Livewire::test(Register::class)
            ->set('name', 'Fulano')
            ->set('email', 'bloqueado@example.com')
            ->set('password', 'senha-segura-123')
            ->set('password_confirmation', 'senha-segura-123')
            ->call('register')
            ->assertHasErrors(['email'])
            ->assertNoRedirect();

        $this->assertDatabaseMissing('users', ['email' => 'bloqueado@example.com']);

        RateLimiter::clear($throttleKey);
    }
}
