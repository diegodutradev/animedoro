<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\Anime;
use App\Models\FocusSession;
use App\Models\User;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FocusSessionMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_total_focus_minutes_excludes_paused_time(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(70),
            'ended_at' => now(),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
            'total_paused_seconds' => 600, // 10 min pausados dentro dos 70 min corridos
        ]);

        $total = app(FocusSessionRepositoryInterface::class)->totalFocusMinutes();

        $this->assertSame(60, $total);
    }

    public function test_total_focus_minutes_includes_cancelled_sessions(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(15),
            'ended_at' => now(),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_CANCELLED,
            'total_paused_seconds' => 0,
        ]);

        $total = app(FocusSessionRepositoryInterface::class)->totalFocusMinutes();

        $this->assertSame(15, $total);
    }

    public function test_total_focus_minutes_ignores_sessions_still_in_progress(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => now()->subMinutes(20),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);

        $total = app(FocusSessionRepositoryInterface::class)->totalFocusMinutes();

        $this->assertSame(0, $total);
    }

    public function test_a_session_completed_hours_later_counts_only_the_planned_time(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $startedAt = now()->subHours(8);
        $deadline = $startedAt->copy()->addMinutes(60);

        FocusSession::create([
            'user_id' => $user->id,
            'started_at' => $startedAt,
            // O caso de uso grava o deadline, não o instante do clique.
            'ended_at' => $deadline,
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
            'total_paused_seconds' => 0,
        ]);

        $total = app(FocusSessionRepositoryInterface::class)->totalFocusMinutes();

        $this->assertSame(60, $total);
    }

    public function test_episodes_watched_counts_claimed_rewards_even_after_the_anime_is_removed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'current_episode' => 3,
            'total_episodes' => 12,
            'status' => Anime::STATUS_WATCHING,
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'anime_id' => $anime->id,
            'episode_watched' => 3,
            'started_at' => now()->subHour(),
            'ended_at' => now(),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
        ]);

        // A recompensa foi de fato reivindicada; remover o anime depois não
        // apaga o episódio assistido do histórico.
        $anime->delete();

        $repository = app(FocusSessionRepositoryInterface::class);

        $this->assertSame(1, $repository->totalEpisodesWatched());
        $this->assertSame(1, $repository->completedSessionsCount());
    }

    public function test_the_history_keeps_the_title_of_a_removed_anime(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Anime que sera removido',
            'current_episode' => 3,
            'total_episodes' => 12,
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'anime_id' => $anime->id,
            'episode_watched' => 3,
            'started_at' => now()->subHour(),
            'ended_at' => now(),
            'planned_minutes' => 60,
            'status' => FocusSession::STATUS_COMPLETED,
        ]);

        $anime->delete();

        // withTrashed() preserva o contexto histórico sem recolocar o anime
        // na biblioteca ou nas sugestões de recompensa.
        Livewire::test(Dashboard::class)
            ->assertSee('Anime que sera removido');
    }
}
