<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sanctions', function (Blueprint $table) {
            $table->enum('type', ['avertissement', 'exclusion']);
            $table->date('date_debut');
            $table->date('date_fin')->nullable()->change();
            $table->foreignId('emprunt_id')->nullable()->constrained();
            $table->boolean('levee')->default(false);
            $table->foreignId('levee_par')->nullable()->constrained('users');
            $table->dateTime('date_levee')->nullable();
            $table->string('motif_levee', 255)->nullable();
            $table->unique(['emprunt_id', 'type'])->name('sanctions_emprunt_type_unique');
        });
    }

    public function down(): void
    {
        Schema::table('sanctions', function (Blueprint $table) {
            $table->dropUnique('sanctions_emprunt_type_unique');
            $table->dropForeign(['levee_par']);
            $table->dropForeign(['emprunt_id']);
            $table->dropColumn(['type', 'date_debut', 'date_fin', 'emprunt_id', 'levee', 'levee_par', 'date_levee', 'motif_levee']);
            $table->date('date_fin');
        });
    }
};
