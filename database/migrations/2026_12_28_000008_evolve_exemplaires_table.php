<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exemplaires', function (Blueprint $table) {
            $table->renameColumn('code', 'code_barre');
        });

        Schema::table('exemplaires', function (Blueprint $table) {
            $table->enum('etat', ['neuf', 'bon', 'abîme'])->default('bon')->after('code_barre');
        });
    }

    public function down(): void
    {
        Schema::table('exemplaires', function (Blueprint $table) {
            $table->dropColumn('etat');
            $table->renameColumn('code_barre', 'code');
        });
    }
};
