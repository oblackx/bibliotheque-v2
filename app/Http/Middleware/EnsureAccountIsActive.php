<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        // Vérifie le compte du personnel (garde personnel)
        if (Auth::guard('personnel')->check()) {
            $user = Auth::guard('personnel')->user();
            if (! $user->actif) {
                Auth::guard('personnel')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect('/login')->with('errorMsg', 'Votre compte est désactivé.')->setStatusCode(403);
            }
        }

        // Vérifie le compte de l'adhérent (garde adherent)
        if (Auth::guard('adherent')->check()) {
            $adherent = Auth::guard('adherent')->user();
            if (! $adherent->estActif()) {
                Auth::guard('adherent')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect('/login')->with('errorMsg', 'Votre compte adhérent est désactivé.')->setStatusCode(403);
            }
        }

        return $next($request);
    }
}
