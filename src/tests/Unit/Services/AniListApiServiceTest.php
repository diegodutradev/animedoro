<?php

namespace Tests\Unit\Services;

use App\Services\AniListApiService;
use Illuminate\Http\Client\ConnectionException;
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
}
