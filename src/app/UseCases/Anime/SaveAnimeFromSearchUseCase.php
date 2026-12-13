<?php

namespace App\UseCases\Anime;

use App\DTO\AnimeSearchResult;
use App\Exceptions\DomainRuleViolation;
use App\Models\Anime;
use App\Repositories\Contracts\AnimeApiRepositoryInterface;
use App\Repositories\Contracts\AnimeRepositoryInterface;

class SaveAnimeFromSearchUseCase
{
    public function __construct(
        private readonly AnimeRepositoryInterface $animes,
        private readonly AnimeApiRepositoryInterface $animeApi,
    ) {}

    public function execute(int $malId): Anime
    {
        // O cliente só informa o mal_id. Os dados persistidos vêm sempre de uma
        // nova consulta ao servidor, nunca do array de resultados do Livewire.
        $data = $this->animeApi->findByMalId($malId);

        if ($data === null) {
            throw new DomainRuleViolation(
                'Não foi possível confirmar este anime na base de dados. Tente novamente.'
            );
        }

        $result = AnimeSearchResult::fromApi($data, $malId);

        return $this->animes->firstOrCreateByMalId($malId, [
            ...$result->toPersistenceAttributes(),
            'status' => Anime::STATUS_PLAN_TO_WATCH,
        ]);
    }
}
