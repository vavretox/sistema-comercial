<?php

namespace Database\Seeders;

use App\Models\Contabilidad\PlanCuenta;
use Illuminate\Database\Seeder;

class PlanCuentasSeeder extends Seeder
{
    public function run(): void
    {
        $cuentas = [
            ['codigo' => '1', 'nombre' => 'ACTIVOS', 'tipo' => 'grupo'],
            ['codigo' => '1.1', 'nombre' => 'Activo Corriente', 'tipo' => 'grupo'],
            ['codigo' => '1.1.1', 'nombre' => 'Caja y Bancos', 'tipo' => 'cuenta'],
            ['codigo' => '1.1.2', 'nombre' => 'Cuentas por Cobrar', 'tipo' => 'cuenta'],
            ['codigo' => '1.1.3', 'nombre' => 'Inventario', 'tipo' => 'cuenta'],
            ['codigo' => '1.1.4', 'nombre' => 'Anticipo Proveedores', 'tipo' => 'cuenta'],
            ['codigo' => '1.1.5', 'nombre' => 'IVA Credito Fiscal', 'tipo' => 'cuenta'],
            ['codigo' => '2', 'nombre' => 'PASIVOS', 'tipo' => 'grupo'],
            ['codigo' => '2.1', 'nombre' => 'Pasivo Corriente', 'tipo' => 'grupo'],
            ['codigo' => '2.1.1', 'nombre' => 'Cuentas por Pagar', 'tipo' => 'cuenta'],
            ['codigo' => '2.1.2', 'nombre' => 'Anticipo Clientes', 'tipo' => 'cuenta'],
            ['codigo' => '2.1.3', 'nombre' => 'IVA Debito Fiscal', 'tipo' => 'cuenta'],
            ['codigo' => '3', 'nombre' => 'PATRIMONIO', 'tipo' => 'grupo'],
            ['codigo' => '3.1.1', 'nombre' => 'Capital Social', 'tipo' => 'cuenta'],
            ['codigo' => '4', 'nombre' => 'INGRESOS', 'tipo' => 'grupo'],
            ['codigo' => '4.1.1', 'nombre' => 'Ventas', 'tipo' => 'cuenta'],
            ['codigo' => '4.1.2', 'nombre' => 'Otros Ingresos', 'tipo' => 'cuenta'],
            ['codigo' => '5', 'nombre' => 'EGRESOS', 'tipo' => 'grupo'],
            ['codigo' => '5.1.1', 'nombre' => 'Costo de Ventas', 'tipo' => 'cuenta'],
            ['codigo' => '5.2.1', 'nombre' => 'Gastos de Compra', 'tipo' => 'cuenta'],
            ['codigo' => '5.3.1', 'nombre' => 'Gastos Operativos', 'tipo' => 'cuenta'],
        ];

        foreach ($cuentas as $cuenta) {
            PlanCuenta::updateOrCreate(['codigo' => $cuenta['codigo']], $cuenta);
        }
    }
}
