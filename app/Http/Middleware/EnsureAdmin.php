<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fase 4: solo usuarios con role admin entran al panel /admin.
 * Invitados → login (middleware auth previo); clientes autenticados → 403.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Esta sección es solo para administradores.');

        return $next($request);
    }
}
