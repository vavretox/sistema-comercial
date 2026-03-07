<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devoluciones_venta', function (Blueprint $table) {
            if (! Schema::hasColumn('devoluciones_venta', 'estado')) {
                $table->enum('estado', ['activa', 'anulada'])->default('activa')->after('tipo');
            }
            if (! Schema::hasColumn('devoluciones_venta', 'motivo_anulacion')) {
                $table->string('motivo_anulacion')->nullable()->after('motivo');
            }
            if (! Schema::hasColumn('devoluciones_venta', 'anulada_at')) {
                $table->timestamp('anulada_at')->nullable()->after('updated_at');
            }
            if (! Schema::hasColumn('devoluciones_venta', 'anulada_by')) {
                $table->foreignId('anulada_by')->nullable()->after('anulada_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('devoluciones_venta', function (Blueprint $table) {
            if (Schema::hasColumn('devoluciones_venta', 'anulada_by')) {
                $table->dropConstrainedForeignId('anulada_by');
            }
            if (Schema::hasColumn('devoluciones_venta', 'anulada_at')) {
                $table->dropColumn('anulada_at');
            }
            if (Schema::hasColumn('devoluciones_venta', 'motivo_anulacion')) {
                $table->dropColumn('motivo_anulacion');
            }
            if (Schema::hasColumn('devoluciones_venta', 'estado')) {
                $table->dropColumn('estado');
            }
        });
    }
};

