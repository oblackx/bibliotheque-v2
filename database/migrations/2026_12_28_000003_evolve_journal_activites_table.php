<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_activites', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('users')->after('id');
            $table->foreignId('adherent_id')->nullable()->constrained('adherents')->after('user_id');
            $table->string('action')->index()->change();
            $table->string('table_cible')->nullable()->after('action');
            $table->unsignedBigInteger('cible_id')->nullable()->after('table_cible');
            $table->longText('details')->nullable()->after('cible_id');
            $table->string('adresse_ip', 45)->nullable()->after('details');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('journal_activites', function (Blueprint $table) {
            $table->dropIndex(['action']);
            $table->dropIndex(['created_at']);
            $table->dropForeign(['user_id']);
            $table->dropForeign(['adherent_id']);
            $table->dropColumn([
                'user_id', 'adherent_id', 'table_cible', 'cible_id', 'details', 'adresse_ip',
            ]);
            $table->string('action')->change();
        });
    }
};
