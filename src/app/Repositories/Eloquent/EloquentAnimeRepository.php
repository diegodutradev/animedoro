<?php

namespace App\Repositories\Eloquent;

use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class EloquentAnimeRepository implements AnimeRepositoryInterface
{
    public function find(int $id): ?Anime
    {
        return Anime::where('user_id', Auth::id())->find($id);
    }

    public function findForUpdate(int $id): ?Anime
    {
        return Anime::where('user_id', Auth::id())->lockForUpdate()->find($id);
    }

    public function findByMalId(int $malId): ?Anime
    {
        return Anime::where('user_id', Auth::id())->where('mal_id', $malId)->first();
    }

    public function paginate(?string $statusFilter = null, int $perPage = 6): LengthAwarePaginator
    {
        return Anime::where('user_id', Auth::id())
            ->when($statusFilter, fn ($query) => $query->where('status', $statusFilter))
            ->orderByRaw("FIELD(status, 'watching', 'plan_to_watch', 'completed', 'dropped')")
            ->orderBy('title')
            ->paginate($perPage);
    }

    public function availableToWatch(): Collection
    {
        return Anime::where('user_id', Auth::id())
            ->whereIn('status', [Anime::STATUS_WATCHING, Anime::STATUS_PLAN_TO_WATCH])
            ->orderByRaw("FIELD(status, 'watching', 'plan_to_watch')")
            ->orderBy('title')
            ->get();
    }

    public function create(array $data): Anime
    {
        return Anime::create([...$data, 'user_id' => Auth::id()]);
    }

    public function save(Anime $anime): bool
    {
        return $anime->save();
    }

    public function firstOrCreateByMalId(int $malId, array $attributes): Anime
    {
        $userId = Auth::id();

        $anime = Anime::withTrashed()
            ->where('user_id', $userId)
            ->where('mal_id', $malId)
            ->first();

        if ($anime) {
            return $this->restoreIfTrashed($anime);
        }

        // Se duas requisições passarem pelo primeiro SELECT ao mesmo tempo,
        // o índice único (user_id, mal_id) decide a corrida e o createOrFirst
        // devolve a linha vencedora em vez de estourar uma exceção.
        $anime = Anime::withTrashed()->createOrFirst(
            ['user_id' => $userId, 'mal_id' => $malId],
            $attributes,
        );

        return $this->restoreIfTrashed($anime);
    }

    private function restoreIfTrashed(Anime $anime): Anime
    {
        if ($anime->trashed()) {
            $anime->restore();
        }

        return $anime;
    }

    public function completedCount(): int
    {
        // Animes removidos não continuam contando como concluídos no dashboard.
        return Anime::where('user_id', Auth::id())->where('status', Anime::STATUS_COMPLETED)->count();
    }

    public function existingMalIds(array $malIds): array
    {
        return Anime::where('user_id', Auth::id())->whereIn('mal_id', $malIds)->pluck('mal_id')->all();
    }

    public function delete(int $id): void
    {
        Anime::where('user_id', Auth::id())->where('id', $id)->delete();
    }

    public function hasAny(): bool
    {
        return Anime::where('user_id', Auth::id())->exists();
    }
}
