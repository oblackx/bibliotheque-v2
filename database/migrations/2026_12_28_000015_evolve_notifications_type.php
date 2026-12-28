<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Étend l'énumération de la colonne notifications.type avec les types
     * nécessaires aux services (expiration de réservation, déclaration de perte).
     * SQLite ne modifiant pas les CHECK constraints, la table est reconstruite.
     */
    public function up(): void
    {
        Schema::create('notifications_new', function (Blueprint $table) {
            $table->id();
            $table->foreignId('adherent_id')->constrained();
            $table->string('message');
            $table->enum('type', ['disponible', 'retard', 'exclusion', 'fin_exclusion', 'expiration', 'perte']);
            $table->boolean('lue')->default(false);
            $table->timestamps();
        });

        DB::statement('INSERT INTO notifications_new (id, adherent_id, message, type, lue, created_at, updated_at)
            SELECT id, adherent_id, message, type, lue, created_at, updated_at FROM notifications');

        Schema::drop('notifications');
        Schema::rename('notifications_new', 'notifications');
    }

    public function down(): void
    {
        Schema::create('notifications_new', function (Blueprint $table) {
            $table->id();
            $table->foreignId('adherent_id')->constrained();
            $table->string('message');
            $table->enum('type', ['disponible', 'retard', 'exclusion', 'fin_exclusion']);
            $table->boolean('lue')->default(false);
            $table->timestamps();
        });

        DB::statement('INSERT INTO notifications_new (id, adherent_id, message, type, lue, created_at, updated_at)
            SELECT id, adherent_id, message, type, lue, created_at, updated_at FROM notifications');

        Schema::drop('notifications');
        Schema::rename('notifications_new', 'notifications');
    }
};
