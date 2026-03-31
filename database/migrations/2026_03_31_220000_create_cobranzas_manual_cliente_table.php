<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cobranzas_manual_cliente', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->date('fecha');
            $table->decimal('monto', 12, 2);
            $table->string('metodo', 80)->nullable();
            $table->foreignId('cuenta_cobro_id')->nullable()->constrained('cuentas_cobro')->nullOnDelete();
            $table->text('observacion')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['cliente_id', 'fecha'], 'cobranzas_manual_cliente_cliente_fecha_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cobranzas_manual_cliente');
    }
};
