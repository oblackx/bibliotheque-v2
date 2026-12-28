<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('password', 'mot_de_passe');
            $table->string('nom')->default('')->after('id');
            $table->enum('role', ['administrateur', 'bibliothecaire'])->default('bibliothecaire')->after('nom');
            $table->boolean('actif')->default(true)->after('role');
            $table->boolean('doit_changer_mdp')->default(false)->after('actif');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nom', 'role', 'actif', 'doit_changer_mdp']);
            $table->renameColumn('mot_de_passe', 'password');
        });
    }
};
