<?php

namespace Tests\Feature;

use App\Livewire\Leaderboard;
use App\Models\FocusSession;
use App\Models\User;
use App\UseCases\Leaderboard\GetMonthlyLeaderboardUseCase;
use App\UseCases\Profile\UpdateRankingPreferenceUseCase;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_the_ranking_page(): void
    {
        $this->get('/ranking')->assertRedirect('/login');
    }

    public function test_verified_users_can_access_the_ranking_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/ranking')
            ->assertOk()
            ->assertSeeLivewire(Leaderboard::class)
            ->assertSee('Ranking mensal');
    }

    public function test_unverified_users_are_redirected_to_email_verification(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/ranking')
            ->assertRedirect('/email/verify');
    }

    public function test_completed_sessions_score_by_mode(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $leader = User::factory()->create(['name' => 'Ana']);
        $runnerUp = User::factory()->create(['name' => 'Bruno']);

        $this->completedSession($leader, 'hard'); // 2 pontos
        $this->completedSession($leader, 'easy'); // 1 ponto
        $this->completedSession($runnerUp, 'hard'); // 2 pontos

        $result = app(GetMonthlyLeaderboardUseCase::class)->execute($leader->id);

        $this->assertSame('Dezembro de 2026', $result['monthLabel']);
        $this->assertCount(2, $result['top']);
        $this->assertSame(1, $result['top'][0]->position);
        $this->assertSame('Ana', $result['top'][0]->name);
        $this->assertSame(3, $result['top'][0]->points);
        $this->assertSame(100, $result['top'][0]->focusMinutes);
        $this->assertSame(2, $result['top'][1]->position);
        $this->assertSame('Bruno', $result['top'][1]->name);
        $this->assertSame(2, $result['top'][1]->points);
    }

    public function test_cancelled_sessions_do_not_score_and_claimed_episodes_add_a_point(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $cancelled = User::factory()->create(['name' => 'Cancelado']);
        $withEpisode = User::factory()->create(['name' => 'Com episódio']);

        $this->completedSession($cancelled, 'hard', attributes: [
            'status' => FocusSession::STATUS_CANCELLED,
        ]);

        $this->completedSession($withEpisode, 'hard', attributes: [
            'episode_watched' => 1,
        ]);

        $result = app(GetMonthlyLeaderboardUseCase::class)->execute($cancelled->id);

        $this->assertCount(1, $result['top']);
        $this->assertSame('Com episódio', $result['top'][0]->name);
        $this->assertSame(3, $result['top'][0]->points);
        $this->assertNull($result['me']);
    }

    public function test_sessions_outside_the_sao_paulo_month_do_not_count(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $decemberUser = User::factory()->create(['name' => 'Dezembro']);
        $januaryUser = User::factory()->create(['name' => 'Janeiro']);

        // 30/11 às 23h em São Paulo = 01/12 02:00 UTC: fica fora de dezembro.
        $this->completedSession($decemberUser, 'hard', Carbon::parse('2026-12-01 02:00:00', 'UTC'));
        // 01/12 à 00h em São Paulo = 01/12 03:00 UTC: entra em dezembro.
        $this->completedSession($decemberUser, 'easy', Carbon::parse('2026-12-01 03:00:00', 'UTC'));

        // 31/12 às 23h59 em São Paulo = 01/01 02:59 UTC: ainda é dezembro.
        $this->completedSession($januaryUser, 'hard', Carbon::parse('2027-01-01 02:59:00', 'UTC'));
        // 01/01 à 00h em São Paulo = 01/01 03:00 UTC: já é janeiro.
        $this->completedSession($januaryUser, 'easy', Carbon::parse('2027-01-01 03:00:00', 'UTC'));

        $result = app(GetMonthlyLeaderboardUseCase::class)->execute($decemberUser->id);

        $this->assertSame(1, $result['top']->firstWhere('userId', $decemberUser->id)->points);
        $this->assertSame(2, $result['top']->firstWhere('userId', $januaryUser->id)->points);
    }

    public function test_only_verified_users_who_opted_in_appear(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $visible = User::factory()->create(['name' => 'Visível']);
        $unverified = User::factory()->unverified()->create(['name' => 'Não verificado']);
        $optedOut = User::factory()->hiddenFromRanking()->create(['name' => 'Oculto']);

        $this->completedSession($visible, 'hard');
        $this->completedSession($unverified, 'hard');
        $this->completedSession($optedOut, 'hard');

        $result = app(GetMonthlyLeaderboardUseCase::class)->execute($visible->id);

        $this->assertCount(1, $result['top']);
        $this->assertSame('Visível', $result['top'][0]->name);
        $this->assertNull($result['top']->firstWhere('userId', $unverified->id));
        $this->assertNull($result['top']->firstWhere('userId', $optedOut->id));
    }

    public function test_users_without_points_in_the_month_are_hidden(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $user = User::factory()->create();

        $this->completedSession($user, 'hard', attributes: [
            'status' => FocusSession::STATUS_CANCELLED,
        ]);
        $this->completedSession(
            $user,
            'hard',
            Carbon::parse('2026-11-15 12:00:00', 'UTC'),
        );

        $this->actingAs($user);

        $result = app(GetMonthlyLeaderboardUseCase::class)->execute($user->id);

        $this->assertTrue($result['top']->isEmpty());
        $this->assertNull($result['me']);

        Livewire::test(Leaderboard::class)
            ->assertSee('Ainda não há pontuação neste mês');
    }

    public function test_ties_are_broken_by_focus_minutes_of_completed_sessions(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $eightyMinutes = User::factory()->create(['name' => 'Duas fáceis']);
        $sixtyMinutes = User::factory()->create(['name' => 'Uma difícil']);

        // 1 + 1 = 2 pontos, mas 80 minutos focados.
        $this->completedSession($eightyMinutes, 'easy');
        $this->completedSession($eightyMinutes, 'easy');
        // 2 pontos, mas apenas 60 minutos focados.
        $this->completedSession($sixtyMinutes, 'hard');

        $result = app(GetMonthlyLeaderboardUseCase::class)->execute($eightyMinutes->id);

        $this->assertSame(2, $result['top'][0]->points);
        $this->assertSame(2, $result['top'][1]->points);
        $this->assertSame('Duas fáceis', $result['top'][0]->name);
        $this->assertSame(80, $result['top'][0]->focusMinutes);
        $this->assertSame('Uma difícil', $result['top'][1]->name);
    }

    public function test_the_top_lists_fifty_entries_and_shows_the_position_of_a_user_outside_it(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        for ($i = 1; $i <= 50; $i++) {
            $player = User::factory()->create(['name' => sprintf('Player %02d', $i)]);
            $this->completedSession($player, 'hard');
        }

        $outside = User::factory()->create(['name' => 'Zeta Fora do Top']);
        $this->completedSession($outside, 'easy');

        $result = app(GetMonthlyLeaderboardUseCase::class)->execute($outside->id);

        $this->assertCount(50, $result['top']);
        $this->assertNull($result['top']->firstWhere('userId', $outside->id));
        $this->assertSame(51, $result['me']->position);
        $this->assertSame(1, $result['me']->points);

        $this->actingAs($outside);

        Livewire::test(Leaderboard::class)
            ->assertSee('Zeta Fora do Top')
            ->assertSee('51º')
            ->assertSee('Sua posição');
    }

    public function test_the_ranking_is_cached_for_five_minutes(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $user = User::factory()->create();
        $this->completedSession($user, 'hard');

        $useCase = app(GetMonthlyLeaderboardUseCase::class);

        $this->assertSame(2, $useCase->execute($user->id)['me']->points);

        // Pontuação nova não aparece enquanto o cache de 5 minutos está válido.
        $this->completedSession($user, 'easy');
        $this->assertSame(2, $useCase->execute($user->id)['me']->points);

        $this->travel(6)->minutes();

        $this->assertSame(3, $useCase->execute($user->id)['me']->points);
    }

    public function test_opting_out_removes_the_user_from_the_ranking_immediately(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $user = User::factory()->create(['name' => 'Opt-out']);
        $other = User::factory()->create(['name' => 'Outra pessoa']);

        $this->completedSession($user, 'hard');
        $this->completedSession($other, 'hard');

        $useCase = app(GetMonthlyLeaderboardUseCase::class);

        $this->assertNotNull($useCase->execute($user->id)['me']);

        $this->actingAs($user);
        app(UpdateRankingPreferenceUseCase::class)->execute(false);

        $result = $useCase->execute($user->id);
        $this->assertNull($result['me']);
        $this->assertNull($result['top']->firstWhere('userId', $user->id));

        app(UpdateRankingPreferenceUseCase::class)->execute(true);

        $this->assertNotNull($useCase->execute($user->id)['me']);
    }

    public function test_an_opted_out_user_sees_the_callout_instead_of_their_position(): void
    {
        $user = User::factory()->hiddenFromRanking()->create();

        $this->actingAs($user);

        Livewire::test(Leaderboard::class)
            ->assertSee('Você escolheu não aparecer no ranking');
    }

    public function test_the_ranking_does_not_expose_emails(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $user = User::factory()->create([
            'name' => 'Pessoa Pública',
            'email' => 'segredo@example.com',
        ]);
        $this->completedSession($user, 'hard');

        $this->actingAs($user);

        Livewire::test(Leaderboard::class)
            ->assertSee('Pessoa Pública')
            ->assertDontSee('segredo@example.com');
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
