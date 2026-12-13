<?php

namespace Tests\Feature\Livewire;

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
