<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('ci', 50)->nullable()->unique()->after('id');
            $table->string('first_name')->nullable()->after('name');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('phone', 50)->nullable()->after('email');
            $table->string('address')->nullable()->after('phone');
            $table->string('city', 120)->nullable()->after('address');
            $table->string('photo')->nullable()->after('city');
            $table->string('contract_pdf')->nullable()->after('photo');
            $table->enum('user_type', ['ADMINISTRADOR', 'VENDEDOR', 'REPARTIDOS', 'ALMACENERO', 'AUDITOR', 'GERENCIA', 'OPERADOR'])
                ->default('OPERADOR')
                ->after('contract_pdf');
            $table->json('menu_permissions')->nullable()->after('user_type');
            $table->enum('status', ['activo', 'inactivo'])->default('activo')->after('menu_permissions');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'ci',
                'first_name',
                'last_name',
                'phone',
                'address',
                'city',
                'photo',
                'contract_pdf',
                'user_type',
                'menu_permissions',
                'status',
            ]);
        });
    }
};

