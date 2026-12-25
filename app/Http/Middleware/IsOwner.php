<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()?->is_owner) {
            abort(403, 'Accès réservé au propriétaire.');
        }

        return $next($request);
    }
}