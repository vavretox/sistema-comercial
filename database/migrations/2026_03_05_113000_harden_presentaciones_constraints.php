<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalle_compras', function (Blueprint $table) {
            $table->index(['producto_id', 'presentacion_id'], 'dc_producto_presentacion_idx');
        });

        Schema::table('detalle_ventas', function (Blueprint $table) {
            $table->index(['producto_id', 'presentacion_id'], 'dv_producto_presentacion_idx');
        });

        // MySQL 8+ aplica CHECK; en versiones viejas se ignora sin romper migracion.
        DB::statement('ALTER TABLE producto_presentaciones ADD CONSTRAINT chk_presentaciones_factor_pos CHECK (factor_unidades > 0)');
    }

    public function down(): void
    {
        try {
            DB::statement('ALTER TABLE producto_presentaciones DROP CHECK chk_presentaciones_factor_pos');
        } catch (\Throwable) {
            // Compatibilidad con motores que no soportan DROP CHECK.
        }

        Schema::table('detalle_ventas', function (Blueprint $table) {
            $table->dropIndex('dv_producto_presentacion_idx');
        });

        Schema::table('detalle_compras', function (Blueprint $table) {
            $table->dropIndex('dc_producto_presentacion_idx');
        });
    }
};

