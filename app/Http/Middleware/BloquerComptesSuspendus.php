<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un compte suspendu est déconnecté dès sa prochaine requête, même si sa session est encore valide.
 */
class BloquerComptesSuspendus
{
    public function handle(Request $request, Closure $next): Response
    {
        $utilisateur = $request->user();

        if ($utilisateur && $utilisateur->statut === 'suspendu') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors([
                'email' => 'Ce compte est suspendu. Contactez l\'administration.',
            ]);
        }

        return $next($request);
    }
}
