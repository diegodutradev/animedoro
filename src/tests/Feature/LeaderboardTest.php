<?php

namespace Tests\Feature;

use App\Domain\Avatar;
use App\DTO\LeaderboardEntry;
use App\Livewire\Leaderboard;
use App\Models\FocusSession;
use App\Models\User;
use App\Repositories\Contracts\LeaderboardRepositoryInterface;
use App\Support\LeaderboardCache;
use App\UseCases\Leaderboard\GetAllTimeLeaderboardUseCase;
use App\UseCases\Leaderboard\GetMonthlyLeaderboardUseCase;
use App\UseCases\Profile\UpdateAvatarUseCase;
use App\UseCases\Profile\UpdateProfileNameUseCase;
use App\UseCases\Profile\UpdateRankingPreferenceUseCase;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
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

    public function test_all_time_ranking_accumulates_previous_months_and_breaks_ties_by_total_focus_minutes(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $ana = User::factory()->create(['name' => 'Ana']);
        $bruno = User::factory()->create(['name' => 'Bruno']);
        $carla = User::factory()->create(['name' => 'Carla']);

        // Ana: novembro (2 pts) + dezembro (1 pt) => 3 pts no geral, 1 pt no mês.
        $this->completedSession($ana, 'hard', Carbon::parse('2026-11-10 12:00:00', 'UTC'));
        $this->completedSession($ana, 'easy');
        // Bruno: só dezembro (2 pts, 60 min).
        $this->completedSession($bruno, 'hard');
        // Carla: só novembro, mas 2 fáceis => 2 pts e 80 min (desempata com Bruno).
        $this->completedSession($carla, 'easy', Carbon::parse('2026-11-12 12:00:00', 'UTC'));
        $this->completedSession($carla, 'easy', Carbon::parse('2026-11-13 12:00:00', 'UTC'));

        $monthly = app(GetMonthlyLeaderboardUseCase::class)->execute($ana->id);
        $allTime = app(GetAllTimeLeaderboardUseCase::class)->execute($ana->id);

        $this->assertCount(2, $monthly['top']);
        $this->assertSame('Bruno', $monthly['top'][0]->name);
        $this->assertSame(2, $monthly['top'][0]->points);
        $this->assertSame('Ana', $monthly['top'][1]->name);
        $this->assertSame(1, $monthly['top'][1]->points);

        $this->assertCount(3, $allTime['top']);
        $this->assertSame('Ana', $allTime['top'][0]->name);
        $this->assertSame(3, $allTime['top'][0]->points);
        $this->assertSame(100, $allTime['top'][0]->focusMinutes);
        $this->assertSame('Carla', $allTime['top'][1]->name);
        $this->assertSame(2, $allTime['top'][1]->points);
        $this->assertSame(80, $allTime['top'][1]->focusMinutes);
        $this->assertSame('Bruno', $allTime['top'][2]->name);
        $this->assertSame(2, $allTime['top'][2]->points);
        $this->assertSame(60, $allTime['top'][2]->focusMinutes);
        $this->assertSame(1, $allTime['me']->position);
    }

    public function test_all_time_ranking_respects_privacy_and_ignores_cancelled_sessions(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $visible = User::factory()->create(['name' => 'Visível']);
        $unverified = User::factory()->unverified()->create(['name' => 'Não verificado']);
        $optedOut = User::factory()->hiddenFromRanking()->create(['name' => 'Oculto']);
        $cancelled = User::factory()->create(['name' => 'Cancelado']);

        $this->completedSession($visible, 'hard', Carbon::parse('2026-11-15 12:00:00', 'UTC'));
        $this->completedSession($unverified, 'hard', Carbon::parse('2026-11-15 12:00:00', 'UTC'));
        $this->completedSession($optedOut, 'hard', Carbon::parse('2026-11-15 12:00:00', 'UTC'));
        $this->completedSession($cancelled, 'hard', Carbon::parse('2026-11-15 12:00:00', 'UTC'), [
            'status' => FocusSession::STATUS_CANCELLED,
        ]);

        $result = app(GetAllTimeLeaderboardUseCase::class)->execute($visible->id);

        $this->assertCount(1, $result['top']);
        $this->assertSame('Visível', $result['top'][0]->name);
        $this->assertNull($result['top']->firstWhere('userId', $unverified->id));
        $this->assertNull($result['top']->firstWhere('userId', $optedOut->id));
        $this->assertNull($result['top']->firstWhere('userId', $cancelled->id));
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

        $allTime = app(GetAllTimeLeaderboardUseCase::class)->execute($outside->id);

        $this->assertCount(50, $allTime['top']);
        $this->assertNull($allTime['top']->firstWhere('userId', $outside->id));
        $this->assertSame(51, $allTime['me']->position);
    }

    public function test_the_all_time_ranking_is_cached_for_five_minutes(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $user = User::factory()->create();
        $this->completedSession($user, 'hard', Carbon::parse('2026-11-15 12:00:00', 'UTC'));

        $useCase = app(GetAllTimeLeaderboardUseCase::class);

        $this->assertSame(2, $useCase->execute($user->id)['me']->points);

        // Pontuação nova não aparece enquanto o cache de 5 minutos está válido.
        $this->completedSession($user, 'easy');
        $this->assertSame(2, $useCase->execute($user->id)['me']->points);

        $this->travel(6)->minutes();

        $this->assertSame(3, $useCase->execute($user->id)['me']->points);
    }

    public function test_users_can_switch_between_monthly_and_all_time_rankings(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $user = User::factory()->create(['name' => 'Ana']);
        $this->completedSession($user, 'hard', Carbon::parse('2026-11-10 12:00:00', 'UTC'));

        $this->actingAs($user);

        Livewire::test(Leaderboard::class)
            ->assertSet('period', Leaderboard::PERIOD_MONTHLY)
            ->assertSee('Ranking mensal')
            ->assertSee('Ainda não há pontuação neste mês')
            ->call('setPeriod', Leaderboard::PERIOD_ALL_TIME)
            ->assertSet('period', Leaderboard::PERIOD_ALL_TIME)
            ->assertSee('Ranking geral')
            ->assertSee('Todos os tempos')
            ->assertSee('Ana')
            ->assertSee('2')
            ->call('setPeriod', 'periodo-invalido')
            ->assertSet('period', Leaderboard::PERIOD_ALL_TIME)
            ->call('setPeriod', Leaderboard::PERIOD_MONTHLY)
            ->assertSee('Ranking mensal');
    }

    public function test_cached_rankings_are_stored_as_plain_arrays_and_rehydrated_from_database_cache(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        config([
            'cache.default' => 'database',
            'cache.serializable_classes' => false,
        ]);

        $user = User::factory()->create(['name' => 'Ana', 'avatar' => '6']);

        $this->completedSession($user, 'hard');

        $monthly = app(GetMonthlyLeaderboardUseCase::class);
        $allTime = app(GetAllTimeLeaderboardUseCase::class);

        // A segunda leitura vem do cache do banco; com objetos serializados
        // ela falharia porque `serializable_classes` bloqueia a classe.
        foreach ([1, 2] as $attempt) {
            $result = $monthly->execute($user->id);

            $this->assertInstanceOf(LeaderboardEntry::class, $result['top'][0]);
            $this->assertSame('Ana', $result['top'][0]->name);
            $this->assertSame(2, $result['top'][0]->points);
            $this->assertSame(Avatar::from('6'), $result['top'][0]->avatar);
            $this->assertSame(1, $result['me']->position);
            $this->assertSame(Avatar::from('6'), $result['me']->avatar);

            $allTimeResult = $allTime->execute($user->id);

            $this->assertInstanceOf(LeaderboardEntry::class, $allTimeResult['top'][0]);
            $this->assertSame('Ana', $allTimeResult['top'][0]->name);
            $this->assertSame(2, $allTimeResult['me']->points);
            $this->assertSame(Avatar::from('6'), $allTimeResult['top'][0]->avatar);
            $this->assertSame(Avatar::from('6'), $allTimeResult['me']->avatar);
        }

        $this->assertTrue(Cache::has(LeaderboardCache::topKey(LeaderboardCache::monthKey(Carbon::now()))));
        $this->assertTrue(Cache::has(LeaderboardCache::allTimeTopKey()));
    }

    public function test_cached_individual_positions_outside_the_top_fifty_are_rehydrated_without_objects(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        config([
            'cache.default' => 'database',
            'cache.serializable_classes' => false,
        ]);

        $entry = new LeaderboardEntry(
            userId: 77,
            name: 'Fora do Top',
            position: 51,
            points: 3,
            focusMinutes: 120,
            avatar: Avatar::from('7'),
        );

        $repository = new class($entry) implements LeaderboardRepositoryInterface
        {
            public int $topCalls = 0;

            public int $topAllTimeCalls = 0;

            public int $userCalls = 0;

            public int $userAllTimeCalls = 0;

            public function __construct(private readonly LeaderboardEntry $entry) {}

            public function top(CarbonInterface $from, CarbonInterface $to, int $limit = 50): Collection
            {
                $this->topCalls++;

                return collect();
            }

            public function forUser(CarbonInterface $from, CarbonInterface $to, int $userId): ?LeaderboardEntry
            {
                $this->userCalls++;

                return $this->entry;
            }

            public function topAllTime(int $limit = 50): Collection
            {
                $this->topAllTimeCalls++;

                return collect();
            }

            public function forUserAllTime(int $userId): ?LeaderboardEntry
            {
                $this->userAllTimeCalls++;

                return $this->entry;
            }
        };

        $monthly = new GetMonthlyLeaderboardUseCase($repository);
        $allTime = new GetAllTimeLeaderboardUseCase($repository);

        foreach ([1, 2] as $attempt) {
            $monthlyResult = $monthly->execute(77);

            $this->assertInstanceOf(LeaderboardEntry::class, $monthlyResult['me']);
            $this->assertSame('Fora do Top', $monthlyResult['me']->name);
            $this->assertSame(51, $monthlyResult['me']->position);
            $this->assertSame(Avatar::from('7'), $monthlyResult['me']->avatar);

            $allTimeResult = $allTime->execute(77);

            $this->assertInstanceOf(LeaderboardEntry::class, $allTimeResult['me']);
            $this->assertSame('Fora do Top', $allTimeResult['me']->name);
            $this->assertSame(3, $allTimeResult['me']->points);
            $this->assertSame(Avatar::from('7'), $allTimeResult['me']->avatar);
        }

        $this->assertSame(1, $repository->topCalls);
        $this->assertSame(1, $repository->userCalls);
        $this->assertSame(1, $repository->topAllTimeCalls);
        $this->assertSame(1, $repository->userAllTimeCalls);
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
        $allTimeUseCase = app(GetAllTimeLeaderboardUseCase::class);

        $this->assertNotNull($useCase->execute($user->id)['me']);
        $this->assertNotNull($allTimeUseCase->execute($user->id)['me']);

        $this->actingAs($user);
        app(UpdateRankingPreferenceUseCase::class)->execute(false);

        $result = $useCase->execute($user->id);
        $allTimeResult = $allTimeUseCase->execute($user->id);
        $this->assertNull($result['me']);
        $this->assertNull($result['top']->firstWhere('userId', $user->id));
        $this->assertNull($allTimeResult['me']);
        $this->assertNull($allTimeResult['top']->firstWhere('userId', $user->id));

        app(UpdateRankingPreferenceUseCase::class)->execute(true);

        $this->assertNotNull($useCase->execute($user->id)['me']);
        $this->assertNotNull($allTimeUseCase->execute($user->id)['me']);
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
            'avatar' => '9',
        ]);
        $this->completedSession($user, 'hard');

        $this->actingAs($user);

        Livewire::test(Leaderboard::class)
            ->assertSee('Pessoa Pública')
            ->assertSee('/avatares/9.jpg', false)
            ->assertDontSee('segredo@example.com')
            ->assertDontSee('userId');
    }

    public function test_changing_the_avatar_updates_the_ranking_immediately(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $user = User::factory()->create(['name' => 'Troca Avatar', 'avatar' => '5']);
        $this->completedSession($user, 'hard');

        $useCase = app(GetMonthlyLeaderboardUseCase::class);

        $this->assertSame(Avatar::from('5'), $useCase->execute($user->id)['me']->avatar);

        $this->actingAs($user);
        app(UpdateAvatarUseCase::class)->execute('11');

        $this->assertSame(Avatar::from('11'), $useCase->execute($user->id)['me']->avatar);
        $this->assertSame(Avatar::from('11'), app(GetAllTimeLeaderboardUseCase::class)->execute($user->id)['me']->avatar);

        Livewire::test(Leaderboard::class)
            ->assertSee('/avatares/11.jpg', false)
            ->assertDontSee('/avatares/5.jpg', false);
    }

    public function test_updating_the_profile_name_updates_the_ranking_immediately(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'UTC'));

        $user = User::factory()->create(['name' => 'Nome Antigo']);
        $this->completedSession($user, 'hard');

        $useCase = app(GetMonthlyLeaderboardUseCase::class);

        $this->assertSame('Nome Antigo', $useCase->execute($user->id)['me']->name);

        $this->actingAs($user);
        app(UpdateProfileNameUseCase::class)->execute('Nome Novo');

        $this->assertSame('Nome Novo', $useCase->execute($user->id)['me']->name);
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
