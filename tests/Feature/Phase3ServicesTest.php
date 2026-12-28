<?php

namespace Tests\Feature;

use App\Exceptions\RegleMetierException;
use App\Models\Adherent;
use App\Models\Emprunt;
use App\Models\Exemplaire;
use App\Models\JournalActivite;
use App\Models\Livre;
use App\Models\Reservation;
use App\Models\Sanction;
use App\Models\User;
use App\Services\EmpruntService;
use App\Services\JournalService;
use App\Services\NotificationService;
use App\Services\ReservationService;
use App\Services\SanctionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3ServicesTest extends TestCase
{
    use RefreshDatabase;

    protected $bibliothecaire;
    protected $youssef;
    protected $salma;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->bibliothecaire = User::where('email', 'biblio@biblio.fr')->first();
        $this->youssef = Adherent::where('numero_adherent', 'ADH-001')->first();
        $this->salma = Adherent::where('numero_adherent', 'ADH-002')->first();

        // Le bibliothécaire est authentifié pour les écritures de journal (user_id = clé primaire)
        $this->actingAs($this->bibliothecaire, 'personnel');
    }

    /** Prêt au guichet nominal : exemplaire prêté, journal écrit (F-PRT-01, RM17). */
    public function test_emprunt_au_guichet_nominal(): void
    {
        $exemplaire = Exemplaire::where('code_barre', 'EX-002')->first();

        $emprunt = (new EmpruntService())->emprunterAuGuichet(
            $this->youssef,
            $exemplaire,
            $this->bibliothecaire,
            true
        );

        $this->assertEquals('en_cours', $emprunt->statut);
        $this->assertEquals('guichet', $emprunt->type);
        $this->assertEquals($this->bibliothecaire->id, $emprunt->pret_par);
        $this->assertEquals('emprunte', $exemplaire->fresh()->statut);
        $this->assertDatabaseHas('journal_activites', [
            'action' => 'pret',
            'user_id' => $this->bibliothecaire->id,
        ]);
    }

    /** Adhérent inactif : prêt refusé (RM1). */
    public function test_emprunt_refuse_adherent_inactif(): void
    {
        $omar = Adherent::where('numero_adherent', 'ADH-003')->first();
        $exemplaire = Exemplaire::where('code_barre', 'EX-002')->first();

        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->emprunterAuGuichet($omar, $exemplaire, $this->bibliothecaire, true);
    }

    /** Adhérent exclu : prêt refusé (RM1, RM12). */
    public function test_emprunt_refuse_adherent_exclu(): void
    {
        $exclu = Adherent::create([
            'nom' => 'Exclu',
            'prenom' => 'Test',
            'email' => 'exclu@example.test',
            'statut' => 'actif',
            'numero_adherent' => 'ADH-100',
            'date_adhesion' => today(),
        ]);
        Sanction::create([
            'adherent_id' => $exclu->id,
            'type' => 'exclusion',
            'date_debut' => today(),
            'date_fin' => today()->addDays(10),
            'motif' => 'Test exclusion',
            'levee' => false,
        ]);

        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->emprunterAuGuichet(
            $exclu,
            Exemplaire::where('code_barre', 'EX-002')->first(),
            $this->bibliothecaire,
            true
        );
    }

    /** Nombre maximum d'emprunts atteints : prêt refusé (RM2). */
    public function test_emprunt_refuse_max_emprunts_atteint(): void
    {
        $livre = Livre::first();
        $adherent = Adherent::create([
            'nom' => 'Gros',
            'prenom' => 'Emprunteur',
            'email' => 'gros@example.test',
            'statut' => 'actif',
            'numero_adherent' => 'ADH-101',
            'date_adhesion' => today(),
        ]);

        for ($i = 1; $i <= 3; $i++) {
            $ex = Exemplaire::create([
                'code_barre' => 'EX-10'.$i,
                'livre_id' => $livre->id,
                'etat' => 'bon',
                'statut' => 'emprunte',
            ]);
            Emprunt::create([
                'adherent_id' => $adherent->id,
                'exemplaire_id' => $ex->id,
                'type' => 'guichet',
                'date_emprunt' => now(),
                'date_retour_prevue' => now()->addDays(10),
                'nb_prolongations' => 0,
                'statut' => 'en_cours',
                'pret_par' => $this->bibliothecaire->id,
            ]);
        }

        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->emprunterAuGuichet(
            $adherent,
            Exemplaire::where('code_barre', 'EX-002')->first(),
            $this->bibliothecaire,
            true
        );
    }

    /** Exemplaire déjà emprunté : prêt refusé (RM5). */
    public function test_emprunt_refuse_exemplaire_indisponible(): void
    {
        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->emprunterAuGuichet(
            $this->youssef,
            Exemplaire::where('code_barre', 'EX-001')->first(), // emprunté par Youssef dans le seeder
            $this->bibliothecaire,
            true
        );
    }

    /** Absence de présence au guichet : prêt refusé (RM4). */
    public function test_emprunt_refuse_sans_presence(): void
    {
        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->emprunterAuGuichet(
            $this->youssef,
            Exemplaire::where('code_barre', 'EX-002')->first(),
            $this->bibliothecaire,
            false
        );
    }

    /** Exemplaire réservé pour un autre adhérent : prêt refusé (RM16). */
    public function test_emprunt_refuse_exemplaire_reserve_pour_autre(): void
    {
        $livre = Livre::where('titre', "L'Étranger")->first();

        // Le seeder place déjà Salma en attente sur cet ouvrage : on la remplace par une réservation notifiée.
        Reservation::where('adherent_id', $this->salma->id)
            ->where('livre_id', $livre->id)
            ->delete();

        (new ReservationService())->reserver($this->salma, $livre->id); // exemplaire mis de côté, notifiee

        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->emprunterAuGuichet(
            $this->youssef,
            Exemplaire::where('code_barre', 'EX-003')->first(),
            $this->bibliothecaire,
            true
        );
    }

    /** L'adhérent notifié peut retirer son exemplaire réservé (F-PRT-02). */
    public function test_emprunt_depuis_reservation_nominal(): void
    {
        $livre = Livre::where('titre', 'Tartuffe')->first();
        $exemplaire = Exemplaire::where('code_barre', 'EX-004')->first();

        $reservation = (new ReservationService())->reserver($this->salma, $livre->id);

        $emprunt = (new EmpruntService())->emprunterDepuisReservation(
            $reservation,
            $this->bibliothecaire,
            true
        );

        $this->assertEquals('reservation', $emprunt->type);
        $this->assertEquals('en_cours', $emprunt->statut);
        $this->assertEquals('emprunte', $exemplaire->fresh()->statut);
        $this->assertEquals('honoree', $reservation->fresh()->statut);
    }

    /** Retour avec 5 jours de retard : avertissement, notification, pas d'exclusion (TC-06, RM9). */
    public function test_retour_retard_leger_enregistre_avertissement(): void
    {
        $livre = Livre::first();
        $exemplaire = Exemplaire::create([
            'code_barre' => 'EX-201',
            'livre_id' => $livre->id,
            'etat' => 'bon',
            'statut' => 'emprunte',
        ]);
        $emprunt = Emprunt::create([
            'adherent_id' => $this->youssef->id,
            'exemplaire_id' => $exemplaire->id,
            'type' => 'guichet',
            'date_emprunt' => now()->subDays(20),
            'date_retour_prevue' => today()->subDays(5),
            'nb_prolongations' => 0,
            'statut' => 'en_cours',
            'pret_par' => $this->bibliothecaire->id,
        ]);

        (new EmpruntService())->retourner($emprunt, $this->bibliothecaire, true);

        $this->assertEquals('rendu', $emprunt->fresh()->statut);
        $this->assertEquals('disponible', $exemplaire->fresh()->statut);
        $this->assertDatabaseHas('sanctions', [
            'emprunt_id' => $emprunt->id,
            'type' => 'avertissement',
            'levee' => false,
        ]);
        $this->assertDatabaseHas('notifications', [
            'adherent_id' => $this->youssef->id,
            'type' => 'retard',
            'lue' => false,
        ]);
        $this->assertDatabaseHas('journal_activites', ['action' => 'restitution']);
        $this->assertDatabaseMissing('sanctions', [
            'emprunt_id' => $emprunt->id,
            'type' => 'exclusion',
        ]);
    }

    /** Retour avec 10 jours de retard : exclusion de 15 jours à partir de la restitution (TC-08, RM10). */
    public function test_retour_retard_grave_cree_exclusion(): void
    {
        $livre = Livre::first();
        $exemplaire = Exemplaire::create([
            'code_barre' => 'EX-202',
            'livre_id' => $livre->id,
            'etat' => 'bon',
            'statut' => 'emprunte',
        ]);
        $emprunt = Emprunt::create([
            'adherent_id' => $this->youssef->id,
            'exemplaire_id' => $exemplaire->id,
            'type' => 'guichet',
            'date_emprunt' => now()->subDays(20),
            'date_retour_prevue' => today()->subDays(10),
            'nb_prolongations' => 0,
            'statut' => 'en_cours',
            'pret_par' => $this->bibliothecaire->id,
        ]);

        (new EmpruntService())->retourner($emprunt, $this->bibliothecaire, true);

        $this->assertDatabaseHas('sanctions', [
            'adherent_id' => $this->youssef->id,
            'type' => 'exclusion',
            'levee' => false,
        ]);
        $sanction = Sanction::where('adherent_id', $this->youssef->id)
            ->where('type', 'exclusion')
            ->where('levee', false)
            ->first();
        $this->assertEquals(today()->addDays(15), $sanction->date_fin);
        $this->assertDatabaseHas('notifications', [
            'adherent_id' => $this->youssef->id,
            'type' => 'exclusion',
        ]);
    }

    /** Prolongation autorisée une seule fois (TC-10, RM6). */
    public function test_prolongation_nominal(): void
    {
        $exemplaire = Exemplaire::where('code_barre', 'EX-005')->first();
        $emprunt = Emprunt::create([
            'adherent_id' => $this->youssef->id,
            'exemplaire_id' => $exemplaire->id,
            'type' => 'guichet',
            'date_emprunt' => now()->subDays(5),
            'date_retour_prevue' => now()->addDays(5),
            'nb_prolongations' => 0,
            'statut' => 'en_cours',
            'pret_par' => $this->bibliothecaire->id,
        ]);
        $datePrevue = $emprunt->fresh()->date_retour_prevue;

        (new EmpruntService())->prolonger($emprunt, $this->bibliothecaire);

        $this->assertEquals(1, $emprunt->fresh()->nb_prolongations);
        $this->assertEquals(
            $datePrevue->copy()->addDays(14),
            $emprunt->fresh()->date_retour_prevue
        );
        $this->assertDatabaseHas('journal_activites', ['action' => 'prolongation']);
    }

    /** Deuxième prolongation refusée (RM6). */
    public function test_prolongation_refuse_deuxieme_fois(): void
    {
        $exemplaire = Exemplaire::where('code_barre', 'EX-005')->first();
        $emprunt = Emprunt::create([
            'adherent_id' => $this->youssef->id,
            'exemplaire_id' => $exemplaire->id,
            'type' => 'guichet',
            'date_emprunt' => now()->subDays(5),
            'date_retour_prevue' => now()->addDays(20),
            'nb_prolongations' => 1,
            'statut' => 'en_cours',
            'pret_par' => $this->bibliothecaire->id,
        ]);

        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->prolonger($emprunt, $this->bibliothecaire);
    }

    /** Prolongation refusée si l'emprunt est déjà en retard (RM6). */
    public function test_prolongation_refuse_si_en_retard(): void
    {
        $exemplaire = Exemplaire::where('code_barre', 'EX-005')->first();
        $emprunt = Emprunt::create([
            'adherent_id' => $this->youssef->id,
            'exemplaire_id' => $exemplaire->id,
            'type' => 'guichet',
            'date_emprunt' => now()->subDays(20),
            'date_retour_prevue' => today()->subDays(1),
            'nb_prolongations' => 0,
            'statut' => 'en_cours',
            'pret_par' => $this->bibliothecaire->id,
        ]);

        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->prolonger($emprunt, $this->bibliothecaire);
    }

    /** Prolongation refusée si une réservation est en attente sur l'ouvrage (RM12). */
    public function test_prolongation_refuse_si_reservation_en_attente(): void
    {
        $livre = Livre::where('titre', 'Tartuffe')->first();
        $exemplaire = Exemplaire::where('code_barre', 'EX-004')->first();
        $emprunt = Emprunt::create([
            'adherent_id' => $this->youssef->id,
            'exemplaire_id' => $exemplaire->id,
            'type' => 'guichet',
            'date_emprunt' => now()->subDays(5),
            'date_retour_prevue' => now()->addDays(20),
            'nb_prolongations' => 0,
            'statut' => 'en_cours',
            'pret_par' => $this->bibliothecaire->id,
        ]);
        Reservation::create([
            'adherent_id' => $this->salma->id,
            'livre_id' => $livre->id,
            'exemplaire_id' => null,
            'date_reservation' => now(),
            'rang' => 1,
            'statut' => 'en_attente',
        ]);

        $this->expectException(RegleMetierException::class);
        (new EmpruntService())->prolonger($emprunt, $this->bibliothecaire);
    }

    /** Réservation avec exemplaire disponible : notifiée et mise de côté (F-RES-01, RM7, RM8). */
    public function test_reservation_exemplaire_disponible_mise_de_cote(): void
    {
        $livre = Livre::where('titre', 'Les Misérables')->first();
        $exemplaire = Exemplaire::where('code_barre', 'EX-002')->first();

        $reservation = (new ReservationService())->reserver($this->salma, $livre->id);

        $this->assertEquals('notifiee', $reservation->fresh()->statut);
        $this->assertEquals($exemplaire->id, $reservation->fresh()->exemplaire_id);
        $this->assertEquals('reserve', $exemplaire->fresh()->statut);
        $this->assertNotNull($reservation->fresh()->date_limite_retrait);
        $this->assertDatabaseHas('notifications', [
            'adherent_id' => $this->salma->id,
            'type' => 'disponible',
            'lue' => false,
        ]);
    }

    /** Réservation sans exemplaire disponible : mise en file d'attente avec rang. */
    public function test_reservation_file_d_attente_avec_rang(): void
    {
        $livre = Livre::where('titre', 'Concevoir une bibliothèque numérique')->first();
        Exemplaire::where('code_barre', 'EX-005')->update(['statut' => 'emprunte']);

        $r1 = (new ReservationService())->reserver($this->youssef, $livre->id);
        $r2 = (new ReservationService())->reserver($this->salma, $livre->id);

        $this->assertEquals('en_attente', $r1->fresh()->statut);
        $this->assertEquals(1, $r1->fresh()->rang);
        $this->assertEquals('en_attente', $r2->fresh()->statut);
        $this->assertEquals(2, $r2->fresh()->rang);
    }

    /** Une seule réservation active par ouvrage et par adhérent (F-RES-05). */
    public function test_reservation_unique_active_par_adherent(): void
    {
        // Le seeder place déjà Salma en en_attente sur "L'Étranger"
        $livre = Livre::where('titre', "L'Étranger")->first();

        $this->expectException(RegleMetierException::class);
        (new ReservationService())->reserver($this->salma, $livre->id);
    }

    /** Annulation de sa propre réservation (F-RES-04, SEC-11). */
    public function test_annulation_reservation_propre(): void
    {
        $livre = Livre::first();
        $reservation = Reservation::create([
            'adherent_id' => $this->youssef->id,
            'livre_id' => $livre->id,
            'exemplaire_id' => null,
            'date_reservation' => now(),
            'rang' => 1,
            'statut' => 'en_attente',
        ]);

        (new ReservationService())->annuler($reservation, $this->youssef);

        $this->assertEquals('annulee', $reservation->fresh()->statut);
    }

    /** Un adhérent ne peut pas annuler la réservation d'un autre (SEC-11). */
    public function test_annulation_reservation_dun_autre_refusee(): void
    {
        $livre = Livre::first();
        $reservation = Reservation::create([
            'adherent_id' => $this->salma->id,
            'livre_id' => $livre->id,
            'exemplaire_id' => null,
            'date_reservation' => now(),
            'rang' => 1,
            'statut' => 'en_attente',
        ]);

        $this->expectException(RegleMetierException::class);
        (new ReservationService())->annuler($reservation, $this->youssef);
    }

    /** Expiration des réservations : le suivant est notifié (F-RES-03, TC-11). */
    public function test_expirer_reservations_passe_au_suivant(): void
    {
        $livre = Livre::where('titre', 'Tartuffe')->first();
        $exemplaire = Exemplaire::where('code_barre', 'EX-004')->first();

        $reservationSalma = Reservation::create([
            'adherent_id' => $this->salma->id,
            'livre_id' => $livre->id,
            'exemplaire_id' => $exemplaire->id,
            'date_reservation' => now()->subDays(2),
            'rang' => 1,
            'statut' => 'notifiee',
            'date_notification' => now()->subDays(2),
            'date_limite_retrait' => now()->subHours(1), // expirée
        ]);
        $exemplaire->update(['statut' => 'reserve']);

        $reservationYoussef = Reservation::create([
            'adherent_id' => $this->youssef->id,
            'livre_id' => $livre->id,
            'exemplaire_id' => null,
            'date_reservation' => now()->subDays(1),
            'rang' => 2,
            'statut' => 'en_attente',
        ]);

        (new ReservationService())->expirerReservations();

        $this->assertEquals('expiree', $reservationSalma->fresh()->statut);
        $this->assertDatabaseHas('notifications', [
            'adherent_id' => $this->salma->id,
            'type' => 'expiration',
        ]);
        $this->assertEquals('notifiee', $reservationYoussef->fresh()->statut);
        $this->assertEquals($exemplaire->id, $reservationYoussef->fresh()->exemplaire_id);
        $this->assertEquals('reserve', $exemplaire->fresh()->statut);
    }

    /** Expiration sans suivant : l'exemplaire redevient disponible. */
    public function test_expirer_reservations_sans_suivant_libere_exemplaire(): void
    {
        $livre = Livre::first();
        $ex = Exemplaire::create([
            'code_barre' => 'EX-301',
            'livre_id' => $livre->id,
            'etat' => 'bon',
            'statut' => 'reserve',
        ]);

        Reservation::create([
            'adherent_id' => $this->youssef->id,
            'livre_id' => $livre->id,
            'exemplaire_id' => $ex->id,
            'date_reservation' => now()->subDays(2),
            'rang' => 1,
            'statut' => 'notifiee',
            'date_notification' => now()->subDays(2),
            'date_limite_retrait' => now()->subHours(1),
        ]);

        (new ReservationService())->expirerReservations();

        $this->assertEquals('disponible', $ex->fresh()->statut);
    }

    /** Déclaration de perte : emprunt et exemplaire perdus, exclusion de 15 jours (RM11). */
    public function test_declarer_perte_cree_exclusion(): void
    {
        $exemplaire = Exemplaire::where('code_barre', 'EX-005')->first();
        $emprunt = Emprunt::create([
            'adherent_id' => $this->youssef->id,
            'exemplaire_id' => $exemplaire->id,
            'type' => 'guichet',
            'date_emprunt' => now()->subDays(10),
            'date_retour_prevue' => now()->addDays(5),
            'nb_prolongations' => 0,
            'statut' => 'en_cours',
            'pret_par' => $this->bibliothecaire->id,
        ]);

        (new EmpruntService())->declarerPerte($emprunt, $this->bibliothecaire);

        $this->assertEquals('perdu', $emprunt->fresh()->statut);
        $this->assertEquals('perdu', $exemplaire->fresh()->statut);
        $this->assertDatabaseHas('sanctions', [
            'adherent_id' => $this->youssef->id,
            'type' => 'exclusion',
            'levee' => false,
        ]);
        $this->assertDatabaseHas('journal_activites', ['action' => 'perte']);
    }

    /** Levée d'une sanction avec motif, agent et date (F-SAN-05). */
    public function test_lever_sanction_avec_motif(): void
    {
        $sanction = Sanction::create([
            'adherent_id' => $this->youssef->id,
            'type' => 'exclusion',
            'date_debut' => today(),
            'date_fin' => today()->addDays(10),
            'motif' => 'Test',
            'levee' => false,
        ]);

        (new SanctionService())->lever($sanction, $this->bibliothecaire, 'Régularisation effectuée au guichet.');

        $this->assertTrue($sanction->fresh()->levee);
        $this->assertNotNull($sanction->fresh()->date_levee);
        $this->assertEquals('Régularisation effectuée au guichet.', $sanction->fresh()->motif_levee);
        $this->assertEquals($this->bibliothecaire->id, $sanction->fresh()->levee_par);
    }

    /** Levée d'une sanction sans motif refusée. */
    public function test_lever_sanction_sans_motif_refusee(): void
    {
        $sanction = Sanction::create([
            'adherent_id' => $this->youssef->id,
            'type' => 'exclusion',
            'date_debut' => today(),
            'date_fin' => today()->addDays(10),
            'motif' => 'Test',
            'levee' => false,
        ]);

        $this->expectException(RegleMetierException::class);
        (new SanctionService())->lever($sanction, $this->bibliothecaire, '');
    }

    /** Journal append-only : aucune modification ni suppression depuis l'application (RM17, SEC-21, F-JRN-03). */
    public function test_journal_append_only(): void
    {
        $journal = JournalActivite::create([
            'user_id' => $this->bibliothecaire->id,
            'action' => 'pret',
            'details' => ['adherent' => 'Youssef'],
            'adresse_ip' => '127.0.0.1',
        ]);

        $this->assertFalse($journal->update(['action' => 'modifie']));
        $this->assertEquals('pret', $journal->fresh()->action);
        $this->assertFalse($journal->delete());
        $this->assertNotNull($journal->fresh());
    }

    /** Le journal ne stocke jamais de mot de passe (SEC-20). */
    public function test_journal_ne_stocke_pas_le_mot_de_passe(): void
    {
        $this->actingAs($this->bibliothecaire, 'personnel');

        (new JournalService())->enregistrer('test', [
            'mot_de_passe' => 'secret',
            'email' => 'x@example.test',
        ]);

        $journal = JournalActivite::where('action', 'test')->first();
        $this->assertArrayNotHasKey('mot_de_passe', $journal->details);
        $this->assertArrayHasKey('email', $journal->details);
    }

    /** Compteur de notifications non lues (F-ESP-03). */
    public function test_notifications_non_lues_compteur(): void
    {
        (new NotificationService())->creer($this->youssef->id, 'retard', 'Message 1');
        (new NotificationService())->creer($this->youssef->id, 'retard', 'Message 2');

        // 1 notification de bienvenue existe déjà dans le seeder pour Youssef
        $this->assertEquals(3, (new NotificationService())->compterNonLues($this->youssef->id));

        $notif = $this->youssef->notifications()->first();
        $this->assertTrue((new NotificationService())->marquerLue($notif->id, $this->youssef->id));
        $this->assertFalse((new NotificationService())->marquerLue($notif->id, $this->salma->id)); // pas le propriétaire
        $this->assertEquals(2, (new NotificationService())->compterNonLues($this->youssef->id));
    }
}
