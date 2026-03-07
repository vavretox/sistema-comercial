<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_devoluciones_venta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('devolucion_venta_id')->constrained('devoluciones_venta')->cascadeOnDelete();
            $table->enum('tipo_linea', ['devuelto', 'cambio']);
            $table->foreignId('producto_id')->constrained('productos');
            $table->decimal('cantidad', 12, 4);
            $table->decimal('precio_unitario', 12, 4)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->text('observacion')->nullable();
            $table->timestamps();

            $table->index(['devolucion_venta_id', 'tipo_linea'], 'idx_dev_venta_tipo_linea');
            $table->index(['producto_id', 'tipo_linea'], 'idx_dev_venta_producto_tipo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_devoluciones_venta');
    }
};

