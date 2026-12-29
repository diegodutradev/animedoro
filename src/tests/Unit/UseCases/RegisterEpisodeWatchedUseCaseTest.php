<?php

namespace Tests\Unit\UseCases;

use App\Exceptions\DomainRuleViolation;
use App\Models\Anime;
use App\Models\FocusSession;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\FocusSession\RegisterEpisodeWatchedUseCase;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\TestCase;

class RegisterEpisodeWatchedUseCaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Teste unitário com repositórios mockados: não deve disparar o
        // listener de auditoria (que grava no banco em produção/fila).
        Event::fake();
    }

    private function completedSession(int $userId = 1): FocusSession
    {
        $session = new FocusSession([
            'user_id' => $userId,
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now()->subMinute(),
            'anime_id' => null,
            'episode_watched' => null,
        ]);
        $session->id = 99;

        return $session;
    }

    private function anime(int $userId = 1, array $attributes = []): Anime
    {
        $anime = new Anime([
            'user_id' => $userId,
            'current_episode' => 3,
            'total_episodes' => 26,
            'status' => Anime::STATUS_WATCHING,
            ...$attributes,
        ]);
        $anime->id = 7;

        return $anime;
    }

    public function test_it_increments_current_episode(): void
    {
        $anime = $this->anime();

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('findForUpdate')->once()->with(7)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $saved) => $saved->current_episode === 4 && $saved->status === Anime::STATUS_WATCHING
        ))->andReturn(true);

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(99)->andReturn($this->completedSession());
        $focusSessions->shouldReceive('claimReward')->once()->with(99, 7, 4)->andReturn(true);

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(99, 7, 4);
    }

    public function test_it_completes_the_anime_on_last_episode(): void
    {
        $anime = $this->anime(1, ['current_episode' => 25, 'total_episodes' => 26]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('findForUpdate')->once()->with(1)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $saved) => $saved->status === Anime::STATUS_COMPLETED
        ))->andReturn(true);

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(99)->andReturn($this->completedSession());
        $focusSessions->shouldReceive('claimReward')->once()->with(99, 1, 26)->andReturn(true);

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(99, 1, 26);
    }

    public function test_it_never_moves_progress_backwards(): void
    {
        $anime = $this->anime(1, ['current_episode' => 10]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('findForUpdate')->once()->with(1)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $saved) => $saved->current_episode === 10
        ))->andReturn(true);

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(99)->andReturn($this->completedSession());
        $focusSessions->shouldReceive('claimReward')->once()->with(99, 1, 5)->andReturn(true);

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(99, 1, 5);
    }

    public function test_it_rejects_a_session_that_is_still_in_progress(): void
    {
        $session = $this->completedSession();
        $session->status = FocusSession::STATUS_IN_PROGRESS;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldNotReceive('findForUpdate');
        $animes->shouldNotReceive('save');

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(99)->andReturn($session);
        $focusSessions->shouldNotReceive('claimReward');

        $this->expectException(DomainRuleViolation::class);

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(99, 7, 4);
    }

    public function test_it_rejects_a_cancelled_session(): void
    {
        $session = $this->completedSession();
        $session->status = FocusSession::STATUS_CANCELLED;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldNotReceive('findForUpdate');
        $animes->shouldNotReceive('save');

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(99)->andReturn($session);
        $focusSessions->shouldNotReceive('claimReward');

        $this->expectException(DomainRuleViolation::class);

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(99, 7, 4);
    }

    public function test_it_rejects_an_already_claimed_session(): void
    {
        $session = $this->completedSession();
        $session->anime_id = 7;
        $session->episode_watched = 4;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldNotReceive('findForUpdate');
        $animes->shouldNotReceive('save');

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(99)->andReturn($session);
        $focusSessions->shouldNotReceive('claimReward');

        $this->expectException(DomainRuleViolation::class);

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(99, 7, 4);
    }

    public function test_it_rejects_an_episode_above_the_total(): void
    {
        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('findForUpdate')->once()->with(7)->andReturn($this->anime());
        $animes->shouldNotReceive('save');

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(99)->andReturn($this->completedSession());
        $focusSessions->shouldNotReceive('claimReward');

        $this->expectException(DomainRuleViolation::class);

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(99, 7, 27);
    }

    public function test_it_rejects_a_session_from_another_user(): void
    {
        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldNotReceive('findForUpdate');
        $animes->shouldNotReceive('save');

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(99)->andReturnNull();
        $focusSessions->shouldNotReceive('claimReward');

        $this->expectException(DomainRuleViolation::class);

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(99, 7, 4);
    }

    public function test_it_does_not_change_the_anime_when_the_claim_loses_the_race(): void
    {
        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('findForUpdate')->once()->with(7)->andReturn($this->anime());
        $animes->shouldNotReceive('save');

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(99)->andReturn($this->completedSession());
        $focusSessions->shouldReceive('claimReward')->once()->with(99, 7, 4)->andReturn(false);

        $this->expectException(DomainRuleViolation::class);

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(99, 7, 4);
    }

    public function test_it_rejects_an_anime_from_another_user(): void
    {
        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('findForUpdate')->once()->with(7)->andReturn($this->anime(2));
        $animes->shouldNotReceive('save');

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(99)->andReturn($this->completedSession(1));
        $focusSessions->shouldNotReceive('claimReward');

        $this->expectException(DomainRuleViolation::class);

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(99, 7, 4);
    }

    public function test_it_rejects_a_completed_anime(): void
    {
        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('findForUpdate')->once()->with(7)->andReturn(
            $this->anime(1, ['status' => Anime::STATUS_COMPLETED])
        );
        $animes->shouldNotReceive('save');

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('find')->once()->with(99)->andReturn($this->completedSession());
        $focusSessions->shouldNotReceive('claimReward');

        $this->expectException(DomainRuleViolation::class);

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(99, 7, 4);
    }
}
