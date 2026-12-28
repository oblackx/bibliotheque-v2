<?php

namespace Database\Seeders;

use App\Models\Adherent;
use App\Models\Auteur;
use App\Models\Categorie;
use App\Models\Emprunt;
use App\Models\Exemplaire;
use App\Models\Livre;
use App\Models\Notification;
use App\Models\Parametre;
use App\Models\Reservation;
use App\Models\Sanction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BibliothequeSeeder extends Seeder
{
    public function run(): void
    {
        $today = today()->toDateString();

        // 1. Paramètres (bornes définies en section 11.2 du cahier)
        $parametres = [
            'max_emprunts'             => '3',     // RM2
            'delai_retrait_heures'     => '48',    // RM8
            'seuil_retard_leger_jours' => '7',     // RM9
            'duree_exclusion_jours'    => '15',    // RM10, RM11
            'nb_prolongations'         => '1',     // RM6
            'duree_prolongation_jours' => '14',    // RM6
        ];

        foreach ($parametres as $cle => $valeur) {
            Parametre::updateOrCreate(
                ['cle' => $cle],
                ['valeur' => $valeur, 'updated_at' => now()],
            );
        }

        // CreatedAt n'existe pas sur la table parametres (cle PK, updated_at seulement).

        // 2. Catégories (durée de prêt RM3)
        $categorieRoman = Categorie::updateOrCreate(
            ['nom' => 'Roman'],
            ['duree_pret_jours' => 14],
        );
        $categorieInformatique = Categorie::updateOrCreate(
            ['nom' => 'Informatique'],
            ['duree_pret_jours' => 14],
        );
        $categorieHistoire = Categorie::updateOrCreate(
            ['nom' => 'Histoire'],
            ['duree_pret_jours' => 14],
        );

        // 3. Auteurs
        $auteurHugo = Auteur::updateOrCreate(['nom' => 'Victor Hugo']);
        $auteurCamus = Auteur::updateOrCreate(['nom' => 'Albert Camus']);
        $auteurMoliere = Auteur::updateOrCreate(['nom' => 'Molière']);
        $auteurDubois = Auteur::updateOrCreate(['nom' => 'Jean Dubois']);

        // 4. Ouvrages (cote et ISBN uniques, RM F-CAT-01)
        $misSerables = Livre::updateOrCreate(
            ['cote' => 'ROM-HUG-001'],
            [
                'isbn' => '978-2-07-040945-7',
                'titre' => 'Les Misérables',
                'editeur' => 'Gallimard',
                'annee' => 1862,
                'categorie_id' => $categorieRoman->id,
            ],
        );
        $misSerables->auteurs()->syncWithoutDetaching([$auteurHugo->id]);

        $etranger = Livre::updateOrCreate(
            ['cote' => 'ROM-CAM-001'],
            [
                'isbn' => '978-2-07-036002-7',
                'titre' => "L'Étranger",
                'editeur' => 'Gallimard',
                'annee' => 1942,
                'categorie_id' => $categorieRoman->id,
            ],
        );
        $etranger->auteurs()->syncWithoutDetaching([$auteurCamus->id]);

        $tartuffe = Livre::updateOrCreate(
            ['cote' => 'ROM-MOL-001'],
            [
                'isbn' => '978-2-07-032600-1',
                'titre' => 'Tartuffe',
                'editeur' => 'Gallimard',
                'annee' => 1664,
                'categorie_id' => $categorieHistoire->id,
            ],
        );
        $tartuffe->auteurs()->syncWithoutDetaching([$auteurMoliere->id]);

        $biblioNumerique = Livre::updateOrCreate(
            ['cote' => 'INF-DUB-001'],
            [
                'isbn' => '978-2-10-054321-0',
                'titre' => 'Concevoir une bibliothèque numérique',
                'editeur' => 'Dunod',
                'annee' => 2020,
                'categorie_id' => $categorieInformatique->id,
            ],
        );
        $biblioNumerique->auteurs()->syncWithoutDetaching([$auteurDubois->id]);

        // 5. Exemplaires (code à barres unique, état et statut gérés par le système)
        $exemplaires = [
            ['code_barre' => 'EX-001', 'livre_id' => $misSerables->id, 'etat' => 'bon', 'statut' => 'disponible'],
            ['code_barre' => 'EX-002', 'livre_id' => $misSerables->id, 'etat' => 'neuf', 'statut' => 'disponible'],
            ['code_barre' => 'EX-003', 'livre_id' => $etranger->id, 'etat' => 'bon', 'statut' => 'disponible'],
            ['code_barre' => 'EX-004', 'livre_id' => $tartuffe->id, 'etat' => 'abîme', 'statut' => 'disponible'],
            ['code_barre' => 'EX-005', 'livre_id' => $biblioNumerique->id, 'etat' => 'neuf', 'statut' => 'disponible'],
        ];

        foreach ($exemplaires as $exemplaire) {
            Exemplaire::updateOrCreate(
                ['code_barre' => $exemplaire['code_barre']],
                array_merge($exemplaire, ['updated_at' => now()]),
            );
        }

        // 6. Comptes du personnel
        $admin = User::updateOrCreate(
            ['email' => 'admin@biblio.fr'],
            [
                'name' => 'Administrateur',
                'nom' => 'Administrateur',
                'mot_de_passe' => Hash::make('Admin1234'),
                'role' => 'administrateur',
                'actif' => true,
                'doit_changer_mdp' => false,
            ],
        );
        $bibliothecaire = User::updateOrCreate(
            ['email' => 'biblio@biblio.fr'],
            [
                'name' => 'Bibliothécaire',
                'nom' => 'Bibliothécaire',
                'mot_de_passe' => Hash::make('Biblio1234'),
                'role' => 'bibliothecaire',
                'actif' => true,
                'doit_changer_mdp' => false,
            ],
        );

        // 7. Adhérents (e-mail NULL = pas de compte en ligne encore, F-AUTH-08)
        $adhYoussef = Adherent::updateOrCreate(
            ['numero_adherent' => 'ADH-001'],
            [
                'nom' => 'Alami',
                'prenom' => 'Youssef',
                'email' => 'youssef@example.test',
                'mot_de_passe' => null,
                'statut' => 'actif',
                'telephone' => '0600000001',
                'adresse' => '1 rue des Roses, Rabat',
                'date_adhesion' => $today,
                'doit_changer_mdp' => true,
            ],
        );
        $adhSalma = Adherent::updateOrCreate(
            ['numero_adherent' => 'ADH-002'],
            [
                'nom' => 'Bennani',
                'prenom' => 'Salma',
                'email' => 'salma@example.test',
                'mot_de_passe' => Hash::make('Adh1234'),
                'statut' => 'actif',
                'telephone' => '0600000002',
                'adresse' => '2 avenue des Palmiers, Rabat',
                'date_adhesion' => $today,
                'doit_changer_mdp' => false,
            ],
        );
        $adhOmar = Adherent::updateOrCreate(
            ['numero_adherent' => 'ADH-003'],
            [
                'nom' => 'Idrissi',
                'prenom' => 'Omar',
                'email' => 'omar@example.test',
                'mot_de_passe' => Hash::make('Adh1234'),
                'statut' => 'desactive',
                'telephone' => '0600000003',
                'adresse' => '3 place de la Gare, Rabat',
                'date_adhesion' => $today,
                'doit_changer_mdp' => false,
            ],
        );

        // 8. Sanction : Omar est exclu (exclusion non levée, date fin dans le futur)
        Sanction::updateOrCreate(
            ['adherent_id' => $adhOmar->id, 'type' => 'exclusion'],
            [
                'emprunt_id' => null,
                'date_debut' => $today,
                'date_fin' => now()->addDays(10)->toDateString(),
                'motif' => 'Retard grave de plus de 7 jours sur un emprunt.',
                'levee' => false,
            ],
        );

        // 9. Emprunt en cours de Youssef (enregistré par le bibliothécaire au guichet)
        $exemplaireIndispo = Exemplaire::where('code_barre', 'EX-001')->first();
        $emprunt = Emprunt::updateOrCreate(
            ['adherent_id' => $adhYoussef->id, 'exemplaire_id' => $exemplaireIndispo->id, 'statut' => 'en_cours'],
            [
                'type' => 'guichet',
                'date_emprunt' => now()->subDays(3),
                'date_retour_prevue' => now()->addDays(11),
                'date_retour_effective' => null,
                'nb_prolongations' => 0,
                'statut' => 'en_cours',
                'pret_par' => $bibliothecaire->id,
                'retour_par' => null,
            ],
        );
        $exemplaireIndispo->update(['statut' => 'emprunte']);

        // 10. Réservation en attente de Salma sur un ouvrage
        Reservation::updateOrCreate(
            ['adherent_id' => $adhSalma->id, 'livre_id' => $etranger->id, 'statut' => 'en_attente'],
            [
                'exemplaire_id' => null,
                'date_reservation' => now(),
                'rang' => 1,
                'statut' => 'en_attente',
                'date_notification' => null,
                'date_limite_retrait' => null,
            ],
        );

        // 11. Notification de bienvenue
        Notification::updateOrCreate(
            ['adherent_id' => $adhYoussef->id, 'message' => 'Bienvenue dans notre bibliothèque !'],
            ['type' => 'disponible', 'lue' => false],
        );
    }
}
