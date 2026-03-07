<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_solicitudes_compra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_compra_id')->constrained('solicitudes_compra')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos');
            $table->decimal('cantidad_sugerida', 12, 4);
            $table->decimal('stock_actual', 12, 4)->default(0);
            $table->decimal('stock_minimo', 12, 4)->default(0);
            $table->text('observacion')->nullable();
            $table->timestamps();
            $table->unique(['solicitud_compra_id', 'producto_id'], 'det_sol_comp_prod_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_solicitudes_compra');
    }
};
