<?php

namespace App\Jobs;

use App\Exceptions\ShowcaseRefreshFailed;
use App\Services\AniListApiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

#[Queue('default')]
#[Tries(3)]
#[Backoff(60, 300)]
class RefreshShowcaseCovers implements ShouldQueue
{
    use Queueable;

    public function handle(AniListApiService $anilist): void
    {
        $covers = $anilist->refreshShowcaseCovers();

        if ($covers === []) {
            throw new ShowcaseRefreshFailed('AniList não retornou capas para a vitrine.');
        }
    }
}
