<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos_proveedores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->nullable()->constrained('compras');
            $table->foreignId('proveedor_id')->constrained('proveedores');
            $table->date('fecha');
            $table->decimal('monto',12,2);
            $table->string('metodo')->nullable();
            $table->text('observacion')->nullable();            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_proveedores');
    }
};

