<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class JikanApiService
{
    protected string $baseUrl = 'https://api.jikan.moe/v4';

    public function searchAnime(string $query, int $limit = 10): array
    {
        $query = trim($query);

        if ($query === '') {
            return [];
        }

        $cacheKey = 'jikan:search:' . md5($query . $limit);

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $response = Http::baseUrl($this->baseUrl)
                ->timeout(10)
                ->retry(2, 500, throw: false)
                ->get('/anime', [
                    'q' => $query,
                    'limit' => $limit,
                    'sfw' => true,
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Jikan API: falha de conexão ao buscar animes.', [
                'query' => $query,
                'message' => $e->getMessage(),
            ]);

            return [];
        }

        if ($response->failed()) {
            Log::warning('Jikan API: falha ao buscar animes.', [
                'query' => $query,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [];
        }

        $results = collect($response->json('data', []))
            ->map(fn (array $anime) => $this->mapAnime($anime))
            ->all();

        Cache::put($cacheKey, $results, now()->addMinutes(10));

        return $results;
    }

    public function getAnimeById(int $malId): ?array
    {
        $cacheKey = "jikan:anime:{$malId}";

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $response = Http::baseUrl($this->baseUrl)
                ->timeout(10)
                ->retry(2, 500, throw: false)
                ->get("/anime/{$malId}");
        } catch (ConnectionException $e) {
            Log::warning('Jikan API: falha de conexão ao buscar anime por ID.', [
                'mal_id' => $malId,
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        if ($response->failed()) {
            Log::warning('Jikan API: falha ao buscar anime por ID.', [
                'mal_id' => $malId,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        }

        $data = $response->json('data');

        if (! $data) {
            return null;
        }

        $mapped = $this->mapAnime($data);
        Cache::put($cacheKey, $mapped, now()->addMinutes(30));

        return $mapped;
    }

    protected function mapAnime(array $anime): array
    {
        return [
            'mal_id' => $anime['mal_id'] ?? null,
            'title' => $anime['title'] ?? '',
            'title_english' => $anime['title_english'] ?? null,
            'image_url' => $anime['images']['jpg']['large_image_url']
                ?? $anime['images']['jpg']['image_url']
                ?? null,
            'total_episodes' => $anime['episodes'] ?? null,
            'synopsis' => $anime['synopsis'] ?? null,
            'score' => $anime['score'] ?? null,
            'airing_status' => $anime['status'] ?? null,
        ];
    }
}