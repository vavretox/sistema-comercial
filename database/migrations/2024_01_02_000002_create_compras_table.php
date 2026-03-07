<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('proveedor_id')->constrained('proveedores');
            $table->foreignId('almacen_id')->constrained('almacenes');
            $table->date('fecha');
            $table->enum('estado', ['borrador','confirmada','anulada'])->default('borrador');
            $table->decimal('subtotal',12,2)->default(0);
            $table->decimal('impuesto',12,2)->default(0);
            $table->decimal('total',12,2)->default(0);
            $table->foreignId('created_by')->constrained('users');            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compras');
    }
};

