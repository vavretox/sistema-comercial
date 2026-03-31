<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            if (! Schema::hasColumn('ventas', 'metodo_pago')) {
                $table->string('metodo_pago', 80)->nullable()->after('tipo');
            }

            if (! Schema::hasColumn('ventas', 'cuenta_cobro_id')) {
                $table->foreignId('cuenta_cobro_id')->nullable()->after('metodo_pago')->constrained('cuentas_cobro');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            if (Schema::hasColumn('ventas', 'cuenta_cobro_id')) {
                $table->dropConstrainedForeignId('cuenta_cobro_id');
            }

            if (Schema::hasColumn('ventas', 'metodo_pago')) {
                $table->dropColumn('metodo_pago');
            }
        });
    }
};
