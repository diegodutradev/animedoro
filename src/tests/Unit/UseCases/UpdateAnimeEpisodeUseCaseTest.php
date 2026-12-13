<?php

namespace Tests\Unit\UseCases;

use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\Anime\UpdateAnimeEpisodeUseCase;
use Mockery;
use Tests\TestCase;

class UpdateAnimeEpisodeUseCaseTest extends TestCase
{
    public function test_setting_an_episode_moves_out_of_plan_to_watch(): void
    {
        $anime = new Anime(['current_episode' => 0, 'total_episodes' => 26, 'status' => Anime::STATUS_PLAN_TO_WATCH]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->with(1)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->current_episode === 3 && $a->status === Anime::STATUS_WATCHING
        ));

        (new UpdateAnimeEpisodeUseCase($animes))->execute(1, 3);
    }

    public function test_zeroing_the_episode_returns_to_plan_to_watch(): void
    {
        $anime = new Anime(['current_episode' => 5, 'total_episodes' => 26, 'status' => Anime::STATUS_WATCHING]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->with(1)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->current_episode === 0 && $a->status === Anime::STATUS_PLAN_TO_WATCH
        ));

        (new UpdateAnimeEpisodeUseCase($animes))->execute(1, 0);
    }

    public function test_editing_below_total_while_completed_leaves_the_completed_state(): void
    {
        $anime = new Anime(['current_episode' => 26, 'total_episodes' => 26, 'status' => Anime::STATUS_COMPLETED]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->with(1)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->current_episode === 10 && $a->status === Anime::STATUS_WATCHING
        ));

        (new UpdateAnimeEpisodeUseCase($animes))->execute(1, 10);
    }

    public function test_the_episode_is_clamped_to_the_total(): void
    {
        $anime = new Anime(['current_episode' => 5, 'total_episodes' => 26, 'status' => Anime::STATUS_WATCHING]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->with(1)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->current_episode === 26
        ));

        (new UpdateAnimeEpisodeUseCase($animes))->execute(1, 999);
    }

    public function test_reaching_the_total_completes_the_anime_automatically(): void
    {
        $anime = new Anime(['current_episode' => 10, 'total_episodes' => 26, 'status' => Anime::STATUS_WATCHING]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->with(1)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->status === Anime::STATUS_COMPLETED
                && $a->current_episode === 26
                && $a->previous_episode === null
        ));

        (new UpdateAnimeEpisodeUseCase($animes))->execute(1, 26);
    }

    public function test_an_invalid_negative_episode_is_clamped_to_zero(): void
    {
        $anime = new Anime(['current_episode' => 5, 'total_episodes' => 26, 'status' => Anime::STATUS_WATCHING]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->with(1)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->current_episode === 0
                && $a->status === Anime::STATUS_PLAN_TO_WATCH
        ));

        (new UpdateAnimeEpisodeUseCase($animes))->execute(1, -10);
    }
}
