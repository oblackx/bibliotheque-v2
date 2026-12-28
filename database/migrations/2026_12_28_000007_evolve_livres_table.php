<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // L'autheur passe en N:N via la table pivot livre_auteur.
        Schema::table('livres', function (Blueprint $table) {
            $table->dropForeign(['auteur_id']);
            $table->dropColumn('auteur_id');
        });

        Schema::table('livres', function (Blueprint $table) {
            $table->string('cote')->unique();
            $table->string('isbn')->nullable()->unique();
            $table->string('editeur')->nullable();
            $table->smallInteger('annee')->nullable();
            $table->index('titre');
        });
    }

    public function down(): void
    {
        Schema::table('livres', function (Blueprint $table) {
            $table->dropIndex('livres_titre_index');
            $table->dropUnique('livres_isbn_unique');
            $table->dropUnique('livres_cote_unique');
            $table->dropColumn(['cote', 'isbn', 'editeur', 'annee']);
            $table->foreignId('auteur_id')->constrained();
        });
    }
};
