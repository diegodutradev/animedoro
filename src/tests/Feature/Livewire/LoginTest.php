<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
}