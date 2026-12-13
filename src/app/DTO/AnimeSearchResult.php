<?php

namespace App\DTO;

use App\Exceptions\DomainRuleViolation;
use Illuminate\Support\Str;

/**
 * Dados de anime já validados/normalizados a partir da API externa.
 *
 * O fluxo de persistência nunca usa o array público do Livewire: ele é
 * reconstruído aqui a partir de uma nova consulta por `mal_id`.
 */
final readonly class AnimeSearchResult
{
    private function __construct(
        public int $malId,
        public string $title,
        public ?string $titleEnglish,
        public ?string $imageUrl,
        public ?int $totalEpisodes,
        public ?string $synopsis,
        public ?float $score,
        public ?string $studio,
        public ?string $releaseDate,
    ) {}

    public static function fromApi(array $data, int $expectedMalId): self
    {
        $malId = filter_var($data['mal_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($malId === false || $malId !== $expectedMalId) {
            throw new DomainRuleViolation('Os dados do anime retornados pela busca são inválidos.');
        }

        $title = self::requiredString($data['title'] ?? null, 255);

        if ($title === null) {
            throw new DomainRuleViolation('O anime retornado pela busca não possui um título válido.');
        }

        return new self(
            malId: $malId,
            title: $title,
            titleEnglish: self::nullableString($data['title_english'] ?? null, 255),
            imageUrl: self::validImageUrl($data['image_url'] ?? null),
            totalEpisodes: self::nullablePositiveInt($data['total_episodes'] ?? null),
            synopsis: self::nullableString($data['synopsis'] ?? null, 10000),
            score: self::normalizeScore($data['score'] ?? null),
            studio: self::nullableString($data['studio'] ?? null, 255),
            releaseDate: self::nullableString($data['release_date'] ?? null, 255),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceAttributes(): array
    {
        return [
            'title' => $this->title,
            'title_english' => $this->titleEnglish,
            'image_url' => $this->imageUrl,
            'total_episodes' => $this->totalEpisodes,
            'synopsis' => $this->synopsis,
            'score' => $this->score,
            'studio' => $this->studio,
            'release_date' => $this->releaseDate,
        ];
    }

    private static function requiredString(mixed $value, int $maxLength): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return Str::limit($value, $maxLength, '');
    }

    private static function nullableString(mixed $value, int $maxLength): ?string
    {
        return self::requiredString($value, $maxLength);
    }

    private static function nullablePositiveInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return $value === false ? null : $value;
    }

    private static function normalizeScore(mixed $value): ?float
    {
        if (! is_int($value) && ! is_float($value) && ! (is_string($value) && is_numeric($value))) {
            return null;
        }

        $score = (float) $value;

        if (! is_finite($score)) {
            return null;
        }

        // A coluna é decimal(3,2): o valor máximo representável é 9.99.
        return round(min(9.99, max(0.0, $score)), 2);
    }

    private static function validImageUrl(mixed $value): ?string
    {
        $url = self::nullableString($value, 255);

        if ($url === null || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $url : null;
    }
}
