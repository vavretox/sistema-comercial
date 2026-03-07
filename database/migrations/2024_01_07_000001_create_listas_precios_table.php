<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listas_precios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->enum('estado',['activa','inactiva'])->default('activa');
            $table->date('vigencia_desde')->nullable();
            $table->date('vigencia_hasta')->nullable();            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listas_precios');
    }
};

