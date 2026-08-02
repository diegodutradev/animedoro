<?php

namespace App\Repositories\Eloquent;

use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentAnimeRepository implements AnimeRepositoryInterface
{
    public function find(int $id): ?Anime
    {
        return Anime::find($id);
    }

    public function findByMalId(int $malId): ?Anime
    {
        return Anime::where('mal_id', $malId)->first();
    }

    public function all(): Collection
    {
        return Anime::orderByRaw("FIELD(status, 'watching', 'plan_to_watch', 'completed', 'dropped')")
            ->orderBy('title')
            ->get();
    }

    public function watching(): Collection
    {
        return Anime::where('status', Anime::STATUS_WATCHING)->orderBy('title')->get();
    }

    public function create(array $data): Anime
    {
        return Anime::create($data);
    }

    public function save(Anime $anime): bool
    {
        return $anime->save();
    }

    public function updateStatus(int $id, string $status): void
    {
        Anime::where('id', $id)->update(['status' => $status]);
    }

    public function firstOrCreateByMalId(int $malId, array $attributes): Anime
    {
        $anime = Anime::withTrashed()->where('mal_id', $malId)->first();

        if ($anime) {
            if ($anime->trashed()) {
                $anime->restore();
            }

            return $anime;
        }

        return Anime::create(array_merge($attributes, ['mal_id' => $malId]));
    }

    public function completedCount(): int
    {
        // withTrashed: um anime concluído removido depois continua contando
        // como conquista — remover da lista não deve apagar essa métrica.
        return Anime::withTrashed()->where('status', Anime::STATUS_COMPLETED)->count();
    }

    public function existingMalIds(array $malIds): array
    {
        return Anime::whereIn('mal_id', $malIds)->pluck('mal_id')->all();
    }

    public function delete(int $id): void
    {
        Anime::where('id', $id)->delete();
    }
}