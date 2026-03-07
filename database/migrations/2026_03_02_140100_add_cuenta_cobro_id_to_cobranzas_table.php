<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cobranzas', function (Blueprint $table) {
            $table->foreignId('cuenta_cobro_id')->nullable()->after('metodo')->constrained('cuentas_cobro')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cobranzas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cuenta_cobro_id');
        });
    }
};
