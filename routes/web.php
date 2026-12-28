<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\AdherentController;
use App\Http\Controllers\AuteurController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategorieController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\EspaceAdherentController;
use App\Http\Controllers\StatistiqueController;
use App\Http\Controllers\LivreController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ParametreController;
use App\Http\Controllers\EmpruntController;
use App\Http\Controllers\ExemplaireController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SanctionController;
use Illuminate\Support\Facades\Route;

// Connexion (publique, rate-limitée dans AuthController)
Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store']);
Route::post('/logout', [AuthController::class, 'destroy']);

// Zone authentifiée
Route::middleware('auth')->group(function () {
    Route::get('/', [AccueilController::class, 'index'])->name('accueil');

    // ---------- Catalogue (lecture + réservation, ouvert aux adhérents) ----------
    Route::get('/catalogue', [CatalogueController::class, 'index'])->name('catalogue.index');
    Route::get('/catalogue/{livre}', [CatalogueController::class, 'show'])->name('catalogue.show');
    Route::post('/catalogue/{livre}/reserver', [CatalogueController::class, 'reserver'])->name('catalogue.reserver');

    // ---------- Espace adhérent (garde adherent uniquement) ----------
    Route::middleware('check.role:adherent')->group(function () {
        Route::get('/espace-adherent', [EspaceAdherentController::class, 'index'])->name('espace.adherent');
        Route::get('/espace-adherent/emprunts', [EspaceAdherentController::class, 'mesEmprunts'])->name('espace.adherent.emprunts');
        Route::post('/espace-adherent/emprunts/{emprunt}/prolonger', [EspaceAdherentController::class, 'prolonger'])->name('espace.adherent.emprunts.prolonger');
        Route::get('/espace-adherent/reservations', [EspaceAdherentController::class, 'mesReservations'])->name('espace.adherent.reservations');
        Route::post('/espace-adherent/reservations/{reservation}/annuler', [EspaceAdherentController::class, 'annulerReservation'])->name('espace.adherent.reservations.annuler');
        Route::get('/espace-adherent/sanctions', [EspaceAdherentController::class, 'mesSanctions'])->name('espace.adherent.sanctions');
        Route::get('/espace-adherent/notifications', [EspaceAdherentController::class, 'mesNotifications'])->name('espace.adherent.notifications');
        Route::post('/espace-adherent/notifications/{notification}/lue', [EspaceAdherentController::class, 'marquerLue'])->name('espace.adherent.notifications.lue');
        Route::get('/espace-adherent/notifications/non-lues', [EspaceAdherentController::class, 'compterNonLues'])->name('espace.adherent.notifications.non-lues');
        Route::get('/espace-adherent/profil', [EspaceAdherentController::class, 'profil'])->name('espace.adherent.profil');
    });

    // ---------- Gestion personnel (administrateur / bibliothécaire) ----------
    Route::middleware('check.role:administrateur,bibliothecaire')->group(function () {
        Route::get('/livres/export', [AccueilController::class, 'exporter'])->name('livres.export');

        // Auteur
        Route::get('/auteurs', [AuteurController::class, 'index'])->name('auteurs.index');
        Route::get('/auteurs/create', [AuteurController::class, 'create'])->name('auteurs.create');
        Route::post('/auteurs', [AuteurController::class, 'store'])->name('auteurs.store');
        Route::get('/auteurs/{id}/edit', [AuteurController::class, 'edit'])->name('auteurs.edit');
        Route::put('/auteurs/{id}', [AuteurController::class, 'update'])->name('auteurs.update');
        Route::delete('/auteurs/{id}', [AuteurController::class, 'destroy'])->name('auteurs.destroy');

        // Categorie
        Route::get('/categories', [CategorieController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [CategorieController::class, 'create'])->name('categories.create');
        Route::post('/categories', [CategorieController::class, 'store'])->name('categories.store');
        Route::get('/categories/{id}/edit', [CategorieController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{id}', [CategorieController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{id}', [CategorieController::class, 'destroy'])->name('categories.destroy');

        // Adherent
        Route::get('/adherents', [AdherentController::class, 'index'])->name('adherents.index');
        Route::get('/adherents/create', [AdherentController::class, 'create'])->name('adherents.create');
        Route::post('/adherents', [AdherentController::class, 'store'])->name('adherents.store');
        Route::get('/adherents/{id}/edit', [AdherentController::class, 'edit'])->name('adherents.edit');
        Route::put('/adherents/{id}', [AdherentController::class, 'update'])->name('adherents.update');
        Route::delete('/adherents/{id}', [AdherentController::class, 'destroy'])->name('adherents.destroy');

        // Livre
        Route::get('/livres', [LivreController::class, 'index'])->name('livres.index');
        Route::get('/livres/create', [LivreController::class, 'create'])->name('livres.create');
        Route::post('/livres', [LivreController::class, 'store'])->name('livres.store');
        Route::get('/livres/{id}/edit', [LivreController::class, 'edit'])->name('livres.edit');
        Route::put('/livres/{id}', [LivreController::class, 'update'])->name('livres.update');
        Route::delete('/livres/{id}', [LivreController::class, 'destroy'])->name('livres.destroy');

        // Notification
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/create', [NotificationController::class, 'create'])->name('notifications.create');
        Route::post('/notifications', [NotificationController::class, 'store'])->name('notifications.store');
        Route::get('/notifications/{id}/edit', [NotificationController::class, 'edit'])->name('notifications.edit');
        Route::put('/notifications/{id}', [NotificationController::class, 'update'])->name('notifications.update');
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

        // Parametre (réservé administrateur)
        Route::middleware('check.role:administrateur')->group(function () {
            Route::get('/parametres', [ParametreController::class, 'index'])->name('parametres.index');
            Route::get('/parametres/create', [ParametreController::class, 'create'])->name('parametres.create');
            Route::post('/parametres', [ParametreController::class, 'store'])->name('parametres.store');
            Route::get('/parametres/{id}/edit', [ParametreController::class, 'edit'])->name('parametres.edit');
            Route::put('/parametres/{id}', [ParametreController::class, 'update'])->name('parametres.update');
            Route::delete('/parametres/{id}', [ParametreController::class, 'destroy'])->name('parametres.destroy');
        });

        // Exemplaire
        Route::get('/exemplaires', [ExemplaireController::class, 'index'])->name('exemplaires.index');
        Route::get('/exemplaires/create', [ExemplaireController::class, 'create'])->name('exemplaires.create');
        Route::post('/exemplaires', [ExemplaireController::class, 'store'])->name('exemplaires.store');
        Route::get('/exemplaires/{id}/edit', [ExemplaireController::class, 'edit'])->name('exemplaires.edit');
        Route::put('/exemplaires/{id}', [ExemplaireController::class, 'update'])->name('exemplaires.update');
        Route::delete('/exemplaires/{id}', [ExemplaireController::class, 'destroy'])->name('exemplaires.destroy');

        // Emprunt
        Route::get('/emprunts', [EmpruntController::class, 'index'])->name('emprunts.index');
        Route::get('/emprunts/create', [EmpruntController::class, 'create'])->name('emprunts.create');
        Route::post('/emprunts', [EmpruntController::class, 'store'])->name('emprunts.store');
        Route::post('/emprunts/{id}/retourner', [EmpruntController::class, 'retourner'])->name('emprunts.retourner');

        // Journal d'activité : LECTURE SEULE, réservé administrateur (RM17 / SEC-21)
        // AUCUNE route POST /journal : le journal est append-only, écrit uniquement par les services.
        Route::middleware('check.role:administrateur')->group(function () {
            Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');
        });

        // Sanction
        Route::get('/sanctions', [SanctionController::class, 'index'])->name('sanctions.index');
        Route::get('/sanctions/create', [SanctionController::class, 'create'])->name('sanctions.create');
        Route::post('/sanctions', [SanctionController::class, 'store'])->name('sanctions.store');
        Route::get('/sanctions/{id}/edit', [SanctionController::class, 'edit'])->name('sanctions.edit');
        Route::put('/sanctions/{id}', [SanctionController::class, 'update'])->name('sanctions.update');
        Route::delete('/sanctions/{id}', [SanctionController::class, 'destroy'])->name('sanctions.destroy');
        Route::post('/sanctions/{id}/lever', [SanctionController::class, 'lever'])->name('sanctions.lever');

        // Reservation
        Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::get('/reservations/create', [ReservationController::class, 'create'])->name('reservations.create');
        Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
        Route::get('/reservations/{id}/edit', [ReservationController::class, 'edit'])->name('reservations.edit');
        Route::put('/reservations/{id}', [ReservationController::class, 'update'])->name('reservations.update');
        Route::delete('/reservations/{id}', [ReservationController::class, 'destroy'])->name('reservations.destroy');
        Route::post('/reservations/{id}/confirmer-retrait', [ReservationController::class, 'confirmerRetrait'])->name('reservations.confirmer-retrait');
    });

    // ---------- Tableau de bord et statistiques (personnel) ----------
    Route::middleware(['check.role:administrateur,bibliothecaire', 'ensure.account.active', 'force.password.change'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [StatistiqueController::class, 'index'])->name('dashboard');
        Route::get('/statistiques/graphique-emprunts', [StatistiqueController::class, 'graphiqueEmpruntsParMois'])->name('statistiques.graphique');
        Route::get('/statistiques/export-csv', [StatistiqueController::class, 'exportCsv'])->name('statistiques.export-csv');
    });

    // Destinations post-connexion (stubs Phase 1, implémentés en Phase 5)
    Route::get('/bibliothecaire/dashboard', fn () => redirect()->route('admin.dashboard'))
        ->name('bibliothecaire.dashboard')
        ->middleware(['ensure.account.active', 'force.password.change', 'check.role:administrateur,bibliothecaire']);
    Route::get('/espace-adherent-legacy', fn () => redirect()->route('espace.adherent'))
        ->name('espace.adherent.legacy')
        ->middleware(['ensure.account.active', 'force.password.change', 'check.role:adherent']);
    Route::get('/password/change', fn () => 'Changement de mot de passe')
        ->name('password.change')
        ->middleware(['ensure.account.active', 'force.password.change']);
    Route::post('/password/change', fn () => back())
        ->name('password.update')
        ->middleware(['ensure.account.active', 'force.password.change']);
});
