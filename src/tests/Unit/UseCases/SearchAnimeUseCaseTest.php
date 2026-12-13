<?php

namespace Tests\Unit\UseCases;

use App\Repositories\Contracts\AnimeApiRepositoryInterface;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\Anime\SearchAnimeUseCase;
use Mockery;
use Tests\TestCase;

class SearchAnimeUseCaseTest extends TestCase
{
    public function test_it_does_not_search_with_fewer_than_three_characters(): void
    {
        $animeApi = Mockery::mock(AnimeApiRepositoryInterface::class);
        $animeApi->shouldNotReceive('search');

        $results = (new SearchAnimeUseCase($animeApi, Mockery::mock(AnimeRepositoryInterface::class)))->execute('na');

        $this->assertSame([], $results);
    }

    public function test_it_marks_results_already_in_the_library(): void
    {
        $animeApi = Mockery::mock(AnimeApiRepositoryInterface::class);
        $animeApi->shouldReceive('search')->once()->with('naruto')->andReturn([
            ['mal_id' => 1, 'title' => 'Naruto'],
            ['mal_id' => 2, 'title' => 'Naruto Shippuden'],
        ]);

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('existingMalIds')->once()->with([1, 2])->andReturn([1]);

        $results = (new SearchAnimeUseCase($animeApi, $animes))->execute('naruto');

        $this->assertTrue($results[0]['already_added']);
        $this->assertFalse($results[1]['already_added']);
    }
}
