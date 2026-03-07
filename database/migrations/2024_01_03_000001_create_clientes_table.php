<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('nit_ci')->nullable();
            $table->string('telefono')->nullable();
            $table->string('email')->nullable();
            $table->string('direccion')->nullable();
            $table->decimal('limite_credito',12,2)->default(0);
            $table->enum('estado', ['activo','inactivo'])->default('activo');            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};

