<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asientos', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->date('fecha');
            $table->string('tipo');
            $table->string('referencia_tipo')->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->string('descripcion')->nullable();
            $table->enum('estado',['borrador','confirmado','anulado'])->default('borrador');
            $table->foreignId('created_by')->constrained('users');            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asientos');
    }
};

