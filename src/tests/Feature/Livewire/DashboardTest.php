<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard;
use App\Models\Anime;
use App\Models\FocusSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_sessions_without_a_cover_render_a_thumbnail_placeholder(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $anime = Anime::factory()->create([
            'user_id' => $user->id,
            'image_url' => 'https://example.com/cover.jpg',
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'anime_id' => $anime->id,
            'episode_watched' => 1,
            'started_at' => now()->subMinutes(60),
            'ended_at' => now(),
            'planned_minutes' => 60,
            'mode' => 'hard',
            'status' => FocusSession::STATUS_COMPLETED,
            'total_paused_seconds' => 0,
        ]);

        FocusSession::create([
            'user_id' => $user->id,
            'anime_id' => null,
            'started_at' => now()->subMinutes(45),
            'ended_at' => now()->subMinutes(34),
            'planned_minutes' => 60,
            'mode' => 'hard',
            'status' => FocusSession::STATUS_CANCELLED,
            'total_paused_seconds' => 0,
        ]);

        $html = Livewire::test(Dashboard::class)
            ->assertSee('sem anime vinculado')
            ->assertSee('https://example.com/cover.jpg')
            ->html();

        $this->assertSame(1, substr_count($html, 'data-thumbnail-placeholder'));
        $this->assertStringContainsString('w-8 h-11', $html);
    }

    public function test_dashboard_history_paginates_the_users_sessions_latest_first(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 12:00:00', 'UTC'));

        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->actingAs($user);

        foreach (range(1, 12) as $i) {
            $anime = Anime::factory()->create([
                'user_id' => $user->id,
                'title' => sprintf('Sessao %02d', $i),
            ]);

            $startedAt = now()->subDays($i);
            $this->historySession($user, $anime, $startedAt, $startedAt->copy()->addHour());
        }

        // O título de um anime removido continua no histórico (withTrashed).
        Anime::where('user_id', $user->id)->where('title', 'Sessao 12')->first()->delete();

        $otherAnime = Anime::factory()->create([
            'user_id' => $otherUser->id,
            'title' => 'Sessao de Outro',
        ]);
        $this->historySession($otherUser, $otherAnime, now(), now()->addHour());

        $runningAnime = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Sessao Em Andamento',
        ]);
        FocusSession::create([
            'user_id' => $user->id,
            'anime_id' => $runningAnime->id,
            'status' => FocusSession::STATUS_IN_PROGRESS,
            'started_at' => now(),
            'planned_minutes' => 60,
            'mode' => 'hard',
            'total_paused_seconds' => 0,
        ]);

        $component = Livewire::test(Dashboard::class)
            ->assertSee('Histórico recente')
            ->assertSee('Página 1 de 2')
            ->assertSee('Sessao 01')
            ->assertSee('Sessao 10')
            ->assertDontSee('Sessao 11')
            ->assertDontSee('Sessao 12')
            ->assertDontSee('Sessao de Outro')
            ->assertDontSee('Sessao Em Andamento');

        $component->call('nextPage')
            ->assertSee('Página 2 de 2')
            ->assertSee('Sessao 11')
            ->assertSee('Sessao 12')
            ->assertDontSee('Sessao 01')
            ->assertDontSee('Sessao de Outro');

        $component->call('previousPage')
            ->assertSee('Página 1 de 2')
            ->assertSee('Sessao 01')
            ->assertDontSee('Sessao 12');
    }

    public function test_dashboard_history_only_paginates_after_ten_finished_sessions_of_the_user(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 12:00:00', 'UTC'));

        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->actingAs($user);

        foreach (range(1, 9) as $i) {
            $anime = Anime::factory()->create([
                'user_id' => $user->id,
                'title' => sprintf('Registro %02d', $i),
            ]);

            $startedAt = now()->subDays($i);
            $this->historySession($user, $anime, $startedAt, $startedAt->copy()->addHour());
        }

        $cancelledStart = now()->subDays(10);
        FocusSession::create([
            'user_id' => $user->id,
            'status' => FocusSession::STATUS_CANCELLED,
            'started_at' => $cancelledStart,
            'ended_at' => $cancelledStart->copy()->addMinutes(15),
            'planned_minutes' => 60,
            'mode' => 'hard',
            'total_paused_seconds' => 0,
        ]);

        foreach (range(1, 4) as $i) {
            $otherAnime = Anime::factory()->create([
                'user_id' => $otherUser->id,
                'title' => sprintf('Outro Registro %02d', $i),
            ]);

            $startedAt = now()->subDays($i);
            $this->historySession($otherUser, $otherAnime, $startedAt, $startedAt->copy()->addHour());
        }

        $component = Livewire::test(Dashboard::class)
            ->assertSee('Histórico recente')
            ->assertSee('Registro 01')
            ->assertSee('Registro 09')
            ->assertSee('sem anime vinculado')
            ->assertSee('cancelada')
            ->assertDontSee('Outro Registro 01')
            ->assertDontSee('Página');

        $extraAnime = Anime::factory()->create([
            'user_id' => $user->id,
            'title' => 'Registro Extra',
        ]);
        $this->historySession($user, $extraAnime, now(), now()->addHour());

        $component = Livewire::test(Dashboard::class)
            ->assertSee('Página 1 de 2')
            ->assertSee('Registro Extra')
            ->assertSee('Registro 09')
            ->assertDontSee('Outro Registro 01')
            ->assertDontSee('sem anime vinculado');

        $component->call('nextPage')
            ->assertSee('Página 2 de 2')
            ->assertSee('sem anime vinculado')
            ->assertSee('cancelada')
            ->assertDontSee('Registro Extra');
    }

    private function historySession(
        User $user,
        Anime $anime,
        Carbon $startedAt,
        Carbon $endedAt,
        string $status = FocusSession::STATUS_COMPLETED,
        ?int $episode = 1,
    ): FocusSession {
        return FocusSession::create([
            'user_id' => $user->id,
            'anime_id' => $anime->id,
            'episode_watched' => $episode,
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'planned_minutes' => 60,
            'mode' => 'hard',
            'status' => $status,
            'total_paused_seconds' => 0,
        ]);
    }
}
