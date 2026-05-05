<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureParticipantIsAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth('participant')->check()) {
            return redirect()->route('participant.login');
        }

        return $next($request);
    }
}
