<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Timer;
use App\Models\Anime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TimerTest extends TestCase
{
    use RefreshDatabase;

    public function test_starting_a_focus_session_requires_an_available_anime(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(Timer::class)
            ->call('start')
            ->assertRedirect('/animes');

        $this->assertDatabaseCount('focus_sessions', 0);
    }

    public function test_starting_a_focus_session_creates_one_when_an_anime_is_available(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        Anime::factory()->create(['user_id' => $user->id, 'status' => Anime::STATUS_WATCHING]);

        Livewire::test(Timer::class)
            ->call('start')
            ->assertSet('status', 'in_progress');

        $this->assertDatabaseCount('focus_sessions', 1);
    }

    public function test_cancelling_persists_the_partial_time(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        Anime::factory()->create(['user_id' => $user->id, 'status' => Anime::STATUS_WATCHING]);

        $component = Livewire::test(Timer::class)->call('start');
        $sessionId = $component->get('sessionId');

        $component->call('cancel')->assertSet('status', 'idle');

        $this->assertDatabaseHas('focus_sessions', [
            'id' => $sessionId,
            'status' => 'cancelled',
        ]);
    }
}