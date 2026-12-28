<?php

use App\Console\Commands\DetecterRetardsCommand;
use App\Console\Commands\ExpirerReservationsCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tâches planifiées du cahier des charges (F-SAN-01, F-RES-03).
Artisan::command('biblio:detecter-retards', function () {
    $commande = app(DetecterRetardsCommand::class);
    $commande->setLaravel(app());

    return $commande->run(new \Symfony\Component\Console\Input\ArrayInput([]),
                          new \Symfony\Component\Console\Output\BufferedOutput());
})->description('Détecte quotidiennement les emprunts en retard et applique les sanctions.');

Artisan::command('biblio:expirer-reservations', function () {
    $commande = app(ExpirerReservationsCommand::class);
    $commande->setLaravel(app());

    return $commande->run(new \Symfony\Component\Console\Input\ArrayInput([]),
                          new \Symfony\Component\Console\Output\BufferedOutput());
})->description('Expire les réservations non retirées dans le délai et fait monter la file d\'attente.');
