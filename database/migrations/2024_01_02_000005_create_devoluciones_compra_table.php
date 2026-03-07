<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devoluciones_compra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->constrained('compras');
            $table->date('fecha');
            $table->decimal('total',12,2)->default(0);
            $table->text('motivo')->nullable();            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devoluciones_compra');
    }
};

