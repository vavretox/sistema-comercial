<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        if (! Schema::hasColumn('users', 'custom_user_type')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('custom_user_type', 80)->nullable()->after('user_type');
            });
        }

        DB::statement("ALTER TABLE users MODIFY user_type ENUM('ADMINISTRADOR', 'OPERADOR', 'VENDEDOR', 'DISTRIBUIDOR', 'ALMACENES', 'PERSONALIZADO') NOT NULL DEFAULT 'OPERADOR'");
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        DB::statement("UPDATE users SET user_type = 'OPERADOR', custom_user_type = NULL WHERE user_type = 'PERSONALIZADO'");
        DB::statement("ALTER TABLE users MODIFY user_type ENUM('ADMINISTRADOR', 'OPERADOR', 'VENDEDOR', 'DISTRIBUIDOR', 'ALMACENES') NOT NULL DEFAULT 'OPERADOR'");

        if (Schema::hasColumn('users', 'custom_user_type')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('custom_user_type');
            });
        }
    }
};
