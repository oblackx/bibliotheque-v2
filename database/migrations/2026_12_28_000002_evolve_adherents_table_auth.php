<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('adherents', function (Blueprint $table) {
            $table->string('mot_de_passe')->nullable()->after('email');
            $table->enum('statut', ['actif', 'desactive'])->default('actif')->after('mot_de_passe');
            $table->string('numero_adherent')->unique()->nullable()->after('statut');
            $table->string('telephone')->nullable()->after('numero_adherent');
            $table->text('adresse')->nullable()->after('telephone');
            $table->date('date_adhesion')->nullable()->after('adresse');
            $table->boolean('doit_changer_mdp')->default(false)->after('date_adhesion');
        });
    }

    public function down(): void
    {
        Schema::table('adherents', function (Blueprint $table) {
            $table->dropColumn([
                'mot_de_passe', 'statut', 'numero_adherent', 'telephone',
                'adresse', 'date_adhesion', 'doit_changer_mdp',
            ]);
        });
    }
};
