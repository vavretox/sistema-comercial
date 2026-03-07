<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('detalle_ventas', 'es_bonificacion')) {
            Schema::table('detalle_ventas', function (Blueprint $table) {
                $table->boolean('es_bonificacion')->default(false)->after('subtotal');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('detalle_ventas', 'es_bonificacion')) {
            Schema::table('detalle_ventas', function (Blueprint $table) {
                $table->dropColumn('es_bonificacion');
            });
        }
    }
};
