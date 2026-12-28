<?php

namespace Tests\Feature;

use App\Models\Adherent;
use App\Models\Emprunt;
use App\Models\Exemplaire;
use App\Models\Livre;
use App\Models\Reservation;
use App\Models\Sanction;
use App\Models\User;
use App\Models\JournalActivite;
use App\Services\EmpruntService;
use App\Services\ReservationService;
use App\Services\SanctionService;
use App\Services\NotificationService;
use App\Exceptions\RegleMetierException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Database\Seeders\BibliothequeSeeder;
use Tests\TestCase;

/**
 * Phase 6 — Cas de conformité TC-01 à TC-27 (section 16 du cahier des charges).
 *
 * Couvre :
 *  - Règles métier : RM2, RM4, RM5, RM6, RM8/F-RES-03, RM9, RM10, RM11, RM12, RM13, RM14, RM16, RM17.
 *  - Sécurité : SEC-04, SEC-06, SEC-07, SEC-08, SEC-09, SEC-10, SEC-11, SEC-14, SEC-15, SEC-16, SEC-17, SEC-18, SEC-24.
 *  - Flux : F-ESP-03.
 *
 * Les règles métier sont testées via les services (Phase 3/4) ; les contrôles
 * d'accès et routes sont testés en HTTP (Feature).
 */
class Phase6ConformiteTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $bibliothecaire;
    protected $salma;
    protected $youssef;
    protected $omar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(BibliothequeSeeder::class);

        $this->admin = User::create([
            'name' => 'Admin', 'nom' => 'Admin', 'email' => 'admin@test.fr',
            'role' => 'administrateur', 'actif' => true,
            'doit_changer_mdp' => false, 'mot_de_passe' => Hash::make('Admin1234'),
        ]);
        $this->bibliothecaire = User::create([
            'name' => 'Biblio', 'nom' => 'Biblio', 'email' => 'biblio@test.fr',
            'role' => 'bibliothecaire', 'actif' => true,
            'doit_changer_mdp' => false, 'mot_de_passe' => Hash::make('Biblio1234'),
        ]);

        $this->youssef = Adherent::where('numero_adherent', 'ADH-001')->first();
        $this->salma = Adherent::where('numero_adherent', 'ADH-002')->first();
        $this->omar = Adherent::where('numero_adherent', 'ADH-003')->first();
    }

    /* ----------------------------------------------------------------
     *  RÈGLES MÉTIER
     * ---------------------------------------------------------------- */

    /** TC-01 / RM2 : un adhérent ne peut pas dépasser 3 emprunts simultanés. */
    public function test_tc01_rm2_max_trois_emprunts_simultanes(): void
    {
        $exemplaires = Exemplaire::where('statut', 'disponible')->take(4)->get();
        $this->assertCount(4, $exemplaires);

        foreach ($exemplaires->take(3) as $ex) {
            (new EmpruntService())->emprunterAuGuichet(
                $this->salma, $ex, $this->admin, true
            );
        }

        $this->assertEquals(3, $this->salma->fresh()->nbEmpruntsEnCours());

        $quatrieme = $exemplaires->get(3);
        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->emprunterAuGuichet(
            $this->salma, $quatrieme, $this->admin, true
        );
    }

    /** TC-02 / RM5 : un exemplaire déjà emprunté ne peut être prêté. */
    public function test_tc02_rm5_exemplaire_deja_emprunte_refuse(): void
    {
        $emprunte = Exemplaire::where('statut', 'emprunte')->first();
        $this->assertNotNull($emprunte);

        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->emprunterAuGuichet(
            $this->salma, $emprunte, $this->admin, true
        );
    }

    /** TC-03 / RM4 : la présence au guichet est obligatoire. */
    public function test_tc03_rm4_presence_guichet_obligatoire(): void
    {
        $dispo = Exemplaire::where('statut', 'disponible')->first();
        $this->assertNotNull($dispo);

        $msg = $this->captureMessage(fn () =>
            (new EmpruntService())->emprunterAuGuichet($this->youssef, $dispo, $this->admin, false)
        );
        $this->assertStringContainsString('RM4', $msg);
    }

    /** TC-04 / RM9 : retard de 1 à 7 jours → avertissement, pas d'exclusion. */
    public function test_tc04_rm9_retard_leger_avertissement_pas_exclusion(): void
    {
        $livre = Livre::first();
        $ex = Exemplaire::create([
            'code_barre' => 'EX-TC04', 'livre_id' => $livre->id,
            'etat' => 'bon', 'statut' => 'emprunte',
        ]);
        Emprunt::create([
            'adherent_id' => $this->youssef->id, 'exemplaire_id' => $ex->id,
            'type' => 'guichet', 'date_emprunt' => now()->subDays(20),
            'date_retour_prevue' => today()->subDays(5), // 5 jours de retard
            'nb_prolongations' => 0, 'statut' => 'en_cours', 'pret_par' => 1,
        ]);

        Artisan::call('biblio:detecter-retards');

        $this->assertDatabaseHas('sanctions', [
            'adherent_id' => $this->youssef->id, 'type' => 'avertissement', 'levee' => false,
        ]);
        $this->assertDatabaseMissing('sanctions', [
            'adherent_id' => $this->youssef->id, 'type' => 'exclusion',
        ]);
    }

    /** TC-05 / RM10 : retard de plus de 7 jours → exclusion de 15 jours. */
    public function test_tc05_rm10_retard_grave_exclusion_15j(): void
    {
        $livre = Livre::first();
        $ex = Exemplaire::create([
            'code_barre' => 'EX-TC05', 'livre_id' => $livre->id,
            'etat' => 'bon', 'statut' => 'emprunte',
        ]);
        Emprunt::create([
            'adherent_id' => $this->youssef->id, 'exemplaire_id' => $ex->id,
            'type' => 'guichet', 'date_emprunt' => now()->subDays(20),
            'date_retour_prevue' => today()->subDays(10), // 10 jours de retard
            'nb_prolongations' => 0, 'statut' => 'en_cours', 'pret_par' => 1,
        ]);

        Artisan::call('biblio:detecter-retards');

        $sanction = Sanction::where('adherent_id', $this->youssef->id)
            ->where('type', 'exclusion')->where('levee', false)->first();
        $this->assertNotNull($sanction);
        $this->assertEquals(today()->addDays(15), $sanction->date_fin);
    }

    /** TC-06 / RM6 : une première prolongation est autorisée. */
    public function test_tc06_rm6_premiere_prolongation_autorisee(): void
    {
        $livre = Livre::first();
        $ex = Exemplaire::create([
            'code_barre' => 'EX-TC06', 'livre_id' => $livre->id,
            'etat' => 'bon', 'statut' => 'emprunte',
        ]);
        $emprunt = Emprunt::create([
            'adherent_id' => $this->youssef->id, 'exemplaire_id' => $ex->id,
            'type' => 'guichet', 'date_emprunt' => now(),
            'date_retour_prevue' => now()->addDays(10),
            'nb_prolongations' => 0, 'statut' => 'en_cours', 'pret_par' => 1,
        ]);

        (new EmpruntService())->prolonger($emprunt, $this->admin);

        $this->assertEquals(1, $emprunt->fresh()->nb_prolongations);
    }

    /** TC-07 / RM8 & F-RES-03 : réservation notifiée expirée → expiree, suivant notifié. */
    public function test_tc07_rm8_fres03_expiration_reservation_suivant_notifie(): void
    {
        $livre = Livre::first();
        $ex = Exemplaire::create([
            'code_barre' => 'EX-TC07', 'livre_id' => $livre->id,
            'etat' => 'bon', 'statut' => 'reserve',
        ]);
        // Salma notifiée, expirée
        $resSalma = Reservation::create([
            'adherent_id' => $this->salma->id, 'livre_id' => $livre->id,
            'exemplaire_id' => $ex->id, 'date_reservation' => now()->subDays(2),
            'rang' => 1, 'statut' => 'notifiee', 'date_notification' => now()->subDays(2),
            'date_limite_retrait' => now()->subHours(1),
        ]);
        // Youssef suivant en attente
        $resYoussef = Reservation::create([
            'adherent_id' => $this->youssef->id, 'livre_id' => $livre->id,
            'exemplaire_id' => null, 'date_reservation' => now()->subDays(1),
            'rang' => 2, 'statut' => 'en_attente',
        ]);

        Artisan::call('biblio:expirer-reservations');

        $this->assertEquals('expiree', $resSalma->fresh()->statut);
        $this->assertEquals('notifiee', $resYoussef->fresh()->statut);
        $this->assertEquals($ex->id, $resYoussef->fresh()->exemplaire_id);
        $this->assertDatabaseHas('notifications', [
            'adherent_id' => $this->salma->id, 'type' => 'expiration',
        ]);
    }

    /** TC-08 / RM14 : un exemplaire perdu n'est pas remis en circulation. */
    public function test_tc08_rm14_exemplaire_perdu_pas_remis_en_circulation(): void
    {
        $livre = Livre::first();
        $ex = Exemplaire::create([
            'code_barre' => 'EX-TC08', 'livre_id' => $livre->id,
            'etat' => 'bon', 'statut' => 'emprunte',
        ]);
        $emprunt = Emprunt::create([
            'adherent_id' => $this->youssef->id, 'exemplaire_id' => $ex->id,
            'type' => 'guichet', 'date_emprunt' => now(),
            'date_retour_prevue' => now()->addDays(10),
            'nb_prolongations' => 0, 'statut' => 'en_cours', 'pret_par' => 1,
        ]);

        (new EmpruntService())->declarerPerte($emprunt, $this->admin);

        $this->assertEquals('perdu', $ex->fresh()->statut);
        $this->assertNotEquals('disponible', $ex->fresh()->statut);
    }

    /** TC-11 / RM6 : une seule prolongation autorisée (2ème refusée). */
    public function test_tc11_rm6_seule_une_prolongation_autorisee(): void
    {
        $livre = Livre::first();
        $ex = Exemplaire::create([
            'code_barre' => 'EX-TC11', 'livre_id' => $livre->id,
            'etat' => 'bon', 'statut' => 'emprunte',
        ]);
        $emprunt = Emprunt::create([
            'adherent_id' => $this->youssef->id, 'exemplaire_id' => $ex->id,
            'type' => 'guichet', 'date_emprunt' => now(),
            'date_retour_prevue' => now()->addDays(10),
            'nb_prolongations' => 1, // déjà à la limite
            'statut' => 'en_cours', 'pret_par' => 1,
        ]);

        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->prolonger($emprunt, $this->admin);
    }

    /** TC-12 / RM16 : un exemplaire réservé (notifié) pour un autre ne peut être prêté. */
    public function test_tc12_rm16_exemplaire_reserve_pour_autre_refuse(): void
    {
        $livre = Livre::first();
        $ex = Exemplaire::create([
            'code_barre' => 'EX-TC12', 'livre_id' => $livre->id,
            'etat' => 'bon', 'statut' => 'reserve',
        ]);
        Reservation::create([
            'adherent_id' => $this->salma->id, 'livre_id' => $livre->id,
            'exemplaire_id' => $ex->id, 'date_reservation' => now(),
            'rang' => 1, 'statut' => 'notifiee',
            'date_notification' => now(), 'date_limite_retrait' => now()->addDays(2),
        ]);

        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->emprunterAuGuichet(
            $this->youssef, $ex, $this->admin, true
        );
    }

    /** TC-13 / RM13 : un adhérent exclu ne peut pas emprunter. */
    public function test_tc13_rm13_adherent_exclu_ne_peut_emprunter(): void
    {
        $dispo = Exemplaire::where('statut', 'disponible')->first();
        $this->assertNotNull($dispo);
        $this->assertTrue($this->omar->estExclu());

        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->emprunterAuGuichet(
            $this->omar, $dispo, $this->admin, true
        );
    }

    /** TC-25 / RM11 : déclaration de perte → exclusion de l'adhérent. */
    public function test_tc25_rm11_perte_entraine_exclusion(): void
    {
        $livre = Livre::first();
        $ex = Exemplaire::create([
            'code_barre' => 'EX-TC25', 'livre_id' => $livre->id,
            'etat' => 'bon', 'statut' => 'emprunte',
        ]);
        $emprunt = Emprunt::create([
            'adherent_id' => $this->youssef->id, 'exemplaire_id' => $ex->id,
            'type' => 'guichet', 'date_emprunt' => now(),
            'date_retour_prevue' => now()->addDays(10),
            'nb_prolongations' => 0, 'statut' => 'en_cours', 'pret_par' => 1,
        ]);

        (new EmpruntService())->declarerPerte($emprunt, $this->admin);

        $this->assertDatabaseHas('sanctions', [
            'adherent_id' => $this->youssef->id, 'type' => 'exclusion', 'levee' => false,
        ]);
        $this->assertTrue($this->youssef->fresh()->estExclu());
    }

    /* ----------------------------------------------------------------
     *  SÉCURITÉ & ACCÈS
     * ---------------------------------------------------------------- */

    /** TC-09 / SEC-10 : bibliothécaire (non admin) ne peut pas accéder aux paramètres. */
    public function test_tc09_sec10_bibliothecaire_pas_acces_parametres(): void
    {
        $response = $this->actingAs($this->bibliothecaire, 'personnel')->get('/parametres');
        $response->assertStatus(403);
    }

    /** TC-10 / SEC-15 : les mots de passe sont stockés hachés, jamais en clair. */
    public function test_tc10_sec15_mot_de_passe_hache_jamais_en_clair(): void
    {
        $adh = Adherent::find($this->salma->id);
        $this->assertNotNull($adh->mot_de_passe);
        $this->assertTrue(Hash::check('Adh1234', $adh->mot_de_passe));
        $this->assertNotEquals('Adh1234', $adh->mot_de_passe);
    }

    /** TC-14 / SEC-09 : l'authentification échouée ne révèle pas l'existence de l'email. */
    public function test_tc14_sec09_echouee_message_genérique(): void
    {
        $known = $this->post('/login', ['email' => $this->salma->email, 'password' => 'wrong']);
        $unknown = $this->post('/login', ['email' => 'inconnu@test.fr', 'password' => 'wrong']);

        $known->assertStatus(401);
        $unknown->assertStatus(401);
        $known->assertSessionHas('errorMsg', 'Identifiants incorrects.');
        $unknown->assertSessionHas('errorMsg', 'Identifiants incorrects.');
    }

    /** TC-15 / SEC-11 : seule le propriétaire peut annuler sa propre réservation. */
    public function test_tc15_sec11_seul_proprietaire_annule_reservation(): void
    {
        $livre = Livre::first();
        $resYoussef = Reservation::create([
            'adherent_id' => $this->youssef->id, 'livre_id' => $livre->id,
            'exemplaire_id' => null, 'date_reservation' => now(),
            'rang' => 1, 'statut' => 'en_attente',
        ]);

        $msg = $this->captureMessage(fn () =>
            (new ReservationService())->annuler($resYoussef, $this->salma)
        );
        $this->assertStringContainsString('SEC-11', $msg);
    }

    /** TC-16 / SEC-10 : un adhérent ne peut pas accéder aux routes de gestion (403). */
    public function test_tc16_sec10_adherent_pas_acces_routes_gestion(): void
    {
        $response = $this->actingAs($this->salma, 'adherent')->get('/emprunts');
        $response->assertStatus(403);
    }

    /** TC-17 / SEC-18 : aucune mutation via GET (GET /emprunts ne crée rien). */
    public function test_tc17_sec18_zero_mutation_en_get(): void
    {
        $avant = Emprunt::count();
        $response = $this->actingAs($this->admin, 'personnel')->get('/emprunts');
        $response->assertStatus(200);
        $this->assertEquals($avant, Emprunt::count());
    }

    /** TC-18 / SEC-17 : le JS n'utilise jamais innerHTML sur des données externes. */
    public function test_tc18_sec17_js_pas_innerHTML(): void
    {
        $js = file_get_contents(public_path('js/espace-adherent.js'));
        $this->assertStringNotContainsString('innerHTML =', $js);
        $this->assertStringNotContainsString('.innerHTML', $js);
        $this->assertStringContainsString('textContent', $js);
    }

    /** TC-19 / SEC-04 : rate limiter 5 tentatives/min → HTTP 429. */
    public function test_tc19_sec04_rate_limiter_429(): void
    {
        $email = 'ratelimit@test.fr';
        $ip = $this->app['request']->ip();
        RateLimiter::clear('login:' . $email . ':' . $ip);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $email, 'password' => 'bad']);
        }

        $response = $this->post('/login', ['email' => $email, 'password' => 'bad']);
        $response->assertStatus(429);
    }

    /** TC-20 / SEC-14 : la levée de sanction exige un motif obligatoire. */
    public function test_tc20_sec14_motif_obligatoire_pour_lever(): void
    {
        $sanction = Sanction::create([
            'adherent_id' => $this->youssef->id, 'type' => 'exclusion',
            'date_debut' => today(), 'date_fin' => today()->addDays(10),
            'motif' => 'Test', 'levee' => false,
        ]);

        $msg = $this->captureMessage(fn () =>
            (new SanctionService())->lever($sanction, $this->admin, '')
        );
        $this->assertStringContainsString('obligatoire', $msg);
    }

    /** TC-21 / SEC-08 : compte inactif rejeté sur les routes protégées. */
    public function test_tc21_sec08_compte_inactif_rejete(): void
    {
        // /espace-adherent-legacy est protégé par ensure.account.active + check.role:adherent
        $response = $this->actingAs($this->omar, 'adherent')->get('/espace-adherent-legacy');
        $response->assertStatus(403);
        $response->assertSessionHas('errorMsg', 'Votre compte adhérent est désactivé.');
        $this->assertGuest('adherent');
    }

    /** TC-22 / SEC-06 : les formulaires de mutation incluent un jeton CSRF. */
    public function test_tc22_sec06_formulaire_inclut_jeton_csrf(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('_token');
    }

    /** TC-23 / RM17 : le journal est immuable (pas de modification ni suppression). */
    public function test_tc23_rm17_journal_immuable(): void
    {
        $journal = JournalActivite::create([
            'action' => 'pret', 'user_id' => $this->admin->id,
        ]);
        $id = $journal->id;

        $this->assertFalse($journal->delete());
        $this->assertNotNull(JournalActivite::find($id));

        $this->assertFalse($journal->update(['action' => 'hack']));
        $this->assertSame('pret', JournalActivite::find($id)->action);
    }

    /** TC-24 / SEC-16 : l'export CSV neutralise les formules (injection CSV). */
    public function test_tc24_sec16_export_csv_neutralise_formules(): void
    {
        $ref = new \ReflectionMethod(\App\Http\Controllers\StatistiqueController::class, 'neutraliserFormule');
        $ref->setAccessible(true);
        $controller = new \App\Http\Controllers\StatistiqueController();

        $this->assertEquals("\t=INJECT()", $ref->invoke($controller, '=INJECT()'));
        $this->assertEquals("\t+INJECT()", $ref->invoke($controller, '+INJECT()'));
        $this->assertEquals("\t-INJECT()", $ref->invoke($controller, '-INJECT()'));
        $this->assertEquals("\t@INJECT()", $ref->invoke($controller, '@INJECT()'));
        $this->assertEquals('valeur normale', $ref->invoke($controller, 'valeur normale'));
    }

    /** TC-26 / SEC-07 : la déconnexion invalide la session. */
    public function test_tc26_sec07_deconnexion_invalide_session(): void
    {
        // Démarre une session pour disposer d'un jeton CSRF.
        $this->get('/login');
        $token = $this->app['session']->token();

        $this->actingAs($this->admin, 'personnel');
        $this->post('/logout', [], ['X-CSRF-TOKEN' => $token]);

        $this->assertGuest('personnel');
    }

    /** TC-27 / F-ESP-03 : compteur de notifications non lues pour l'adhérent. */
    public function test_tc27_fesp03_compteur_notifications_non_lues(): void
    {
        $service = new NotificationService();
        $avant = $service->compterNonLues($this->youssef->id);

        $service->creer($this->youssef->id, 'retard', 'Test retard');
        $service->creer($this->youssef->id, 'disponible', 'Test disponible');

        $this->assertEquals($avant + 2, $service->compterNonLues($this->youssef->id));

        $notif = $this->youssef->notifications()->where('lue', false)->first();
        $service->marquerLue($notif->id, $this->youssef->id);
        $this->assertEquals($avant + 1, $service->compterNonLues($this->youssef->id));
    }

    /** TC-28 : aucun 500 sur /admin/dashboard pour un administrateur authentifié (regression migration users). */
    public function test_tc28_dashboard_admin_pas_erreur_500(): void
    {
        // La migration 000001 doit avoir appliqué la colonne 'nom' sur users (pas de NOT NULL sans default)
        $this->assertTrue(Schema::hasColumn('users', 'nom'));
        $this->assertTrue(Schema::hasColumn('users', 'role'));
        $this->assertTrue(Schema::hasColumn('users', 'actif'));
        $this->assertTrue(Schema::hasColumn('users', 'doit_changer_mdp'));

        $admin = User::where('email', 'admin@biblio.fr')->first();
        $this->assertNotNull($admin);
        $this->assertSame('administrateur', $admin->role);

        // L'admin authentifié doit accéder au dashboard sans erreur 500
        $response = $this->actingAs($admin, 'personnel')->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Tableau de bord — Bibliothèque');
    }

    /** TC-29 : aucun 500 sur /livres (LivreController@index) — relation auteurs corrigée. */
    public function test_tc29_livres_index_pas_erreur_500(): void
    {
        $bibliothecaire = User::where('email', 'biblio@biblio.fr')->first();
        $this->assertNotNull($bibliothecaire);
        $this->assertSame('bibliothecaire', $bibliothecaire->role);

        // Un bibliothécaire authentifié doit accéder à la liste des livres sans erreur 500
        $response = $this->actingAs($bibliothecaire, 'personnel')->get('/livres');
        $response->assertStatus(200);
        $response->assertSee('Liste des livres');
    }

    /* ----------------------------------------------------------------
     *  HELPERS
     * ---------------------------------------------------------------- */

    protected function captureMessage(\Closure $fn): string
    {
        try {
            $fn();
            return '';
        } catch (RegleMetierException $e) {
            return $e->getMessage();
        }
    }
}
