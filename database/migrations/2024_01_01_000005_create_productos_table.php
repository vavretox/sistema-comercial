<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique();
            $table->string('codigo_barras')->nullable()->unique();
            $table->string('nombre');
            $table->foreignId('categoria_id')->constrained('categorias');
            $table->foreignId('marca_id')->nullable()->constrained('marcas');
            $table->foreignId('unidad_medida_id')->constrained('unidades_medida');
            $table->string('contenido')->nullable();
            $table->decimal('precio_compra', 12, 4)->default(0);
            $table->decimal('precio_venta_minorista', 12, 4)->default(0);
            $table->decimal('precio_venta_mayorista', 12, 4)->default(0);
            $table->decimal('margen_porcentaje', 5, 2)->default(0);
            $table->decimal('impuesto_porcentaje', 5, 2)->default(13);
            $table->integer('stock_minimo')->default(0);
            $table->integer('stock_maximo')->default(9999);
            $table->boolean('control_lote')->default(false);
            $table->boolean('control_vencimiento')->default(false);
            $table->string('imagen')->nullable();
            $table->enum('estado', ['activo', 'inactivo'])->default('activo');
            $table->text('descripcion')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};

