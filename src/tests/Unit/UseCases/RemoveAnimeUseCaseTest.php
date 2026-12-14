<?php

namespace Tests\Unit\UseCases;

use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\Anime\RemoveAnimeUseCase;
use Mockery;
use Tests\TestCase;

class RemoveAnimeUseCaseTest extends TestCase
{
    public function test_it_delegates_deletion_to_the_repository(): void
    {
        $anime = new Anime(['title' => 'Cowboy Bebop']);
        $anime->id = 7;

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('find')->once()->with(7)->andReturn($anime);
        $animes->shouldReceive('delete')->once()->with(7);

        (new RemoveAnimeUseCase($animes))->execute(7);
    }
}
