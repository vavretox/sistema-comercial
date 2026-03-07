<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            if (! Schema::hasColumn('clientes', 'ruta_venta_id')) {
                $table->foreignId('ruta_venta_id')->nullable()->after('tipo_cliente')->constrained('rutas_ventas')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            if (Schema::hasColumn('clientes', 'ruta_venta_id')) {
                $table->dropConstrainedForeignId('ruta_venta_id');
            }
        });
    }
};

