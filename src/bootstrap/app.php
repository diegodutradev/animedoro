<?php

use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // A aplicação nunca publica a porta do PHP-FPM; quem fala com ela é o
        // Nginx/Caddy na rede interna do Docker. Confiar nas faixas privadas
        // preserva o IP real do cliente para rate limiting sem aceitar
        // X-Forwarded-* forjado da internet.
        $middleware->trustProxies(at: [
            '127.0.0.1',
            '::1',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
        ]);

        $middleware->web(append: [
            SecurityHeaders::class,
            AssignRequestId::class,
            // Guarda o hash da senha na sessão. Quando a senha muda no perfil,
            // `logoutOtherDevices` invalida as outras sessões no próximo
            // request de cada uma, mantendo a sessão atual autenticada.
            AuthenticateSession::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
