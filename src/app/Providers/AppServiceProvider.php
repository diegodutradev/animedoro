<?php

namespace App\Providers;

use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // A rota /livewire/update usa apenas o middleware `web`. Sem isso, o
        // `verified` das rotas originais não é reaplicado nas ações Livewire.
        Livewire::addPersistentMiddleware(EnsureEmailIsVerified::class);
    }
}
