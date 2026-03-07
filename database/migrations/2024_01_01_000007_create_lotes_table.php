<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos');
            $table->foreignId('almacen_id')->constrained('almacenes');
            $table->string('numero_lote');
            $table->date('fecha_vencimiento')->nullable();
            $table->decimal('stock_disponible', 12, 4)->default(0);
            $table->decimal('costo_unitario', 12, 4)->default(0);
            $table->timestamps();
            $table->unique(['producto_id','almacen_id','numero_lote']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lotes');
    }
};

