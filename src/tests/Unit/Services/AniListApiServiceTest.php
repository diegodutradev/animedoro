<?php

namespace Tests\Unit\Services;

use App\Services\AniListApiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AniListApiServiceTest extends TestCase
{
    public function test_search_anime_returns_mapped_results_on_success(): void
    {
        Http::fake([
            'graphql.anilist.co*' => Http::response([
                'data' => [
                    'Page' => [
                        'media' => [
                            [
                                'idMal' => 1,
                                'title' => ['romaji' => 'Cowboy Bebop', 'english' => 'Cowboy Bebop'],
                                'coverImage' => ['extraLarge' => 'https://example.com/cb.jpg'],
                                'episodes' => 26,
                                'averageScore' => 87,
                                'description' => 'Bounty hunters in space.',
                                'status' => 'FINISHED',
                                'startDate' => ['year' => 1998, 'month' => 4, 'day' => 3],
                                'studios' => ['nodes' => [['name' => 'Sunrise']]],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $results = app(AniListApiService::class)->searchAnime('Cowboy Bebop');

        $this->assertCount(1, $results);
        $this->assertSame('Cowboy Bebop', $results[0]['title']);
        $this->assertSame(26, $results[0]['total_episodes']);
        $this->assertSame('Sunrise', $results[0]['studio']);
        $this->assertSame('03/04/1998', $results[0]['release_date']);
        $this->assertSame(8.7, $results[0]['score']);
    }

    public function test_search_anime_filters_out_results_without_a_mal_id(): void
    {
        // Sem idMal, não tem como salvar localmente depois — precisa ficar de fora.
        Http::fake([
            'graphql.anilist.co*' => Http::response([
                'data' => ['Page' => ['media' => [
                    ['idMal' => null, 'title' => ['romaji' => 'Sem MAL'], 'coverImage' => [], 'episodes' => null],
                ]]],
            ], 200),
        ]);

        $results = app(AniListApiService::class)->searchAnime('teste');

        $this->assertSame([], $results);
    }

    public function test_search_anime_returns_empty_array_on_failure(): void
    {
        Http::fake([
            'graphql.anilist.co*' => Http::response(['errors' => [['message' => 'Internal Server Error']]], 500),
        ]);

        $results = app(AniListApiService::class)->searchAnime('naruto');

        $this->assertSame([], $results);
    }

    public function test_search_anime_returns_empty_array_on_connection_failure(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Could not resolve host.');
        });

        $results = app(AniListApiService::class)->searchAnime('one piece');

        $this->assertSame([], $results);
    }

    public function test_showcase_covers_returns_cached_mapped_covers(): void
    {
        Http::fake([
            'graphql.anilist.co*' => Http::response([
                'data' => [
                    'Page' => [
                        'media' => [
                            [
                                'id' => 1,
                                'title' => ['english' => 'Cowboy Bebop', 'romaji' => 'Cowboy Bebop'],
                                'coverImage' => [
                                    'large' => 'https://example.com/cb.jpg',
                                    'extraLarge' => 'https://example.com/cb-xl.jpg',
                                ],
                            ],
                            [
                                'id' => 2,
                                'title' => ['romaji' => 'Sem título em inglês'],
                                'coverImage' => ['large' => 'http://example.com/insecure.jpg'],
                            ],
                            [
                                'id' => 3,
                                'title' => ['romaji' => 'Sem capa'],
                                'coverImage' => [],
                            ],
                            [
                                'id' => 4,
                                'title' => [],
                                'coverImage' => ['large' => 'https://example.com/4.jpg'],
                            ],
                            [
                                'id' => 5,
                                'title' => ['english' => 'Frieren'],
                                'coverImage' => ['extraLarge' => 'https://example.com/frieren-xl.jpg'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(AniListApiService::class);

        $covers = $service->showcaseCovers();
        $limited = $service->showcaseCovers(1);

        $this->assertSame([
            ['title' => 'Cowboy Bebop', 'image_url' => 'https://example.com/cb.jpg'],
            ['title' => 'Frieren', 'image_url' => 'https://example.com/frieren-xl.jpg'],
        ], $covers);
        $this->assertSame([$covers[0]], $limited);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://graphql.anilist.co'
            && str_contains($request['query'], 'POPULARITY_DESC')
            && $request['variables'] === ['perPage' => 30]);
    }

    public function test_showcase_covers_caches_failure_to_avoid_hammering_anilist(): void
    {
        Http::fake([
            'graphql.anilist.co*' => Http::response(['errors' => [['message' => 'Internal Server Error']]], 500),
        ]);

        $service = app(AniListApiService::class);

        $this->assertSame([], $service->showcaseCovers());
        $this->assertSame([], $service->showcaseCovers());

        Http::assertSentCount(1);
    }

    public function test_showcase_covers_returns_empty_array_on_connection_failure(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Could not resolve host.');
        });

        $results = app(AniListApiService::class)->showcaseCovers();

        $this->assertSame([], $results);
    }
}
