<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_almacenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos');
            $table->foreignId('almacen_id')->constrained('almacenes');
            $table->decimal('stock_actual', 12, 4)->default(0);
            $table->decimal('stock_reservado', 12, 4)->default(0);
            $table->decimal('costo_promedio', 12, 4)->default(0);
            $table->unique(['producto_id', 'almacen_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_almacenes');
    }
};

