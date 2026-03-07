<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arqueos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caja_id')->constrained('cajas');
            $table->date('fecha');
            $table->decimal('saldo_sistema',12,2)->default(0);
            $table->decimal('saldo_fisico',12,2)->default(0);
            $table->decimal('diferencia',12,2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users');            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arqueos');
    }
};

