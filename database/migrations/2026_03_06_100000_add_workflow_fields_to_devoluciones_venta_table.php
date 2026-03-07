<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devoluciones_venta', function (Blueprint $table) {
            if (! Schema::hasColumn('devoluciones_venta', 'numero')) {
                $table->string('numero', 30)->nullable()->after('id')->index();
            }
            if (! Schema::hasColumn('devoluciones_venta', 'tipo')) {
                $table->enum('tipo', ['devolucion', 'cambio'])->default('devolucion')->after('venta_id');
            }
            if (! Schema::hasColumn('devoluciones_venta', 'almacen_id')) {
                $table->foreignId('almacen_id')->nullable()->after('venta_id')->constrained('almacenes')->nullOnDelete();
            }
            if (! Schema::hasColumn('devoluciones_venta', 'total_devuelto')) {
                $table->decimal('total_devuelto', 12, 2)->default(0)->after('total');
            }
            if (! Schema::hasColumn('devoluciones_venta', 'total_entregado')) {
                $table->decimal('total_entregado', 12, 2)->default(0)->after('total_devuelto');
            }
            if (! Schema::hasColumn('devoluciones_venta', 'saldo')) {
                $table->decimal('saldo', 12, 2)->default(0)->after('total_entregado');
            }
            if (! Schema::hasColumn('devoluciones_venta', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('motivo')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('devoluciones_venta', function (Blueprint $table) {
            if (Schema::hasColumn('devoluciones_venta', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }
            if (Schema::hasColumn('devoluciones_venta', 'almacen_id')) {
                $table->dropConstrainedForeignId('almacen_id');
            }
            if (Schema::hasColumn('devoluciones_venta', 'saldo')) {
                $table->dropColumn('saldo');
            }
            if (Schema::hasColumn('devoluciones_venta', 'total_entregado')) {
                $table->dropColumn('total_entregado');
            }
            if (Schema::hasColumn('devoluciones_venta', 'total_devuelto')) {
                $table->dropColumn('total_devuelto');
            }
            if (Schema::hasColumn('devoluciones_venta', 'tipo')) {
                $table->dropColumn('tipo');
            }
            if (Schema::hasColumn('devoluciones_venta', 'numero')) {
                $table->dropColumn('numero');
            }
        });
    }
};

