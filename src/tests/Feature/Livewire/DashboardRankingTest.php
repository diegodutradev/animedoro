<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard;
use App\Models\FocusSession;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardRankingTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_monthly_and_all_time_ranking_progress(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $ana = User::factory()->create(['name' => 'Ana Geral', 'email' => 'ana@example.com', 'avatar' => '4']);
        $lucas = User::factory()->create(['name' => 'Lucas Rival', 'email' => 'lucas@example.com', 'avatar' => '6']);
        $marina = User::factory()->create(['name' => 'Marina Eu', 'email' => 'marina@example.com', 'avatar' => '9']);

        // Ana só pontuou em novembro: lidera o geral, mas fica fora do mensal.
        $this->completedSession($ana, 'hard', Carbon::parse('2026-11-10 12:00:00', 'UTC'));
        $this->completedSession($ana, 'hard', Carbon::parse('2026-11-11 12:00:00', 'UTC'));
        $this->completedSession($ana, 'hard', Carbon::parse('2026-11-12 12:00:00', 'UTC'));
        // Lucas: 5 pts em dezembro (2 hard + 1 episódio reivindicado).
        $this->completedSession($lucas, 'hard', attributes: ['episode_watched' => 1]);
        $this->completedSession($lucas, 'hard');
        // Marina: 2 pts em dezembro (1 hard).
        $this->completedSession($marina, 'hard');

        $this->actingAs($marina);

        Livewire::test(Dashboard::class)
            ->assertSee('Sua posição no ranking')
            ->assertSee('Ranking mensal')
            ->assertSee('Dezembro de 2026')
            ->assertSee('Ranking geral')
            ->assertSee('2º')
            ->assertSee('3º')
            ->assertSee('A 3 pontos de alcançar Lucas Rival (1º).')
            ->assertSee('A 3 pontos de alcançar Lucas Rival (2º).')
            ->assertSee('Progresso até a próxima posição: 40%', false)
            ->assertSee('Pódio do mês')
            ->assertSee('você')
            ->assertSee('/avatares/9.jpg', false)
            ->assertSee('/avatares/6.jpg', false)
            ->assertDontSee('Ana Geral')
            ->assertDontSee('ana@example.com')
            ->assertDontSee('lucas@example.com')
            ->assertDontSee('marina@example.com');
    }

    public function test_dashboard_celebrates_the_leader_and_shows_the_advantage(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $leader = User::factory()->create(['name' => 'Marina Líder']);
        $runnerUp = User::factory()->create(['name' => 'Bruno Vice']);

        $this->completedSession($leader, 'hard');
        $this->completedSession($leader, 'easy');
        $this->completedSession($runnerUp, 'hard');

        $this->actingAs($leader);

        Livewire::test(Dashboard::class)
            ->assertSee('Você lidera! 1 ponto de vantagem sobre Bruno Vice (2º).')
            ->assertSee('Progresso até a próxima posição: 100%', false)
            ->assertSee('1º');
    }

    public function test_dashboard_shows_empty_ranking_states_for_a_new_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(Dashboard::class)
            ->assertSee('Seu progresso')
            ->assertSee('Ainda sem pontos neste mês')
            ->assertSee('Ainda sem pontuação no ranking geral')
            ->assertSee('Iniciar meu primeiro bloco')
            ->assertDontSee('Pódio do mês')
            ->assertDontSee('Ranking desativado');
    }

    public function test_dashboard_respects_ranking_opt_out(): void
    {
        $user = User::factory()->hiddenFromRanking()->create();
        $other = User::factory()->create();

        $this->completedSession($user, 'hard');
        $this->completedSession($other, 'hard');

        $this->actingAs($user);

        Livewire::test(Dashboard::class)
            ->assertSee('Ranking desativado')
            ->assertSee('Ativar no perfil')
            ->assertDontSee('data-ranking-period="monthly"', false)
            ->assertDontSee('Pódio do mês')
            ->assertDontSee('Progresso até a próxima posição');
    }

    public function test_dashboard_guides_users_outside_the_top_fifty(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        foreach (range(1, 50) as $i) {
            $player = User::factory()->create(['name' => sprintf('Player %02d', $i)]);
            $this->completedSession($player, 'hard');
        }

        $outside = User::factory()->create(['name' => 'Fora do Top']);
        $this->completedSession($outside, 'easy');
        $this->actingAs($outside);

        Livewire::test(Dashboard::class)
            ->assertSee('51º')
            ->assertSee('A 1 ponto de entrar no top 50.')
            ->assertSee('Progresso até a próxima posição: 50%', false);
    }

    public function test_dashboard_renders_rankings_with_the_database_cache_without_objects(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        config([
            'cache.default' => 'database',
            'cache.serializable_classes' => false,
        ]);

        $user = User::factory()->create(['name' => 'Marina Cache', 'avatar' => '13']);
        $this->completedSession($user, 'hard');
        $this->actingAs($user);

        // A segunda requisição lê o ranking do cache do banco; objetos
        // serializados quebrariam a desserialização e derrubariam a página.
        foreach ([1, 2] as $attempt) {
            $this->get('/dashboard')
                ->assertOk()
                ->assertSee('Seu progresso')
                ->assertSee('Marina Cache')
                ->assertSee('Ranking mensal')
                ->assertSee('/avatares/13.jpg', false);
        }
    }

    public function test_podium_cards_have_hover_feedback_without_exposing_private_data(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $champion = User::factory()->create(['name' => 'Campeã Hover', 'email' => 'champion@example.com']);
        $this->completedSession($champion, 'hard');
        $viewer = User::factory()->create(['name' => 'Espectadora Hover', 'email' => 'viewer@example.com']);
        $this->completedSession($viewer, 'easy');
        $this->actingAs($viewer);

        Livewire::test(Dashboard::class)
            ->assertSeeHtml('data-podium-entry')
            ->assertSeeHtml('hover:-translate-y-0.5')
            ->assertSeeHtml('group-hover:scale-105')
            ->assertSeeHtml('hover:shadow-focus-glow/10')
            ->assertSeeHtml('hover:border-reward-glow/60')
            ->assertDontSee('champion@example.com')
            ->assertDontSee('viewer@example.com');
    }

    private function completedSession(
        User $user,
        string $mode = 'hard',
        ?CarbonInterface $endedAt = null,
        array $attributes = [],
    ): FocusSession {
        $endedAt ??= now();
        $minutes = $mode === 'easy' ? 40 : 60;

        return FocusSession::create([
            'user_id' => $user->id,
            'started_at' => $endedAt->copy()->subMinutes($minutes),
            'ended_at' => $endedAt,
            'planned_minutes' => $minutes,
            'mode' => $mode,
            'status' => FocusSession::STATUS_COMPLETED,
            'total_paused_seconds' => 0,
            ...$attributes,
        ]);
    }
}
