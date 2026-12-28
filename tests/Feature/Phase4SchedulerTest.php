<?php

namespace Tests\Feature;

use App\Models\Adherent;
use App\Models\Emprunt;
use App\Models\Exemplaire;
use App\Models\Livre;
use App\Models\Reservation;
use App\Models\Sanction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class Phase4SchedulerTest extends TestCase
{
    use RefreshDatabase;

    protected $bibliothecaire;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    /** Les deux commandes planifiées sont enregistrées dans Artisan. */
    public function test_commandes_planifiées_enregistrées(): void
    {
        $commandes = Artisan::all();

        $this->assertArrayHasKey('biblio:detecter-retards', $commandes);
        $this->assertArrayHasKey('biblio:expirer-reservations', $commandes);
    }

    /** F-SAN-01 / RM10 : retard de plus de 7 jours crée une exclusion de 15 jours. */
    public function test_detecter_retards_cree_exclusion_pour_retard_grave(): void
    {
        $youssef = Adherent::where('numero_adherent', 'ADH-001')->first();
        $livre = Livre::first();
        $exemplaire = Exemplaire::create([
            'code_barre' => 'EX-401',
            'livre_id' => $livre->id,
            'etat' => 'bon',
            'statut' => 'emprunte',
        ]);
        Emprunt::create([
            'adherent_id' => $youssef->id,
            'exemplaire_id' => $exemplaire->id,
            'type' => 'guichet',
            'date_emprunt' => now()->subDays(20),
            'date_retour_prevue' => today()->subDays(10), // 10 jours de retard
            'nb_prolongations' => 0,
            'statut' => 'en_cours',
            'pret_par' => 1,
        ]);

        $code = Artisan::call('biblio:detecter-retards');

        $this->assertEquals(0, $code);
        $this->assertDatabaseHas('sanctions', [
            'adherent_id' => $youssef->id,
            'type' => 'exclusion',
            'levee' => false,
        ]);
        $sanction = Sanction::where('adherent_id', $youssef->id)
            ->where('type', 'exclusion')
            ->where('levee', false)
            ->first();
        $this->assertEquals(today()->addDays(15), $sanction->date_fin);
        $this->assertDatabaseHas('notifications', [
            'adherent_id' => $youssef->id,
            'type' => 'exclusion',
        ]);
        $this->assertDatabaseHas('journal_activites', ['action' => 'exclusion']);
    }

    /** F-SAN-02 / RM9 : retard de 1 à 7 jours crée un avertissement, pas d'exclusion. */
    public function test_detecter_retards_cree_avertissement_pour_retard_leger(): void
    {
        $youssef = Adherent::where('numero_adherent', 'ADH-001')->first();
        $livre = Livre::first();
        $exemplaire = Exemplaire::create([
            'code_barre' => 'EX-402',
            'livre_id' => $livre->id,
            'etat' => 'bon',
            'statut' => 'emprunte',
        ]);
        $emprunt = Emprunt::create([
            'adherent_id' => $youssef->id,
            'exemplaire_id' => $exemplaire->id,
            'type' => 'guichet',
            'date_emprunt' => now()->subDays(20),
            'date_retour_prevue' => today()->subDays(5), // 5 jours de retard
            'nb_prolongations' => 0,
            'statut' => 'en_cours',
            'pret_par' => 1,
        ]);

        Artisan::call('biblio:detecter-retards');

        $this->assertDatabaseHas('sanctions', [
            'emprunt_id' => $emprunt->id,
            'type' => 'avertissement',
            'levee' => false,
        ]);
        $this->assertDatabaseHas('notifications', [
            'adherent_id' => $youssef->id,
            'type' => 'retard',
        ]);
        $this->assertDatabaseMissing('sanctions', [
            'adherent_id' => $youssef->id,
            'type' => 'exclusion',
        ]);
        $this->assertDatabaseHas('journal_activites', ['action' => 'avertissement']);
    }

    /** L'exécution répétée ne crée pas de sanction en double (sans chevauchement). */
    public function test_detecter_retards_ne_duplique_pas_les_sanctions(): void
    {
        $youssef = Adherent::where('numero_adherent', 'ADH-001')->first();
        $livre = Livre::first();
        $exemplaire = Exemplaire::create([
            'code_barre' => 'EX-403',
            'livre_id' => $livre->id,
            'etat' => 'bon',
            'statut' => 'emprunte',
        ]);
        Emprunt::create([
            'adherent_id' => $youssef->id,
            'exemplaire_id' => $exemplaire->id,
            'type' => 'guichet',
            'date_emprunt' => now()->subDays(20),
            'date_retour_prevue' => today()->subDays(10),
            'nb_prolongations' => 0,
            'statut' => 'en_cours',
            'pret_par' => 1,
        ]);

        Artisan::call('biblio:detecter-retards');
        Artisan::call('biblio:detecter-retards');

        $this->assertCount(1, Sanction::where('adherent_id', $youssef->id)
            ->where('type', 'exclusion')
            ->get());
    }

    /** Un emprunt à jour ne déclenche aucune sanction. */
    public function test_detecter_retards_pret_a_jour_sans_sanction(): void
    {
        $youssef = Adherent::where('numero_adherent', 'ADH-001')->first();
        $livre = Livre::first();
        $exemplaire = Exemplaire::create([
            'code_barre' => 'EX-404',
            'livre_id' => $livre->id,
            'etat' => 'bon',
            'statut' => 'emprunte',
        ]);
        Emprunt::create([
            'adherent_id' => $youssef->id,
            'exemplaire_id' => $exemplaire->id,
            'type' => 'guichet',
            'date_emprunt' => now(),
            'date_retour_prevue' => now()->addDays(10),
            'nb_prolongations' => 0,
            'statut' => 'en_cours',
            'pret_par' => 1,
        ]);

        Artisan::call('biblio:detecter-retards');

        $this->assertDatabaseMissing('sanctions', ['adherent_id' => $youssef->id]);
    }

    /** F-RES-03 : expiration avec un suivant de file qui est notifié. */
    public function test_expirer_reservations_passe_au_suivant(): void
    {
        $livre = Livre::first();
        $exemplaire = Exemplaire::create([
            'code_barre' => 'EX-410',
            'livre_id' => $livre->id,
            'etat' => 'bon',
            'statut' => 'reserve',
        ]);

        $salma = Adherent::where('numero_adherent', 'ADH-002')->first();
        $youssef = Adherent::where('numero_adherent', 'ADH-001')->first();

        $reservationSalma = Reservation::create([
            'adherent_id' => $salma->id,
            'livre_id' => $livre->id,
            'exemplaire_id' => $exemplaire->id,
            'date_reservation' => now()->subDays(2),
            'rang' => 1,
            'statut' => 'notifiee',
            'date_notification' => now()->subDays(2),
            'date_limite_retrait' => now()->subHours(1), // expirée
        ]);
        $reservationYoussef = Reservation::create([
            'adherent_id' => $youssef->id,
            'livre_id' => $livre->id,
            'exemplaire_id' => null,
            'date_reservation' => now()->subDays(1),
            'rang' => 2,
            'statut' => 'en_attente',
        ]);

        Artisan::call('biblio:expirer-reservations');

        $this->assertEquals('expiree', $reservationSalma->fresh()->statut);
        $this->assertEquals('notifiee', $reservationYoussef->fresh()->statut);
        $this->assertEquals($exemplaire->id, $reservationYoussef->fresh()->exemplaire_id);
        $this->assertEquals('reserve', $exemplaire->fresh()->statut);
        $this->assertDatabaseHas('notifications', [
            'adherent_id' => $salma->id,
            'type' => 'expiration',
        ]);
    }

    /** F-RES-03 : sans suivant, l'exemplaire redevient disponible. */
    public function test_expirer_reservations_libere_exemplaire_sans_suivant(): void
    {
        $livre = Livre::first();
        $exemplaire = Exemplaire::create([
            'code_barre' => 'EX-411',
            'livre_id' => $livre->id,
            'etat' => 'bon',
            'statut' => 'reserve',
        ]);

        $youssef = Adherent::where('numero_adherent', 'ADH-001')->first();

        Reservation::create([
            'adherent_id' => $youssef->id,
            'livre_id' => $livre->id,
            'exemplaire_id' => $exemplaire->id,
            'date_reservation' => now()->subDays(2),
            'rang' => 1,
            'statut' => 'notifiee',
            'date_notification' => now()->subDays(2),
            'date_limite_retrait' => now()->subHours(1),
        ]);

        Artisan::call('biblio:expirer-reservations');

        $this->assertEquals('disponible', $exemplaire->fresh()->statut);
    }
}
