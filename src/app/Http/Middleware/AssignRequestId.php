<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Correlaciona todas as linhas de log de uma requisição e devolve o mesmo
 * identificador ao cliente/proxy no header X-Request-Id.
 */
class AssignRequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->requestId($request);

        Log::withContext(['request_id' => $requestId]);

        $response = $next($request);

        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }

    private function requestId(Request $request): string
    {
        $candidate = (string) $request->headers->get('X-Request-Id', '');

        // Aceita apenas IDs simples e curtos vindos de proxy/cliente para não
        // permitir injeção de header nem volumes arbitrários de log.
        if (preg_match('/^[A-Za-z0-9._-]{8,64}$/', $candidate) === 1) {
            return $candidate;
        }

        return (string) Str::uuid();
    }
}
