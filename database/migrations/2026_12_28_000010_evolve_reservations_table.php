<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn('date_reservation');
            $table->dateTime('date_reservation');
            $table->foreignId('exemplaire_id')->nullable()->constrained();
            $table->integer('rang');
            $table->enum('statut', ['en_attente', 'notifiee', 'honoree', 'annulee', 'expiree'])->default('en_attente');
            $table->dateTime('date_notification')->nullable();
            $table->dateTime('date_limite_retrait')->nullable();
            $table->index(['adherent_id', 'livre_id', 'statut'])->name('reservations_adherent_livre_statut_index');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex('reservations_adherent_livre_statut_index');
            $table->dropForeign(['exemplaire_id']);
            $table->dropColumn(['exemplaire_id', 'rang', 'statut', 'date_notification', 'date_limite_retrait', 'date_reservation']);
            $table->date('date_reservation');
        });
    }
};
