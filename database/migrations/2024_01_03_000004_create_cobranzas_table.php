<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cobranzas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->constrained('ventas');
            $table->date('fecha');
            $table->decimal('monto',12,2);
            $table->string('metodo')->nullable();
            $table->text('observacion')->nullable();            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cobranzas');
    }
};

