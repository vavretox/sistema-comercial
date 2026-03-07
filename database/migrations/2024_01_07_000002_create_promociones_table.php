<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promociones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->enum('tipo',['porcentaje','monto','combo']);
            $table->decimal('valor',12,2)->default(0);
            $table->date('vigencia_desde')->nullable();
            $table->date('vigencia_hasta')->nullable();
            $table->boolean('activa')->default(true);            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promociones');
    }
};

