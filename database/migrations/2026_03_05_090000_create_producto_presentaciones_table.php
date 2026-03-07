<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('producto_presentaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->string('codigo', 30);
            $table->string('nombre', 60);
            $table->decimal('factor_unidades', 12, 4)->default(1);
            $table->decimal('precio_venta_referencia', 12, 4)->nullable();
            $table->boolean('es_base')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['producto_id', 'codigo']);
        });

        $ahora = now();
        $baseRows = DB::table('productos')
            ->leftJoin('unidades_medida', 'unidades_medida.id', '=', 'productos.unidad_medida_id')
            ->select([
                'productos.id as producto_id',
                DB::raw("'unidad' as codigo"),
                DB::raw("COALESCE(NULLIF(unidades_medida.abreviatura, ''), 'UND') as nombre"),
                DB::raw('1 as factor_unidades'),
                'productos.precio_venta_minorista as precio_venta_referencia',
                DB::raw('1 as es_base'),
                DB::raw('1 as activo'),
            ])
            ->get()
            ->map(function ($row) use ($ahora) {
                return [
                    'producto_id' => (int) $row->producto_id,
                    'codigo' => (string) $row->codigo,
                    'nombre' => strtoupper((string) $row->nombre),
                    'factor_unidades' => 1,
                    'precio_venta_referencia' => $row->precio_venta_referencia,
                    'es_base' => true,
                    'activo' => true,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ];
            })
            ->all();

        foreach (array_chunk($baseRows, 500) as $chunk) {
            DB::table('producto_presentaciones')->insert($chunk);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('producto_presentaciones');
    }
};

