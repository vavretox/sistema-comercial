<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('producto_presentaciones')
            ->where('codigo', 'java')
            ->update(['nombre' => 'BOLSA', 'updated_at' => now()]);

        DB::table('detalle_compras')
            ->where('presentacion_codigo', 'java')
            ->update(['presentacion_nombre' => 'BOLSA']);

        DB::table('detalle_ventas')
            ->where('presentacion_codigo', 'java')
            ->update(['presentacion_nombre' => 'BOLSA']);
    }

    public function down(): void
    {
        DB::table('producto_presentaciones')
            ->where('codigo', 'java')
            ->update(['nombre' => 'JAVA', 'updated_at' => now()]);

        DB::table('detalle_compras')
            ->where('presentacion_codigo', 'java')
            ->update(['presentacion_nombre' => 'JAVA']);

        DB::table('detalle_ventas')
            ->where('presentacion_codigo', 'java')
            ->update(['presentacion_nombre' => 'JAVA']);
    }
};

