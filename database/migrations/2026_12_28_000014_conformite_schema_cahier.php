<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->supprimerTriggersEmailCroises();

        Schema::table('users', function (Blueprint $table) {
            $table->string('nom', 100)->nullable(false)->change();
        });

        Schema::table('adherents', function (Blueprint $table) {
            $table->string('numero_adherent', 30)->nullable(false)->change();
            $table->date('date_adhesion')->nullable(false)->change();
        });

        $this->recreerTriggersEmailCroises();
    }

    public function down(): void
    {
        $this->supprimerTriggersEmailCroises();

        Schema::table('adherents', function (Blueprint $table) {
            $table->date('date_adhesion')->nullable()->change();
            $table->string('numero_adherent', 30)->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nom', 100)->nullable()->change();
        });

        $this->recreerTriggersEmailCroises();
    }

    protected function supprimerTriggersEmailCroises(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS adherents_email_not_in_users');
        DB::statement('DROP TRIGGER IF EXISTS adherents_email_not_in_users_update');
        DB::statement('DROP TRIGGER IF EXISTS users_email_not_in_adherents');
        DB::statement('DROP TRIGGER IF EXISTS users_email_not_in_adherents_update');
    }

    protected function recreerTriggersEmailCroises(): void
    {
        DB::statement(<<<'SQL'
CREATE TRIGGER adherents_email_not_in_users
BEFORE INSERT ON adherents
FOR EACH ROW
BEGIN
  SELECT RAISE(ABORT, 'Cet email est déjà utilisé par un compte personnel.')
  WHERE EXISTS (SELECT 1 FROM users WHERE email = NEW.email);
END;
SQL
        );

        DB::statement(<<<'SQL'
CREATE TRIGGER adherents_email_not_in_users_update
BEFORE UPDATE ON adherents
FOR EACH ROW
BEGIN
  SELECT RAISE(ABORT, 'Cet email est déjà utilisé par un compte personnel.')
  WHERE EXISTS (SELECT 1 FROM users WHERE email = NEW.email);
END;
SQL
        );

        DB::statement(<<<'SQL'
CREATE TRIGGER users_email_not_in_adherents
BEFORE INSERT ON users
FOR EACH ROW
BEGIN
  SELECT RAISE(ABORT, 'Cet email est déjà utilisé par un compte adhérent.')
  WHERE EXISTS (SELECT 1 FROM adherents WHERE email = NEW.email);
END;
SQL
        );

        DB::statement(<<<'SQL'
CREATE TRIGGER users_email_not_in_adherents_update
BEFORE UPDATE ON users
FOR EACH ROW
BEGIN
  SELECT RAISE(ABORT, 'Cet email est déjà utilisé par un compte adhérent.')
  WHERE EXISTS (SELECT 1 FROM adherents WHERE email = NEW.email);
END;
SQL
        );
    }
};
