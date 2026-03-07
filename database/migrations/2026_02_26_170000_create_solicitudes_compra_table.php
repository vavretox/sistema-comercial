<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_compra', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('almacen_id')->nullable()->constrained('almacenes');
            $table->enum('estado', ['pendiente', 'aprobado', 'rechazado'])->default('pendiente');
            $table->text('observacion')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('aprobado_by')->nullable()->constrained('users');
            $table->timestamp('aprobado_at')->nullable();
            $table->foreignId('rechazado_by')->nullable()->constrained('users');
            $table->timestamp('rechazado_at')->nullable();
            $table->text('motivo_rechazo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_compra');
    }
};

