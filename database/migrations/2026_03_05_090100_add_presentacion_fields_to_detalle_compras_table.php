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
            $table->foreignId('presentacion_id')->nullable()->after('producto_id')->constrained('producto_presentaciones');
            $table->string('presentacion_codigo', 30)->nullable()->after('presentacion_id');
            $table->string('presentacion_nombre', 60)->nullable()->after('presentacion_codigo');
            $table->decimal('factor_presentacion', 12, 4)->nullable()->after('presentacion_nombre');
            $table->decimal('cantidad_presentacion', 12, 4)->nullable()->after('cantidad');
            $table->decimal('costo_unitario_presentacion', 12, 4)->nullable()->after('costo_unitario');
        });

        DB::statement("
            UPDATE detalle_compras dc
            LEFT JOIN producto_presentaciones pp
                ON pp.producto_id = dc.producto_id
                AND pp.es_base = 1
            SET
                dc.presentacion_id = pp.id,
                dc.presentacion_codigo = COALESCE(pp.codigo, 'unidad'),
                dc.presentacion_nombre = COALESCE(pp.nombre, 'UND'),
                dc.factor_presentacion = 1,
                dc.cantidad_presentacion = dc.cantidad,
                dc.costo_unitario_presentacion = dc.costo_unitario
            WHERE dc.presentacion_id IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('detalle_compras', function (Blueprint $table) {
            $table->dropConstrainedForeignId('presentacion_id');
            $table->dropColumn([
                'presentacion_codigo',
                'presentacion_nombre',
                'factor_presentacion',
                'cantidad_presentacion',
                'costo_unitario_presentacion',
            ]);
        });
    }
};

