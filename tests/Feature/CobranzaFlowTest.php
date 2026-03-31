<?php

namespace Tests\Feature;

use App\Models\Inventario\Almacen;
use App\Models\User;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\Venta;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CobranzaFlowTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Admin Cobranza',
            'email' => 'admin.cobranza@example.com',
            'password' => Hash::make('secret'),
            'user_type' => 'ADMINISTRADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);

        $this->actingAs($this->user);
    }

    public function test_no_permite_cobro_mayor_al_saldo(): void
    {
        $venta = $this->crearVentaCreditoBase(total: 100.00, montoPagado: 25.00, saldo: 75.00);

        $response = $this->post(route('ventas.cobranzas.store', $venta), [
            'fecha' => now()->toDateString(),
            'monto' => 80,
            'metodo' => 'EFECTIVO',
            'observacion' => 'Cobro excedido',
        ]);

        $response->assertSessionHas('warning');

        $this->assertDatabaseCount('cobranzas', 0);
        $this->assertSame(75.00, round((float) $venta->fresh()->saldo, 2));
    }

    public function test_registra_cobranza_y_actualiza_saldo_de_venta(): void
    {
        $venta = $this->crearVentaCreditoBase(total: 150.00, montoPagado: 20.00, saldo: 130.00);

        $response = $this->post(route('ventas.cobranzas.store', $venta), [
            'fecha' => now()->toDateString(),
            'monto' => 30,
            'metodo' => 'EFECTIVO',
            'observacion' => 'Pago parcial',
        ]);

        $response->assertSessionHas('success');

        $venta->refresh();

        $this->assertDatabaseHas('cobranzas', [
            'venta_id' => (int) $venta->id,
            'monto' => 30.00,
            'metodo' => 'EFECTIVO',
        ]);
        $this->assertSame(50.00, round((float) $venta->monto_pagado, 2));
        $this->assertSame(100.00, round((float) $venta->saldo, 2));
    }

    private function crearVentaCreditoBase(float $total, float $montoPagado, float $saldo): Venta
    {
        $cliente = Cliente::query()->create([
            'nombre' => 'CLIENTE COBRANZA',
            'first_name' => 'CLIENTE',
            'last_name' => 'COBRANZA',
            'tipo_cliente' => 'MINORISTA',
            'estado' => 'activo',
            'limite_credito' => 1000,
            'deuda_manual' => 0,
        ]);

        $almacen = Almacen::query()->create([
            'nombre' => 'Almacen Cobranza',
            'codigo' => 'ALM-COB',
            'activo' => true,
        ]);

        return Venta::query()->create([
            'numero' => 'V-COB-' . uniqid(),
            'cliente_id' => (int) $cliente->id,
            'almacen_id' => (int) $almacen->id,
            'caja_id' => null,
            'vendedor_id' => (int) $this->user->id,
            'fecha' => now()->toDateString(),
            'tipo' => 'credito',
            'estado' => 'confirmada',
            'subtotal' => $total,
            'descuento' => 0,
            'impuesto' => 0,
            'total' => $total,
            'monto_pagado' => $montoPagado,
            'saldo' => $saldo,
            'created_by' => (int) $this->user->id,
        ]);
    }
}
