<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->smallInteger('duree_pret_jours')->default(14)->after('nom');
            $table->unique('nom')->name('categories_nom_unique');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique('categories_nom_unique');
            $table->dropColumn('duree_pret_jours');
        });
    }
};
