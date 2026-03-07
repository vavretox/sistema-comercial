<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proveedores', function (Blueprint $table) {
            $table->string('razon_social')->nullable()->after('nombre');
            $table->string('gerente_general')->nullable()->after('nit');
            $table->string('contacto')->nullable()->after('gerente_general');
            $table->string('telefono_secundario')->nullable()->after('telefono');
            $table->string('ciudad')->nullable()->after('direccion');
            $table->string('pais')->nullable()->after('ciudad');
            $table->string('sitio_web')->nullable()->after('email');
            $table->text('observaciones')->nullable()->after('estado');
        });
    }

    public function down(): void
    {
        Schema::table('proveedores', function (Blueprint $table) {
            $table->dropColumn([
                'razon_social',
                'gerente_general',
                'contacto',
                'telefono_secundario',
                'ciudad',
                'pais',
                'sitio_web',
                'observaciones',
            ]);
        });
    }
};

