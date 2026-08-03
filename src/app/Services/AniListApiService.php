<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AniListApiService
{
    protected string $endpoint = 'https://graphql.anilist.co';

    protected string $searchQuery = <<<'GRAPHQL'
        query ($search: String, $perPage: Int) {
            Page(page: 1, perPage: $perPage) {
                media(search: $search, type: ANIME, sort: SEARCH_MATCH) {
                    idMal
                    title { romaji english }
                    coverImage { extraLarge large }
                    episodes
                    averageScore
                    description
                    status
                    startDate { year month day }
                    studios(isMain: true) { nodes { name } }
                }
            }
        }
        GRAPHQL;

    protected string $byIdQuery = <<<'GRAPHQL'
        query ($idMal: Int) {
            Media(idMal: $idMal, type: ANIME) {
                idMal
                title { romaji english }
                coverImage { extraLarge large }
                episodes
                averageScore
                description
                status
                startDate { year month day }
                studios(isMain: true) { nodes { name } }
            }
        }
        GRAPHQL;

    public function searchAnime(string $query, int $limit = 10): array
    {
        $query = trim($query);

        if ($query === '') {
            return [];
        }

        $cacheKey = 'anilist:search:' . md5($query . $limit);

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $response = Http::timeout(10)
                ->retry(2, 500, throw: false)
                ->post($this->endpoint, [
                    'query' => $this->searchQuery,
                    'variables' => ['search' => $query, 'perPage' => $limit],
                ]);
        } catch (ConnectionException $e) {
            Log::warning('AniList API: falha de conexão ao buscar animes.', [
                'query' => $query,
                'message' => $e->getMessage(),
            ]);

            return [];
        }

        if ($response->failed()) {
            Log::warning('AniList API: falha ao buscar animes.', [
                'query' => $query,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [];
        }

        $results = collect($response->json('data.Page.media', []))
            ->filter(fn (array $anime) => ! is_null($anime['idMal'] ?? null))
            ->map(fn (array $anime) => $this->mapAnime($anime))
            ->values()
            ->all();

        Cache::put($cacheKey, $results, now()->addMinutes(10));

        return $results;
    }

    public function getAnimeByMalId(int $malId): ?array
    {
        $cacheKey = "anilist:anime:{$malId}";

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $response = Http::timeout(10)
                ->retry(2, 500, throw: false)
                ->post($this->endpoint, [
                    'query' => $this->byIdQuery,
                    'variables' => ['idMal' => $malId],
                ]);
        } catch (ConnectionException $e) {
            Log::warning('AniList API: falha de conexão ao buscar anime por ID.', [
                'mal_id' => $malId,
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        if ($response->failed()) {
            Log::warning('AniList API: falha ao buscar anime por ID.', [
                'mal_id' => $malId,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        }

        $data = $response->json('data.Media');

        if (! $data || ! ($data['idMal'] ?? null)) {
            return null;
        }

        $mapped = $this->mapAnime($data);
        Cache::put($cacheKey, $mapped, now()->addMinutes(30));

        return $mapped;
    }

    protected function mapAnime(array $anime): array
    {
        return [
            'mal_id' => $anime['idMal'],
            'title' => $anime['title']['english'] ?? $anime['title']['romaji'] ?? '',
            'title_english' => $anime['title']['english'] ?? null,
            'image_url' => $anime['coverImage']['extraLarge'] ?? $anime['coverImage']['large'] ?? null,
            'total_episodes' => $anime['episodes'] ?? null,
            'synopsis' => isset($anime['description']) ? strip_tags($anime['description']) : null,
            'score' => isset($anime['averageScore']) ? round($anime['averageScore'] / 10, 2) : null,
            'airing_status' => $anime['status'] ?? null,
            'studio' => $anime['studios']['nodes'][0]['name'] ?? null,
            'release_date' => $this->formatReleaseDate($anime['startDate'] ?? null),
        ];
    }

    protected function formatReleaseDate(?array $date): ?string
    {
        if (! $date || ! ($date['year'] ?? null)) {
            return null;
        }

        if (($date['day'] ?? null) && ($date['month'] ?? null)) {
            return sprintf('%02d/%02d/%d', $date['day'], $date['month'], $date['year']);
        }

        if ($date['month'] ?? null) {
            return sprintf('%02d/%d', $date['month'], $date['year']);
        }

        return (string) $date['year'];
    }
}