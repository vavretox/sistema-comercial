<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ruta_cliente_programaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ruta_venta_id')->constrained('rutas_ventas')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('vendedor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('programado_para');
            $table->time('hora_estimada')->nullable();
            $table->unsignedInteger('orden')->default(0);
            $table->enum('estado', ['pendiente', 'en_progreso', 'cumplida', 'omitida'])->default('pendiente');
            $table->string('notas', 255)->nullable();
            $table->timestamps();

            $table->index(['ruta_venta_id', 'programado_para']);
            $table->index(['cliente_id', 'programado_para']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ruta_cliente_programaciones');
    }
};
