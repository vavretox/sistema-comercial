<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('detalle_compras', 'costo_unitario_presentacion')) {
            return;
        }

        Schema::table('detalle_compras', function (Blueprint $table) {
            $table->dropColumn('costo_unitario_presentacion');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('detalle_compras', 'costo_unitario_presentacion')) {
            return;
        }

        Schema::table('detalle_compras', function (Blueprint $table) {
            $table->decimal('costo_unitario_presentacion', 12, 4)->nullable()->after('costo_unitario');
        });
    }
};
