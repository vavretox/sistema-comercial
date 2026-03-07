<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kardex', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos');
            $table->foreignId('almacen_id')->constrained('almacenes');
            $table->foreignId('lote_id')->nullable()->constrained('lotes');
            $table->enum('tipo', ['IN','OUT','AJUSTE','TRANSFERENCIA','DEVOLUCION_COMPRA','DEVOLUCION_VENTA','INVENTARIO_INICIAL']);
            $table->string('documento_tipo')->nullable();
            $table->unsignedBigInteger('documento_id')->nullable();
            $table->decimal('cantidad', 12, 4);
            $table->decimal('costo_unitario', 12, 4);
            $table->decimal('costo_total', 12, 4);
            $table->decimal('stock_anterior', 12, 4);
            $table->decimal('stock_nuevo', 12, 4);
            $table->text('observacion')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('fecha');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kardex');
    }
};

