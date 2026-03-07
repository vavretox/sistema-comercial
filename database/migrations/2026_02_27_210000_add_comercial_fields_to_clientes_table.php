<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            if (! Schema::hasColumn('clientes', 'first_name')) {
                $table->string('first_name', 120)->nullable()->after('nombre');
            }
            if (! Schema::hasColumn('clientes', 'last_name')) {
                $table->string('last_name', 120)->nullable()->after('first_name');
            }
            if (! Schema::hasColumn('clientes', 'ci')) {
                $table->string('ci', 60)->nullable()->after('nit_ci');
            }
            if (! Schema::hasColumn('clientes', 'nit')) {
                $table->string('nit', 60)->nullable()->after('ci');
            }
            if (! Schema::hasColumn('clientes', 'company_name')) {
                $table->string('company_name', 180)->nullable()->after('nit');
            }
            if (! Schema::hasColumn('clientes', 'tipo_cliente')) {
                $table->enum('tipo_cliente', ['MINORISTA', 'MAYORISTA'])->default('MINORISTA')->after('company_name');
            }
            if (! Schema::hasColumn('clientes', 'gps_lat')) {
                $table->decimal('gps_lat', 10, 7)->nullable()->after('direccion');
            }
            if (! Schema::hasColumn('clientes', 'gps_lng')) {
                $table->decimal('gps_lng', 10, 7)->nullable()->after('gps_lat');
            }
            if (! Schema::hasColumn('clientes', 'gps_referencia')) {
                $table->string('gps_referencia', 255)->nullable()->after('gps_lng');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $drops = array_values(array_filter([
                Schema::hasColumn('clientes', 'gps_referencia') ? 'gps_referencia' : null,
                Schema::hasColumn('clientes', 'gps_lng') ? 'gps_lng' : null,
                Schema::hasColumn('clientes', 'gps_lat') ? 'gps_lat' : null,
                Schema::hasColumn('clientes', 'tipo_cliente') ? 'tipo_cliente' : null,
                Schema::hasColumn('clientes', 'company_name') ? 'company_name' : null,
                Schema::hasColumn('clientes', 'nit') ? 'nit' : null,
                Schema::hasColumn('clientes', 'ci') ? 'ci' : null,
                Schema::hasColumn('clientes', 'last_name') ? 'last_name' : null,
                Schema::hasColumn('clientes', 'first_name') ? 'first_name' : null,
            ]));

            if ($drops !== []) {
                $table->dropColumn($drops);
            }
        });
    }
};

