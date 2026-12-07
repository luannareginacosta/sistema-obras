<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsMaster
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->VTipoUser === 'A', 403, 'Acesso restrito a usuarios master.');

        return $next($request);
    }
}
