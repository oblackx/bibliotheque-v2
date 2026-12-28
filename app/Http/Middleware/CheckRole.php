<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $roles = $this->normalizeRoles($roles);
        $user = $this->authenticatedUser();

        if (! $user) {
            return redirect('/login')->with('errorMsg', 'Connexion requise.')->setStatusCode(403);
        }

        $userRole = $this->userRole($user);

        // Si aucun rôle requis, accès autorisé pour tout utilisateur connecté
        if (empty($roles)) {
            return $next($request);
        }

        // Contrôle strict selon la matrice des droits (SEC-10) -> HTTP 403
        if (! in_array($userRole, $roles, true)) {
            return response()->view('errors.403', [], 403);
        }

        return $next($request);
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

    protected function userRole($user): string
    {
        // Personnel : rôle stocké en base (administrateur / bibliothecaire)
        if (method_exists($user, 'estAdministrateur') && $user->estAdministrateur()) {
            return 'administrateur';
        }
        if (method_exists($user, 'estBibliothecaire') && $user->estBibliothecaire()) {
            return 'bibliothecaire';
        }
        // Adhérent
        return 'adherent';
    }

    /**
     * Aplatit les rôles passés (paramètres séparés par des virgules ou plusieurs arguments).
     *
     * @return array<int, string>
     */
    protected function normalizeRoles(array $roles): array
    {
        $out = [];
        foreach ($roles as $role) {
            foreach (explode(',', $role) as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $out[] = $part;
                }
            }
        }
        return $out;
    }
}
