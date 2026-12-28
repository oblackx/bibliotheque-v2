<?php

namespace App\Http\Controllers;

use App\Models\JournalActivite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    // Nombre maximal de tentatives de connexion par minute (email + IP)
    const LOGIN_MAX_ATTEMPTS = 5;
    const LOGIN_RATE_LIMIT_KEY_PREFIX = 'login:';

    // Ouvrir la page de connexion
    public function create()
    {
        return view('auth.login');
    }

    // Se connecter (garde personnel, puis adherent)
    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $email = $credentials['email'];
        $ip = $request->ip();
        $key = static::LOGIN_RATE_LIMIT_KEY_PREFIX . $email . ':' . $ip;

        // Rate limiter : 5 tentatives par minute par email + IP (SEC-04)
        if (RateLimiter::tooManyAttempts($key, static::LOGIN_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);
            $this->journaliser($email, null, null, 'connexion_echouee', $ip, [
                'motif' => 'trop_de_tentatives',
                'retry_after' => $seconds,
            ]);

            return redirect()->back()
                ->withInput($request->only('email'))
                ->with('errorMsg', "Trop de tentatives de connexion. Réessayez dans {$seconds} secondes.")
                ->setStatusCode(429);
        }

        // Chaque tentative est comptabilisée (réussie ou échouée)
        RateLimiter::hit($key);

        $authenticated = false;
        $guard = null;
        $user = null;

        // Connexion unique : tente le garde personnel, puis le garde adherent
        if (Auth::guard('personnel')->attempt($credentials)) {
            $authenticated = true;
            $guard = 'personnel';
            $user = Auth::guard('personnel')->user();
        } elseif (Auth::guard('adherent')->attempt($credentials)) {
            $authenticated = true;
            $guard = 'adherent';
            $user = Auth::guard('adherent')->user();
        }

        // Échec : message générique, jamais de détail sur le mot de passe (F-AUTH-06)
        if (! $authenticated) {
            $this->journaliser($email, null, null, 'connexion_echouee', $ip, ['email' => $email]);

            return redirect()->back()
                ->withInput($request->only('email'))
                ->with('errorMsg', 'Identifiants incorrects.')
                ->setStatusCode(401);
        }

        // Succès : efface le compteur, régénère l'ID de session (SEC-01)
        RateLimiter::clear($key);
        $request->session()->regenerate();

        $this->journaliser($email, $guard === 'personnel' ? $user->id : null,
            $guard === 'adherent' ? $user->id : null, 'connexion', $ip, [
                'email' => $email,
                'guard' => $guard,
            ]);

        // Si mot de passe à changer : forcer la page dédiée
        if ($user->doit_changer_mdp) {
            return redirect()->route('password.change')
                ->with('warning', 'Vous devez modifier votre mot de passe avant de continuer.');
        }

        // Redirection selon le rôle
        if ($guard === 'adherent') {
            return redirect()->route('espace.adherent')
                ->with('successMsg', 'Bienvenue !');
        }

        if ($user->estAdministrateur()) {
            return redirect()->route('admin.dashboard')->with('successMsg', 'Bienvenue !');
        }

        return redirect()->route('bibliothecaire.dashboard')->with('successMsg', 'Bienvenue !');
    }

    // Se déconnecter : invalidation + régénération CSRF (SEC-01)
    public function destroy(Request $request)
    {
        $guard = Auth::guard('personnel')->user() ? 'personnel' :
            (Auth::guard('adherent')->user() ? 'adherent' : null);

        $email = null;
        if ($guard) {
            $email = Auth::guard($guard)->user()->email;
            Auth::guard($guard)->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($email) {
            $this->journaliser($email, null, null, 'deconnexion', $request->ip(), []);
        }

        return redirect('/login');
    }

    // Journalise une tentative d'authentification (jamais de mot de passe dans details)
    protected function journaliser($email, ?int $userId, ?int $adherentId, string $action, string $ip, array $details = [])
    {
        try {
            JournalActivite::create([
                'user_id' => $userId,
                'adherent_id' => $adherentId,
                'action' => $action,
                'table_cible' => 'users/adherents',
                'cible_id' => $userId ?: $adherentId,
                'details' => array_merge(['email' => $email], $details),
                'adresse_ip' => $ip,
            ]);
        } catch (\Throwable $e) {
            // Le journal ne doit jamais bloquer l'authentification
        }
    }
}
