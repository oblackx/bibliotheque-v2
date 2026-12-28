<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    /**
     * Routes autorisées même si le mot de passe doit être changé.
     *
     * @var array<string>
     */
    protected $allowedRoutes = [
        'password.change',
        'password.update',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->authenticatedUser();

        if (! $user || ! $user->doit_changer_mdp) {
            return $next($request);
        }

        // Autoriser la déconnexion et les routes de changement de mot de passe
        if ($request->route() && in_array($request->route()->named ? $request->route()->getName() : '', $this->allowedRoutes, true)) {
            return $next($request);
        }

        return redirect()->route('password.change')
            ->with('warning', 'Vous devez modifier votre mot de passe avant de continuer.');
    }

    protected function authenticatedUser()
    {
        if (Auth::guard('personnel')->check()) {
            return Auth::guard('personnel')->user();
        }
        if (Auth::guard('adherent')->check()) {
            return Auth::guard('adherent')->user();
        }

        return null;
    }
}
