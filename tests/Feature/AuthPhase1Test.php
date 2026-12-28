<?php

namespace Tests\Feature;

use App\Models\Adherent;
use App\Models\JournalActivite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthPhase1Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin',
            'nom' => 'Admin',
            'email' => 'admin@test.fr',
            'role' => 'administrateur',
            'actif' => true,
            'doit_changer_mdp' => false,
            'mot_de_passe' => Hash::make('Admin1234'),
        ]);

        $this->biblio = User::create([
            'name' => 'Biblio',
            'nom' => 'Biblio',
            'email' => 'biblio@test.fr',
            'role' => 'bibliothecaire',
            'actif' => true,
            'doit_changer_mdp' => false,
            'mot_de_passe' => Hash::make('Biblio1234'),
        ]);

        $this->adherent = Adherent::create([
            'nom' => 'Dupont',
            'prenom' => 'Marie',
            'email' => 'adh@test.fr',
            'statut' => 'actif',
            'numero_adherent' => 'A00001',
            'mot_de_passe' => Hash::make('Adh1234'),
            'doit_changer_mdp' => false,
            'date_adhesion' => today(),
        ]);
    }

    /** F-AUTH : connexion personnel (administrateur) redirige vers le dashboard admin */
    public function test_personnel_can_login_and_is_redirected(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@test.fr',
            'password' => 'Admin1234',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($this->admin, 'personnel');
        $this->assertTrue($this->admin->fresh()->actif);
    }

    /** F-AUTH : connexion personnel (bibliothécaire) */
    public function test_bibliothecaire_can_login(): void
    {
        $response = $this->post('/login', [
            'email' => 'biblio@test.fr',
            'password' => 'Biblio1234',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/bibliothecaire/dashboard');
        $this->assertAuthenticatedAs($this->biblio, 'personnel');
    }

    /** F-AUTH : connexion adhérent redirige vers l'espace adhérent */
    public function test_adherent_can_login(): void
    {
        $response = $this->post('/login', [
            'email' => 'adh@test.fr',
            'password' => 'Adh1234',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/espace-adherent');
        $this->assertAuthenticatedAs($this->adherent, 'adherent');
    }

    /** F-AUTH-06 : mauvais identifiants -> 401, message générique, jamais le mot de passe */
    public function test_invalid_credentials_return_401_generic_message(): void
    {
        $response = $this->post('/login', [
            'email' => 'adh@test.fr',
            'password' => 'MauvaisMotDePasse',
        ]);

        $response->assertStatus(401);
        $response->assertSessionHas('errorMsg', 'Identifiants incorrects.');
        $this->assertFalse($response->getSession()->has('password'));
    }

    /** F-AUTH-06 : email inconnu -> 401, message générique */
    public function test_unknown_email_return_401_generic_message(): void
    {
        $response = $this->post('/login', [
            'email' => 'inconnu@test.fr',
            'password' => 'toutlefout',
        ]);

        $response->assertStatus(401);
        $response->assertSessionHas('errorMsg', 'Identifiants incorrects.');
    }

    /** SEC-04 : rate limiter 5 tentatives/min par email + IP -> HTTP 429 */
    public function test_login_rate_limiting_returns_429(): void
    {
        RateLimiter::clear('login:adh@test.fr:' . $this->app['request']->ip());

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'adh@test.fr',
                'password' => 'badpassword',
            ]);
        }

        $response = $this->post('/login', [
            'email' => 'adh@test.fr',
            'password' => 'badpassword',
        ]);

        $response->assertStatus(429);
    }

    /** SEC-05 : journalise la connexion (email dans details, jamais le mot de passe) */
    public function test_connexion_is_journaled_without_password(): void
    {
        $this->post('/login', [
            'email' => 'admin@test.fr',
            'password' => 'Admin1234',
        ]);

        $this->assertDatabaseHas('journal_activites', [
            'action' => 'connexion',
            'user_id' => $this->admin->id,
        ]);

        $journal = JournalActivite::where('action', 'connexion')
            ->where('user_id', $this->admin->id)
            ->latest()->first();

        $this->assertStringContainsString('admin@test.fr', $journal->details['email'] ?? '');
        $this->assertArrayNotHasKey('mot_de_passe', $journal->details);
        $this->assertArrayNotHasKey('password', $journal->details);
    }

    /** SEC-05 : journalise la connexion échouée avec l'email, sans le mot de passe */
    public function test_connexion_echouee_is_journaled_without_password(): void
    {
        $this->post('/login', [
            'email' => 'adh@test.fr',
            'password' => 'badpassword',
        ]);

        $this->assertDatabaseHas('journal_activites', [
            'action' => 'connexion_echouee',
        ]);

        $journal = JournalActivite::where('action', 'connexion_echouee')
            ->where('details->email', 'adh@test.fr')
            ->latest()->first();

        $this->assertNotNull($journal);
        $this->assertArrayNotHasKey('mot_de_passe', $journal->details);
        $this->assertArrayNotHasKey('password', $journal->details);
    }

    /** SEC-08 : un compte inactif est déconnecté (EnsureAccountIsActive) sur les routes protégées */
    public function test_inactive_account_is_rejected_on_protected_routes(): void
    {
        $this->actingAs($this->admin, 'personnel');

        $this->admin->update(['actif' => false]);

        $response = $this->get('/admin/dashboard');

        $response->assertStatus(403);
        $response->assertSessionHas('errorMsg', 'Votre compte est désactivé.');
        $this->assertGuest('personnel');
    }
}
