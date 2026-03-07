<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distribucion_confirmaciones', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->index();
            $table->foreignId('vendedor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ruta_id')->nullable()->constrained('rutas_ventas')->nullOnDelete();
            $table->unsignedInteger('total_ventas')->default(0);
            $table->unsignedInteger('total_clientes')->default(0);
            $table->decimal('total_unidades', 14, 4)->default(0);
            $table->decimal('total_monto', 14, 2)->default(0);
            $table->string('observacion', 500)->nullable();
            $table->foreignId('confirmado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmado_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distribucion_confirmaciones');
    }
};
