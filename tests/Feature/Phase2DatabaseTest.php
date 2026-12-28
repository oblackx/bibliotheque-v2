<?php

namespace Tests\Feature;

use App\Models\Adherent;
use App\Models\Categorie;
use App\Models\Emprunt;
use App\Models\Exemplaire;
use App\Models\JournalActivite;
use App\Models\Livre;
use App\Models\Parametre;
use App\Models\Reservation;
use App\Models\Sanction;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase2DatabaseTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_schema_contient_toutes_les_tables_du_cahier(): void
    {
        $tables = [
            'users', 'adherents', 'categories', 'auteurs', 'livre_auteur', 'livres',
            'exemplaires', 'emprunts', 'reservations', 'sanctions', 'notifications',
            'parametres', 'journal_activites',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "La table $table doit exister.");
        }
    }

    public function test_colonnes_conformes_cahier_section_11_2(): void
    {
        $colonnes = [
            'users' => ['mot_de_passe', 'role', 'actif', 'doit_changer_mdp'],
            'adherents' => ['mot_de_passe', 'statut', 'numero_adherent', 'telephone', 'adresse', 'date_adhesion', 'doit_changer_mdp'],
            'categories' => ['duree_pret_jours'],
            'livres' => ['cote', 'isbn', 'titre', 'editeur', 'annee', 'categorie_id'],
            'livre_auteur' => ['livre_id', 'auteur_id'],
            'exemplaires' => ['code_barre', 'livre_id', 'etat', 'statut'],
            'emprunts' => ['adherent_id', 'exemplaire_id', 'type', 'date_emprunt', 'date_retour_prevue', 'date_retour_effective', 'nb_prolongations', 'statut', 'pret_par', 'retour_par'],
            'reservations' => ['adherent_id', 'livre_id', 'exemplaire_id', 'date_reservation', 'rang', 'statut', 'date_notification', 'date_limite_retrait'],
            'sanctions' => ['adherent_id', 'emprunt_id', 'type', 'date_debut', 'date_fin', 'motif', 'levee', 'levee_par', 'date_levee', 'motif_levee'],
            'notifications' => ['adherent_id', 'type', 'message', 'lue'],
            'parametres' => ['cle', 'valeur'],
            'journal_activites' => ['user_id', 'adherent_id', 'action', 'table_cible', 'cible_id', 'details', 'adresse_ip'],
        ];

        foreach ($colonnes as $table => $attendus) {
            foreach ($attendus as $colonne) {
                $this->assertTrue(Schema::hasColumn($table, $colonne), "La colonne $colonne doit exister sur $table.");
            }
        }
    }

    public function test_parametres_are_seed_avec_cles_du_cahier(): void
    {
        $this->artisan('db:seed', ['--class' => \Database\Seeders\BibliothequeSeeder::class])->run();

        $this->assertCount(6, Parametre::all());
        $this->assertSame('3', Parametre::where('cle', 'max_emprunts')->value('valeur'));
        $this->assertSame('48', Parametre::where('cle', 'delai_retrait_heures')->value('valeur'));
        $this->assertSame('7', Parametre::where('cle', 'seuil_retard_leger_jours')->value('valeur'));
        $this->assertSame('15', Parametre::where('cle', 'duree_exclusion_jours')->value('valeur'));
        $this->assertSame('1', Parametre::where('cle', 'nb_prolongations')->value('valeur'));
        $this->assertSame('14', Parametre::where('cle', 'duree_prolongation_jours')->value('valeur'));
    }

    public function test_email_ne_puise_partage_entre_users_et_adherents(): void
    {
        User::create([
            'name' => 'Partage',
            'nom' => 'Partage',
            'email' => 'partage@example.test',
            'mot_de_passe' => hash('sha256', 'x'),
            'role' => 'bibliothecaire',
            'actif' => true,
        ]);

        $this->expectException(QueryException::class);
        Adherent::create([
            'nom' => 'Dupont',
            'prenom' => 'Jean',
            'email' => 'partage@example.test',
            'numero_adherent' => 'ADH-TEST',
            'date_adhesion' => today(),
        ]);
    }

    public function test_livre_a_des_auteurs_via_pivot(): void
    {
        $livre = $this->createLivre();

        $auteur = \App\Models\Auteur::create(['nom' => 'Auteur de test']);
        $livre->auteurs()->attach($auteur->id);

        $this->assertTrue($livre->auteurs->contains('nom', 'Auteur de test'));
        $this->assertCount(1, $livre->auteurs);
    }

    public function test_adherent_peut_emprunter_si_actif_et_non_exclu(): void
    {
        $actif = Adherent::create([
            'nom' => 'Actif', 'prenom' => 'P', 'email' => 'actif@example.test',
            'numero_adherent' => 'ADH-A', 'date_adhesion' => today(), 'statut' => 'actif',
        ]);
        $this->assertTrue($actif->peutEmprunter());
        $this->assertFalse($actif->estExclu());

        $exclu = Adherent::create([
            'nom' => 'Exclu', 'prenom' => 'P', 'email' => 'exclu@example.test',
            'numero_adherent' => 'ADH-E', 'date_adhesion' => today(), 'statut' => 'actif',
        ]);
        Sanction::create([
            'adherent_id' => $exclu->id, 'type' => 'exclusion', 'date_debut' => today(),
            'date_fin' => now()->addDays(5), 'motif' => 'test', 'levee' => false,
        ]);
        $this->assertTrue($exclu->estActif());
        $this->assertTrue($exclu->estExclu());
        $this->assertFalse($exclu->peutEmprunter());
    }

    public function test_exemplaire_disponible_empruntable(): void
    {
        $livre = $this->createLivre();
        $exemplaire = Exemplaire::create([
            'code_barre' => 'EX-STRATEGY-'.Str::random(6),
            'livre_id' => $livre->id, 'etat' => 'bon', 'statut' => 'disponible',
        ]);

        $this->assertTrue(Exemplaire::disponibles()->where('id', $exemplaire->id)->exists());
        $this->assertNull($exemplaire->empruntEnCours);
    }

    public function test_journal_activite_est_append_only_rm17(): void
    {
        $journal = JournalActivite::create([
            'action' => 'connexion', 'details' => ['email' => 'x@example.test'], 'adresse_ip' => '127.0.0.1',
        ]);

        $this->assertFalse($journal->update(['action' => 'tentative_modification']));
        $this->assertFalse($journal->delete());
        $this->assertTrue(JournalActivite::where('id', $journal->id)->exists());
    }

    public function test_relations_emprunt_exemplaire_adherent(): void
    {
        $adherent = Adherent::create([
            'nom' => 'Emprunteur', 'prenom' => 'P', 'email' => 'emprunteur@example.test',
            'numero_adherent' => 'ADH-EMP', 'date_adhesion' => today(),
        ]);
        $livre = $this->createLivre();
        $exemplaire = Exemplaire::create([
            'code_barre' => 'EX-REL-'.Str::random(6), 'livre_id' => $livre->id,
            'etat' => 'bon', 'statut' => 'disponible',
        ]);
        $agent = User::create([
            'name' => 'Agent', 'nom' => 'Agent', 'email' => 'agent-rel@example.test', 'mot_de_passe' => 'x', 'role' => 'bibliothecaire',
            'actif' => true,
        ]);

        $emprunt = Emprunt::create([
            'adherent_id' => $adherent->id,
            'exemplaire_id' => $exemplaire->id,
            'type' => 'guichet',
            'date_emprunt' => now(),
            'date_retour_prevue' => now()->addDays(14),
            'statut' => 'en_cours',
            'pret_par' => $agent->id,
        ]);

        $this->assertInstanceOf(Adherent::class, $emprunt->adherent);
        $this->assertInstanceOf(Exemplaire::class, $emprunt->exemplaire);
        $this->assertInstanceOf(User::class, $emprunt->pretPar);
        $this->assertFalse($emprunt->estEnRetard());
        $this->assertSame(0, $emprunt->joursDeRetard());
        $this->assertTrue($adherent->emprunts()->where('statut', 'en_cours')->exists());
    }

    public function test_reservation_lie_adherent_livre_et_exemplaire_optionnel(): void
    {
        $adherent = Adherent::create([
            'nom' => 'Réservant', 'prenom' => 'P', 'email' => 'reservant@example.test',
            'numero_adherent' => 'ADH-RES', 'date_adhesion' => today(),
        ]);
        $livre = $this->createLivre();

        $reservation = Reservation::create([
            'adherent_id' => $adherent->id,
            'livre_id' => $livre->id,
            'exemplaire_id' => null,
            'date_reservation' => now(),
            'rang' => 1,
            'statut' => 'en_attente',
        ]);

        $this->assertInstanceOf(Livre::class, $reservation->livre);
        $this->assertNull($reservation->exemplaire);
        $this->assertSame('en_attente', $reservation->statut);
    }

    private function createLivre(): Livre
    {
        $categorie = Categorie::create(['nom' => 'Catégorie test', 'duree_pret_jours' => 14]);
        return Livre::create([
            'cote' => 'TEST-'.Str::random(6),
            'isbn' => '978-'.Str::random(13),
            'titre' => 'Titre de test',
            'editeur' => 'Éditeur test',
            'annee' => 2025,
            'categorie_id' => $categorie->id,
        ]);
    }
}
