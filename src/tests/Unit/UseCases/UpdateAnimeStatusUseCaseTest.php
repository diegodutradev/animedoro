<?php

namespace Tests\Unit\UseCases;

use App\Exceptions\DomainRuleViolation;
use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\Anime\UpdateAnimeStatusUseCase;
use Mockery;
use Tests\TestCase;

class UpdateAnimeStatusUseCaseTest extends TestCase
{
    public function test_marking_as_completed_fills_progress_and_remembers_previous_episode(): void
    {
        $anime = new Anime(['current_episode' => 12, 'total_episodes' => 26, 'status' => Anime::STATUS_WATCHING]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->with(1)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->status === Anime::STATUS_COMPLETED
                && $a->current_episode === 26
                && $a->previous_episode === 12
        ));

        (new UpdateAnimeStatusUseCase($animes))->execute(1, Anime::STATUS_COMPLETED);
    }

    public function test_leaving_completed_restores_the_previous_episode(): void
    {
        $anime = new Anime([
            'current_episode' => 26, 'total_episodes' => 26,
            'status' => Anime::STATUS_COMPLETED, 'previous_episode' => 12,
        ]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->with(1)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->status === Anime::STATUS_WATCHING
                && $a->current_episode === 12
                && $a->previous_episode === null
        ));

        (new UpdateAnimeStatusUseCase($animes))->execute(1, Anime::STATUS_WATCHING);
    }

    public function test_leaving_completed_without_a_stored_previous_episode_keeps_current_episode(): void
    {
        // Concluído "de verdade" pelo Animedoro (não manual) — não tem o que restaurar.
        $anime = new Anime([
            'current_episode' => 26, 'total_episodes' => 26,
            'status' => Anime::STATUS_COMPLETED, 'previous_episode' => null,
        ]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->with(1)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->current_episode === 26
        ));

        (new UpdateAnimeStatusUseCase($animes))->execute(1, Anime::STATUS_DROPPED);
    }

    public function test_an_unknown_status_is_rejected_before_touching_the_repository(): void
    {
        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldNotReceive('find');
        $animes->shouldNotReceive('save');

        $this->expectException(DomainRuleViolation::class);
        $this->expectExceptionMessage('Status de anime inválido.');

        (new UpdateAnimeStatusUseCase($animes))->execute(1, 'hacked');
    }

    public function test_plan_to_watch_resets_the_progress_to_zero(): void
    {
        $anime = new Anime([
            'current_episode' => 12, 'total_episodes' => 26,
            'status' => Anime::STATUS_WATCHING, 'previous_episode' => null,
        ]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->with(1)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->status === Anime::STATUS_PLAN_TO_WATCH
                && $a->current_episode === 0
                && $a->previous_episode === null
        ));

        (new UpdateAnimeStatusUseCase($animes))->execute(1, Anime::STATUS_PLAN_TO_WATCH);
    }

    public function test_completed_never_exceeds_the_total_episodes(): void
    {
        $anime = new Anime([
            'current_episode' => 30, 'total_episodes' => 26,
            'status' => Anime::STATUS_WATCHING, 'previous_episode' => null,
        ]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->with(1)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->status === Anime::STATUS_COMPLETED
                && $a->current_episode === 26
                && $a->previous_episode === 26
        ));

        (new UpdateAnimeStatusUseCase($animes))->execute(1, Anime::STATUS_COMPLETED);
    }
}
