<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lleva las cuentas sin aprobar a la página que explica la espera,
 * en lugar del error 403 del panel.
 */
class RedirigirCuentaPendiente
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->estaAprobado()) {
            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}
