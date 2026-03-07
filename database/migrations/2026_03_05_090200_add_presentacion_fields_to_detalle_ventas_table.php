<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalle_ventas', function (Blueprint $table) {
            $table->foreignId('presentacion_id')->nullable()->after('producto_id')->constrained('producto_presentaciones');
            $table->string('presentacion_codigo', 30)->nullable()->after('presentacion_id');
            $table->string('presentacion_nombre', 60)->nullable()->after('presentacion_codigo');
            $table->decimal('factor_presentacion', 12, 4)->nullable()->after('presentacion_nombre');
            $table->decimal('cantidad_presentacion', 12, 4)->nullable()->after('cantidad');
            $table->decimal('precio_unitario_presentacion', 12, 4)->nullable()->after('precio_unitario');
        });

        DB::statement("
            UPDATE detalle_ventas dv
            LEFT JOIN producto_presentaciones pp
                ON pp.producto_id = dv.producto_id
                AND pp.es_base = 1
            SET
                dv.presentacion_id = pp.id,
                dv.presentacion_codigo = COALESCE(pp.codigo, 'unidad'),
                dv.presentacion_nombre = COALESCE(pp.nombre, 'UND'),
                dv.factor_presentacion = 1,
                dv.cantidad_presentacion = dv.cantidad,
                dv.precio_unitario_presentacion = dv.precio_unitario
            WHERE dv.presentacion_id IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('detalle_ventas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('presentacion_id');
            $table->dropColumn([
                'presentacion_codigo',
                'presentacion_nombre',
                'factor_presentacion',
                'cantidad_presentacion',
                'precio_unitario_presentacion',
            ]);
        });
    }
};

