<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('cliente_id')->constrained('clientes');
            $table->foreignId('distribuidor_id')->nullable()->constrained('users');
            $table->date('fecha');
            $table->enum('estado',['pendiente','asignado','en_ruta','entregado','cobrado','anulado'])->default('pendiente');
            $table->decimal('total',12,2)->default(0);            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};

