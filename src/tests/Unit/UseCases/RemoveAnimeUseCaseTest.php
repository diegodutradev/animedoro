<?php

namespace Tests\Unit\UseCases;

use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\Anime\RemoveAnimeUseCase;
use Mockery;
use Tests\TestCase;

class RemoveAnimeUseCaseTest extends TestCase
{
    public function test_it_delegates_deletion_to_the_repository(): void
    {
        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('delete')->once()->with(7);

        (new RemoveAnimeUseCase($animes))->execute(7);
    }
}
