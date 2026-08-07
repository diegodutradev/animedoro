<?php

namespace Tests\Unit\UseCases;

use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\Anime\SaveAnimeFromSearchUseCase;
use Mockery;
use Tests\TestCase;

class SaveAnimeFromSearchUseCaseTest extends TestCase
{
    public function test_it_saves_the_anime_as_plan_to_watch(): void
    {
        $animeData = [
            'mal_id' => 1, 'title' => 'Cowboy Bebop', 'title_english' => 'Cowboy Bebop',
            'image_url' => 'x', 'total_episodes' => 26, 'synopsis' => 'x', 'score' => 8.7,
            'studio' => 'Sunrise', 'release_date' => '03/04/1998',
        ];

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('firstOrCreateByMalId')->once()->with(1, Mockery::on(
            fn (array $attrs) => $attrs['status'] === Anime::STATUS_PLAN_TO_WATCH && $attrs['title'] === 'Cowboy Bebop'
        ))->andReturn(new Anime($animeData));

        $result = (new SaveAnimeFromSearchUseCase($animes))->execute($animeData);

        $this->assertSame('Cowboy Bebop', $result->title);
    }
}