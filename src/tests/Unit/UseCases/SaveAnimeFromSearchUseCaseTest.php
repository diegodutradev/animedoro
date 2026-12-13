<?php

namespace Tests\Unit\UseCases;

use App\Exceptions\DomainRuleViolation;
use App\Models\Anime;
use App\Repositories\Contracts\AnimeApiRepositoryInterface;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\Anime\SaveAnimeFromSearchUseCase;
use Mockery;
use Tests\TestCase;

class SaveAnimeFromSearchUseCaseTest extends TestCase
{
    public function test_it_fetches_the_anime_from_the_api_and_saves_it_as_plan_to_watch(): void
    {
        $animeApi = Mockery::mock(AnimeApiRepositoryInterface::class);
        $animeApi->shouldReceive('findByMalId')->once()->with(1)->andReturn($this->apiAnime());

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('firstOrCreateByMalId')->once()->with(1, Mockery::on(
            fn (array $attrs) => $attrs['status'] === Anime::STATUS_PLAN_TO_WATCH
                && $attrs['title'] === 'Cowboy Bebop'
                && $attrs['total_episodes'] === 26
                && $attrs['score'] === 8.7
        ))->andReturn(new Anime($this->apiAnime()));

        $result = (new SaveAnimeFromSearchUseCase($animes, $animeApi))->execute(1);

        $this->assertSame('Cowboy Bebop', $result->title);
    }

    public function test_it_does_not_persist_anything_when_the_api_does_not_confirm_the_anime(): void
    {
        $animeApi = Mockery::mock(AnimeApiRepositoryInterface::class);
        $animeApi->shouldReceive('findByMalId')->once()->with(999)->andReturnNull();

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldNotReceive('firstOrCreateByMalId');

        $this->expectException(DomainRuleViolation::class);

        (new SaveAnimeFromSearchUseCase($animes, $animeApi))->execute(999);
    }

    public function test_it_rejects_api_data_for_a_different_mal_id(): void
    {
        $animeApi = Mockery::mock(AnimeApiRepositoryInterface::class);
        $animeApi->shouldReceive('findByMalId')->once()->with(1)->andReturn([
            ...$this->apiAnime(),
            'mal_id' => 2,
        ]);

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldNotReceive('firstOrCreateByMalId');

        $this->expectException(DomainRuleViolation::class);
        $this->expectExceptionMessage('Os dados do anime retornados pela busca são inválidos.');

        (new SaveAnimeFromSearchUseCase($animes, $animeApi))->execute(1);
    }

    public function test_it_rejects_api_data_without_a_valid_title(): void
    {
        $animeApi = Mockery::mock(AnimeApiRepositoryInterface::class);
        $animeApi->shouldReceive('findByMalId')->once()->with(1)->andReturn([
            ...$this->apiAnime(),
            'title' => '   ',
        ]);

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldNotReceive('firstOrCreateByMalId');

        $this->expectException(DomainRuleViolation::class);
        $this->expectExceptionMessage('O anime retornado pela busca não possui um título válido.');

        (new SaveAnimeFromSearchUseCase($animes, $animeApi))->execute(1);
    }

    public function test_it_normalizes_untrusted_api_fields_before_persisting(): void
    {
        $animeApi = Mockery::mock(AnimeApiRepositoryInterface::class);
        $animeApi->shouldReceive('findByMalId')->once()->with(1)->andReturn([
            ...$this->apiAnime(),
            'title' => '  Cowboy Bebop  ',
            'image_url' => 'javascript:alert(1)',
            'total_episodes' => 'not-a-number',
            'score' => 100,
        ]);

        $animes = Mockery::mock(AnimeRepositoryInterface::class);
        $animes->shouldReceive('firstOrCreateByMalId')->once()->with(1, Mockery::on(
            fn (array $attrs) => $attrs['title'] === 'Cowboy Bebop'
                && $attrs['image_url'] === null
                && $attrs['total_episodes'] === null
                && $attrs['score'] === 9.99
        ))->andReturn(new Anime($this->apiAnime()));

        (new SaveAnimeFromSearchUseCase($animes, $animeApi))->execute(1);
    }

    /**
     * @return array<string, mixed>
     */
    private function apiAnime(): array
    {
        return [
            'mal_id' => 1,
            'title' => 'Cowboy Bebop',
            'title_english' => 'Cowboy Bebop',
            'image_url' => 'https://example.com/cb.jpg',
            'total_episodes' => 26,
            'synopsis' => 'Bounty hunters in space.',
            'score' => 8.7,
            'studio' => 'Sunrise',
            'release_date' => '03/04/1998',
        ];
    }
}
