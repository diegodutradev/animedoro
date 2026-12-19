<?php

namespace App\Providers;

use App\Http\Middleware\EnsureVerifiedForHomeActions;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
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
        // A raiz (`/`) é pública para convidados (landing/cadastro) e protegida
        // para usuários verificados; nas ações Livewire, só o usuário
        // autenticado e não verificado precisa ser barrado.
        Livewire::addPersistentMiddleware(EnsureVerifiedForHomeActions::class);

        // O listener de auditoria é descoberto automaticamente pelo Laravel
        // (app/Listeners); não registre o mesmo listener aqui de novo.

        // O layout autenticado compartilha a sessão ativa com o JS global para
        // a contagem regressiva aparecer no título da aba em qualquer página.
        View::composer('components.layout', function ($view): void {
            $view->with('activeFocusSession', Auth::check()
                ? app(FocusSessionRepositoryInterface::class)->findActive()
                : null);
        });
    }
}
