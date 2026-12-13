<?php

namespace Tests\Unit\Services;

use App\Services\JikanApiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class JikanApiServiceTest extends TestCase
{
    public function test_search_anime_returns_mapped_results_on_success(): void
    {
        Http::fake([
            'api.jikan.moe/*' => Http::response([
                'data' => [
                    [
                        'mal_id' => 1,
                        'title' => 'Cowboy Bebop',
                        'title_english' => 'Cowboy Bebop',
                        'images' => ['jpg' => ['large_image_url' => 'https://example.com/cb.jpg']],
                        'episodes' => 26,
                        'synopsis' => 'Bounty hunters in space.',
                        'score' => 8.75,
                        'status' => 'Finished Airing',
                    ],
                ],
            ], 200),
        ]);

        $results = app(JikanApiService::class)->searchAnime('Cowboy Bebop');

        $this->assertCount(1, $results);
        $this->assertSame('Cowboy Bebop', $results[0]['title']);
        $this->assertSame(26, $results[0]['total_episodes']);
    }

    public function test_search_anime_returns_empty_array_on_504(): void
    {
        // Reproduz exatamente o cenário real que você bateu com a Jikan.
        Http::fake([
            'api.jikan.moe/*' => Http::response([
                'status' => 504,
                'type' => 'BadResponseException',
                'message' => 'Jikan failed to connect to MyAnimeList.',
            ], 504),
        ]);

        $results = app(JikanApiService::class)->searchAnime('naruto');

        $this->assertSame([], $results);
    }

    public function test_search_anime_returns_empty_array_on_connection_failure(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Could not resolve host.');
        });

        $results = app(JikanApiService::class)->searchAnime('one piece');

        $this->assertSame([], $results);
    }

    public function test_search_anime_does_not_call_http_when_query_is_blank(): void
    {
        Http::fake();

        $results = app(JikanApiService::class)->searchAnime('   ');

        $this->assertSame([], $results);
        Http::assertNothingSent();
    }
}
