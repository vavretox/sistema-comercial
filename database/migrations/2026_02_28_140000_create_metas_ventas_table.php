<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metas_ventas', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('anio');
            $table->unsignedTinyInteger('mes');
            $table->enum('scope_type', ['vendedor', 'ruta']);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ruta_venta_id')->nullable()->constrained('rutas_ventas')->nullOnDelete();
            $table->decimal('meta_monto_ventas', 14, 2)->default(0);
            $table->decimal('meta_monto_cobranzas', 14, 2)->default(0);
            $table->unsignedInteger('meta_clientes_visitados')->default(0);
            $table->string('observacion', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['anio', 'mes', 'scope_type', 'user_id', 'ruta_venta_id'],
                'metas_ventas_scope_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metas_ventas');
    }
};
