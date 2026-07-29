<?php

namespace Tests\Unit\UseCases;

use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\FocusSession\RegisterEpisodeWatchedUseCase;
use Mockery;
use Tests\TestCase;

class RegisterEpisodeWatchedUseCaseTest extends TestCase
{
    public function test_it_increments_current_episode(): void
    {
        $anime = new Anime(['current_episode' => 3, 'total_episodes' => 26, 'status' => Anime::STATUS_WATCHING]);
        $anime->id = 7;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->with(7)->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->current_episode === 4 && $a->status === Anime::STATUS_WATCHING
        ))->andReturn(true);

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('update')->once()->with(99, ['anime_id' => 7, 'episode_watched' => 4]);

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(99, 7, 4);
    }

    public function test_it_completes_the_anime_on_last_episode(): void
    {
        $anime = new Anime(['current_episode' => 25, 'total_episodes' => 26, 'status' => Anime::STATUS_WATCHING]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->status === Anime::STATUS_COMPLETED
        ))->andReturn(true);

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('update')->once();

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(1, 1, 26);
    }

    public function test_it_never_moves_progress_backwards(): void
    {
        $anime = new Anime(['current_episode' => 10, 'total_episodes' => 26]);
        $anime->id = 1;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->andReturn($anime);
        $animes->shouldReceive('save')->once()->with(Mockery::on(
            fn (Anime $a) => $a->current_episode === 10
        ))->andReturn(true);

        $focusSessions = Mockery::mock(FocusSessionRepositoryInterface::class);
        $focusSessions->shouldReceive('update')->once();

        (new RegisterEpisodeWatchedUseCase($animes, $focusSessions))->execute(1, 1, 5);
    }
}