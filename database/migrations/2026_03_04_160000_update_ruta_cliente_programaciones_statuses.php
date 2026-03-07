<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("UPDATE ruta_cliente_programaciones SET estado = 'realizada' WHERE estado = 'cumplida'");

        DB::statement("
            ALTER TABLE ruta_cliente_programaciones
            MODIFY estado ENUM('pendiente', 'en_progreso', 'realizada', 'no_realizada', 'omitida')
            NOT NULL DEFAULT 'pendiente'
        ");
    }

    public function down(): void
    {
        DB::statement("UPDATE ruta_cliente_programaciones SET estado = 'cumplida' WHERE estado = 'realizada'");
        DB::statement("UPDATE ruta_cliente_programaciones SET estado = 'pendiente' WHERE estado = 'no_realizada'");

        DB::statement("
            ALTER TABLE ruta_cliente_programaciones
            MODIFY estado ENUM('pendiente', 'en_progreso', 'cumplida', 'omitida')
            NOT NULL DEFAULT 'pendiente'
        ");
    }
};
