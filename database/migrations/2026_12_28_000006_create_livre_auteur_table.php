<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auteurs', function (Blueprint $table) {
            $table->index('nom')->name('auteurs_nom_index');
        });

        Schema::create('livre_auteur', function (Blueprint $table) {
            $table->foreignId('livre_id')->constrained()->cascadeOnDelete();
            $table->foreignId('auteur_id')->constrained()->cascadeOnDelete();
            $table->primary(['livre_id', 'auteur_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('livre_auteur');
        Schema::table('auteurs', function (Blueprint $table) {
            $table->dropIndex('auteurs_nom_index');
        });
    }
};
