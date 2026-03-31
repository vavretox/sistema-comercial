<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'user_type')) {
            return;
        }

        DB::statement("UPDATE users SET user_type = 'DISTRIBUIDOR' WHERE user_type = 'REPARTIDOS'");
        DB::statement("UPDATE users SET user_type = 'ALMACENES' WHERE user_type = 'ALMACENERO'");
        DB::statement("UPDATE users SET user_type = 'OPERADOR' WHERE user_type IN ('AUDITOR', 'GERENCIA')");

        DB::statement("ALTER TABLE users MODIFY user_type ENUM('ADMINISTRADOR', 'OPERADOR', 'VENDEDOR', 'DISTRIBUIDOR', 'ALMACENES') NOT NULL DEFAULT 'OPERADOR'");
    }

    public function down(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'user_type')) {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY user_type ENUM('ADMINISTRADOR', 'VENDEDOR', 'REPARTIDOS', 'ALMACENERO', 'AUDITOR', 'GERENCIA', 'OPERADOR') NOT NULL DEFAULT 'OPERADOR'");
        DB::statement("UPDATE users SET user_type = 'REPARTIDOS' WHERE user_type = 'DISTRIBUIDOR'");
        DB::statement("UPDATE users SET user_type = 'ALMACENERO' WHERE user_type = 'ALMACENES'");
    }
};
