<?php

namespace App\Providers;

use App\Repositories\AniList\AniListAnimeApiRepository;
use App\Repositories\Contracts\AnimeApiRepositoryInterface;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\Repositories\Eloquent\EloquentAnimeRepository;
use App\Repositories\Eloquent\EloquentFocusSessionRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AnimeRepositoryInterface::class, EloquentAnimeRepository::class);
        $this->app->bind(FocusSessionRepositoryInterface::class, EloquentFocusSessionRepository::class);
        $this->app->bind(AnimeApiRepositoryInterface::class, AniListAnimeApiRepository::class);
    }
}
