<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE productos MODIFY estado ENUM('activo','inactivo','descontinuado') NOT NULL DEFAULT 'activo'");
    }

    public function down(): void
    {
        DB::statement("UPDATE productos SET estado='inactivo' WHERE estado='descontinuado'");
        DB::statement("ALTER TABLE productos MODIFY estado ENUM('activo','inactivo') NOT NULL DEFAULT 'activo'");
    }
};

