<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompteActif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->actif) {
            $user->currentAccessToken()?->delete();

            return response()->json([
                'message' => 'Compte désactivé.',
                'code' => 'COMPTE_DESACTIVE',
            ], 403);
        }

        return $next($request);
    }
}
