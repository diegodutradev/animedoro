<?php

use App\Jobs\RefreshShowcaseCovers;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Mantém o cache de capas da landing aquecido (o sucesso expira em 12h).
Schedule::job(new RefreshShowcaseCovers)
    ->everySixHours()
    ->withoutOverlapping();

// Limpa tokens de redefinição de senha expirados.
Schedule::command('auth:clear-resets')->everyFifteenMinutes();

// Remove jobs falhos antigos para a tabela failed_jobs não crescer sem limite.
Schedule::command('queue:prune-failed --hours=168')->daily();
