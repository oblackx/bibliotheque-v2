<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // La cle devient la clé primaire (aucune colonne id auto-incrémentée).
        Schema::dropIfExists('parametres');

        Schema::create('parametres', function (Blueprint $table) {
            $table->string('cle', 60)->primary();
            $table->string('valeur', 255);
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parametres');

        Schema::create('parametres', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('valeur');
            $table->timestamps();
        });
    }
};
