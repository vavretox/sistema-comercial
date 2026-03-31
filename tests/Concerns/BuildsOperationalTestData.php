<?php

namespace Tests\Concerns;

use App\Models\Contabilidad\PlanCuenta;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Support\Facades\Hash;

trait BuildsOperationalTestData
{
    protected function createAdminUser(string $name, string $email): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('secret'),
            'user_type' => 'ADMINISTRADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);
    }

    protected function seedBasicAccountingAccounts(): void
    {
        $accounts = [
            [AccountingService::CUENTA_CAJA, 'Caja', 'cuenta', 'deudora'],
            [AccountingService::CUENTA_CLIENTES, 'Clientes', 'cuenta', 'deudora'],
            [AccountingService::CUENTA_INVENTARIO, 'Inventario', 'cuenta', 'deudora'],
            [AccountingService::CUENTA_PROVEEDORES, 'Proveedores', 'cuenta', 'acreedora'],
            [AccountingService::CUENTA_VENTAS, 'Ventas', 'cuenta', 'acreedora'],
            [AccountingService::CUENTA_COSTO_VENTAS, 'Costo de ventas', 'cuenta', 'deudora'],
            [AccountingService::CUENTA_IVA_DEBITO, 'IVA debito fiscal', 'cuenta', 'acreedora'],
            [AccountingService::CUENTA_IVA_CREDITO, 'IVA credito fiscal', 'cuenta', 'deudora'],
        ];

        foreach ($accounts as [$codigo, $nombre, $tipo, $naturaleza]) {
            PlanCuenta::query()->firstOrCreate(
                ['codigo' => $codigo],
                [
                    'nombre' => $nombre,
                    'tipo' => $tipo,
                    'naturaleza' => $naturaleza,
                    'activo' => true,
                ]
            );
        }
    }
}
