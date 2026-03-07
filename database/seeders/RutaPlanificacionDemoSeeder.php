<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\RutaClienteProgramacion;
use App\Models\Ventas\RutaVenta;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RutaPlanificacionDemoSeeder extends Seeder
{
    public function run(): void
    {
        $vendedor = User::firstOrCreate(
            ['email' => 'vendedor.ruta@sistema.com'],
            [
                'name' => 'Vendedor Ruta Demo',
                'first_name' => 'Vendedor',
                'last_name' => 'Ruta',
                'password' => Hash::make('Vendedor@12345'),
                'user_type' => 'VENDEDOR',
                'status' => 'activo',
            ]
        );

        $vendedor->update([
            'user_type' => 'VENDEDOR',
            'status' => 'activo',
        ]);

        if (method_exists($vendedor, 'assignRole')) {
            $vendedor->assignRole('Vendedor');
        }

        $ruta = RutaVenta::updateOrCreate(
            ['codigo' => 'RUTA-DEMO-01'],
            [
                'nombre' => 'Ruta Demo Centro',
                'descripcion' => 'Ruta de ejemplo para pruebas de planificacion',
                'vendedor_id' => $vendedor->id,
                'activo' => true,
            ]
        );

        $clientesData = [
            [
                'nombre' => 'Cliente Ruta Realizada',
                'first_name' => 'Cliente',
                'last_name' => 'Realizada',
                'nit_ci' => 'CR-001',
                'telefono' => '70001001',
                'direccion' => 'Zona Central',
            ],
            [
                'nombre' => 'Cliente Ruta No Realizada',
                'first_name' => 'Cliente',
                'last_name' => 'No Realizada',
                'nit_ci' => 'CR-002',
                'telefono' => '70001002',
                'direccion' => 'Zona Norte',
            ],
            [
                'nombre' => 'Cliente Ruta Pendiente',
                'first_name' => 'Cliente',
                'last_name' => 'Pendiente',
                'nit_ci' => 'CR-003',
                'telefono' => '70001003',
                'direccion' => 'Zona Sur',
            ],
        ];

        $clientes = [];
        foreach ($clientesData as $clienteData) {
            $cliente = Cliente::firstOrCreate(
                ['nit_ci' => $clienteData['nit_ci']],
                [
                    'nombre' => $clienteData['nombre'],
                    'first_name' => $clienteData['first_name'],
                    'last_name' => $clienteData['last_name'],
                    'tipo_cliente' => 'MINORISTA',
                    'telefono' => $clienteData['telefono'],
                    'direccion' => $clienteData['direccion'],
                    'estado' => 'activo',
                    'limite_credito' => 500,
                    'deuda_manual' => 0,
                ]
            );

            $cliente->update([
                'ruta_venta_id' => $ruta->id,
                'ruta_codigo' => $ruta->codigo,
                'estado' => 'activo',
            ]);

            $clientes[] = $cliente;
        }

        $hoy = now()->toDateString();
        $manana = now()->addDay()->toDateString();

        RutaClienteProgramacion::updateOrCreate(
            [
                'ruta_venta_id' => $ruta->id,
                'cliente_id' => $clientes[0]->id,
                'programado_para' => $hoy,
            ],
            [
                'vendedor_id' => $vendedor->id,
                'hora_estimada' => '09:00',
                'orden' => 10,
                'estado' => RutaClienteProgramacion::STATUS_REALIZADA,
                'notas' => 'Demo: visita con venta confirmada',
            ]
        );

        RutaClienteProgramacion::updateOrCreate(
            [
                'ruta_venta_id' => $ruta->id,
                'cliente_id' => $clientes[1]->id,
                'programado_para' => $hoy,
            ],
            [
                'vendedor_id' => $vendedor->id,
                'hora_estimada' => '10:00',
                'orden' => 20,
                'estado' => RutaClienteProgramacion::STATUS_NO_REALIZADA,
                'notas' => 'Demo: visita sin venta',
            ]
        );

        RutaClienteProgramacion::updateOrCreate(
            [
                'ruta_venta_id' => $ruta->id,
                'cliente_id' => $clientes[2]->id,
                'programado_para' => $manana,
            ],
            [
                'vendedor_id' => $vendedor->id,
                'hora_estimada' => '11:00',
                'orden' => 30,
                'estado' => RutaClienteProgramacion::STATUS_PENDIENTE,
                'notas' => 'Demo: visita pendiente',
            ]
        );
    }
}
