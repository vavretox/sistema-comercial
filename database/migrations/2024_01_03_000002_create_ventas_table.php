<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('cliente_id')->constrained('clientes');
            $table->foreignId('almacen_id')->constrained('almacenes');
            $table->unsignedBigInteger('caja_id')->nullable();
            $table->foreignId('vendedor_id')->constrained('users');
            $table->date('fecha');
            $table->enum('tipo', ['contado','credito'])->default('contado');
            $table->enum('estado', ['borrador','confirmada','anulada'])->default('borrador');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('descuento', 12, 2)->default(0);
            $table->decimal('impuesto', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('monto_pagado', 12, 2)->default(0);
            $table->decimal('saldo', 12, 2)->default(0);
            $table->text('observacion')->nullable();
            $table->string('motivo_anulacion')->nullable();
            $table->timestamp('anulada_at')->nullable();
            $table->foreignId('anulada_by')->nullable()->constrained('users');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas');
    }
};

