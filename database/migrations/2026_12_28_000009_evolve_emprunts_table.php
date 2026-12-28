<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emprunts', function (Blueprint $table) {
            $table->dropColumn('date_retour');
        });

        Schema::table('emprunts', function (Blueprint $table) {
            $table->dropColumn('date_emprunt');
            $table->dateTime('date_emprunt');
            $table->date('date_retour_prevue');
            $table->dateTime('date_retour_effective')->nullable();
            $table->tinyInteger('nb_prolongations')->default(0);
            $table->enum('statut', ['en_cours', 'rendu', 'perdu'])->default('en_cours');
            $table->enum('type', ['guichet', 'reservation']);
            $table->foreignId('pret_par')->constrained('users');
            $table->foreignId('retour_par')->nullable()->constrained('users');
        });
    }

    public function down(): void
    {
        Schema::table('emprunts', function (Blueprint $table) {
            $table->dropForeign(['pret_par_id']);
            $table->dropForeign(['retour_par_id']);
            $table->dropColumn(['type', 'pret_par', 'retour_par', 'statut', 'nb_prolongations', 'date_retour_effective', 'date_retour_prevue', 'date_emprunt']);
            $table->date('date_emprunt');
            $table->date('date_retour')->nullable();
        });
    }
};
