<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A raiz atende convidados (landing) e usuários verificados (timer). Nas
 * ações Livewire essa mesma rota precisa barrar apenas usuários autenticados
 * que ainda não confirmaram o e-mail, sem bloquear o cadastro/vitrine guest.
 */
class EnsureVerifiedForHomeActions
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            if ($request->expectsJson()) {
                abort(403, 'Your email address is not verified.');
            }

            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
