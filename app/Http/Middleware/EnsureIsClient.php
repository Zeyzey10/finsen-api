<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Réserve la route aux clients dont le compte est actif. */
class EnsureIsClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $client = $request->user()?->client;

        if (! $client) {
            return response()->json(['message' => 'Réservé aux clients.'], 403);
        }
        if (! $client->estActif()) {
            return response()->json(['message' => 'Votre compte est suspendu. Contactez le support.'], 403);
        }

        return $next($request);
    }
}
