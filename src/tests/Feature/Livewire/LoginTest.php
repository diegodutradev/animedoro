<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_log_in_with_correct_credentials(): void
    {
        $user = User::factory()->create(['password' => Hash::make('senha-correta')]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'senha-correta')
            ->call('authenticate')
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_the_wrong_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('senha-correta')]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'senha-errada')
            ->call('authenticate')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_the_login_form_links_to_the_registration_section_on_the_landing(): void
    {
        Livewire::test(Login::class)
            ->assertSee(route('home').'#criar-conta', false)
            ->assertSee('Cadastre-se');
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create(['password' => Hash::make('senha-correta')]);

        $throttleKey = 'login:'.Str::transliterate(
            Str::lower($user->email).'|'.request()->ip()
        );

        RateLimiter::clear($throttleKey);

        foreach (range(1, 5) as $attempt) {
            Livewire::test(Login::class)
                ->set('email', $user->email)
                ->set('password', 'senha-errada')
                ->call('authenticate')
                ->assertHasErrors(['email']);
        }

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'senha-correta')
            ->call('authenticate')
            ->assertHasErrors(['email'])
            ->assertNoRedirect();

        $this->assertGuest();

        RateLimiter::clear($throttleKey);
    }
}
