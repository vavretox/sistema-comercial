<?php

namespace App\Services;

use App\Models\Contabilidad\{Asiento, DetalleAsiento, PlanCuenta};
use App\Support\ResolvesActorId;
use Illuminate\Support\Facades\DB;

class AccountingService
{
    use ResolvesActorId;

    public const CUENTA_CAJA = '1.1.1';
    public const CUENTA_CLIENTES = '1.1.2';
    public const CUENTA_INVENTARIO = '1.1.3';
    public const CUENTA_PROVEEDORES = '2.1.1';
    public const CUENTA_VENTAS = '4.1.1';
    public const CUENTA_COSTO_VENTAS = '5.1.1';
    public const CUENTA_COMPRAS = '5.2.1';
    public const CUENTA_IVA_DEBITO = '2.1.3';
    public const CUENTA_IVA_CREDITO = '1.1.5';

    public function asientoVenta(int $ventaId, float $subtotal, float $descuento, float $impuesto, float $total, float $costo, bool $esContado = true): Asiento
    {
        return DB::transaction(function () use ($ventaId, $subtotal, $descuento, $impuesto, $total, $costo, $esContado) {
            $asiento = Asiento::create([
                'numero' => $this->generarNumero('V'),
                'fecha' => now()->toDateString(),
                'tipo' => 'venta',
                'referencia_tipo' => 'venta',
                'referencia_id' => $ventaId,
                'descripcion' => "Venta #{$ventaId}",
                'estado' => 'confirmado',
                'created_by' => $this->actorId(),
            ]);

            $neto = $subtotal - $descuento;
            $detalles = [
                ['cuenta_codigo' => $esContado ? self::CUENTA_CAJA : self::CUENTA_CLIENTES, 'descripcion' => 'Ingreso por venta', 'debe' => $total, 'haber' => 0],
                ['cuenta_codigo' => self::CUENTA_VENTAS, 'descripcion' => 'Ingresos por ventas', 'debe' => 0, 'haber' => $neto],
            ];

            if ($impuesto > 0) {
                $detalles[] = ['cuenta_codigo' => self::CUENTA_IVA_DEBITO, 'descripcion' => 'IVA Debito Fiscal', 'debe' => 0, 'haber' => $impuesto];
            }

            $detalles[] = ['cuenta_codigo' => self::CUENTA_COSTO_VENTAS, 'descripcion' => 'Costo de mercaderia vendida', 'debe' => $costo, 'haber' => 0];
            $detalles[] = ['cuenta_codigo' => self::CUENTA_INVENTARIO, 'descripcion' => 'Salida de inventario', 'debe' => 0, 'haber' => $costo];

            foreach ($detalles as $det) {
                $cuenta = PlanCuenta::where('codigo', $det['cuenta_codigo'])->first();
                if (! $cuenta) {
                    continue;
                }
                DetalleAsiento::create([
                    'asiento_id' => $asiento->id,
                    'cuenta_id' => $cuenta->id,
                    'descripcion' => $det['descripcion'],
                    'debe' => $det['debe'],
                    'haber' => $det['haber'],
                ]);
            }

            return $asiento;
        });
    }

    public function asientoCompra(int $compraId, float $subtotal, float $impuesto, float $total, bool $esPagado = false): Asiento
    {
        return DB::transaction(function () use ($compraId, $subtotal, $impuesto, $total, $esPagado) {
            $asiento = Asiento::create([
                'numero' => $this->generarNumero('C'),
                'fecha' => now()->toDateString(),
                'tipo' => 'compra',
                'referencia_tipo' => 'compra',
                'referencia_id' => $compraId,
                'descripcion' => "Compra #{$compraId}",
                'estado' => 'confirmado',
                'created_by' => $this->actorId(),
            ]);

            DetalleAsiento::create([
                'asiento_id' => $asiento->id,
                'cuenta_id' => PlanCuenta::where('codigo', self::CUENTA_INVENTARIO)->value('id'),
                'descripcion' => 'Entrada de inventario',
                'debe' => $subtotal,
                'haber' => 0,
            ]);

            if ($impuesto > 0) {
                DetalleAsiento::create([
                    'asiento_id' => $asiento->id,
                    'cuenta_id' => PlanCuenta::where('codigo', self::CUENTA_IVA_CREDITO)->value('id'),
                    'descripcion' => 'IVA Credito Fiscal',
                    'debe' => $impuesto,
                    'haber' => 0,
                ]);
            }

            DetalleAsiento::create([
                'asiento_id' => $asiento->id,
                'cuenta_id' => PlanCuenta::where('codigo', $esPagado ? self::CUENTA_CAJA : self::CUENTA_PROVEEDORES)->value('id'),
                'descripcion' => $esPagado ? 'Pago contado' : 'Cuenta por pagar',
                'debe' => 0,
                'haber' => $total,
            ]);

            return $asiento;
        });
    }

    public function asientoAjusteDevolucionVenta(
        int $devolucionId,
        int $ventaId,
        float $ajusteIngreso,
        float $ajusteCosto,
        bool $esContado,
        ?string $descripcion = null
    ): ?Asiento {
        $ajusteIngreso = round($ajusteIngreso, 2);
        $ajusteCosto = round($ajusteCosto, 2);
        if (abs($ajusteIngreso) < 0.01 && abs($ajusteCosto) < 0.01) {
            return null;
        }

        return DB::transaction(function () use (
            $devolucionId,
            $ventaId,
            $ajusteIngreso,
            $ajusteCosto,
            $esContado,
            $descripcion
        ) {
            $asiento = Asiento::create([
                'numero' => $this->generarNumero('D'),
                'fecha' => now()->toDateString(),
                'tipo' => 'devolucion_venta',
                'referencia_tipo' => 'devolucion_venta',
                'referencia_id' => $devolucionId,
                'descripcion' => $descripcion ?: "Ajuste por devolucion/cambio de venta #{$ventaId}",
                'estado' => 'confirmado',
                'created_by' => $this->actorId(),
            ]);

            $cuentaLiquidez = $esContado ? self::CUENTA_CAJA : self::CUENTA_CLIENTES;
            $detalles = [];

            if ($ajusteIngreso > 0) {
                $detalles[] = ['cuenta_codigo' => self::CUENTA_VENTAS, 'descripcion' => 'Reversa parcial de ingreso por devolucion', 'debe' => $ajusteIngreso, 'haber' => 0];
                $detalles[] = ['cuenta_codigo' => $cuentaLiquidez, 'descripcion' => $esContado ? 'Salida de caja por devolucion' : 'Disminucion de cuenta por cobrar', 'debe' => 0, 'haber' => $ajusteIngreso];
            } elseif ($ajusteIngreso < 0) {
                $monto = abs($ajusteIngreso);
                $detalles[] = ['cuenta_codigo' => $cuentaLiquidez, 'descripcion' => $esContado ? 'Ingreso de caja por cambio' : 'Incremento de cuenta por cobrar', 'debe' => $monto, 'haber' => 0];
                $detalles[] = ['cuenta_codigo' => self::CUENTA_VENTAS, 'descripcion' => 'Incremento de ingreso por cambio', 'debe' => 0, 'haber' => $monto];
            }

            if ($ajusteCosto > 0) {
                $detalles[] = ['cuenta_codigo' => self::CUENTA_COSTO_VENTAS, 'descripcion' => 'Costo adicional por cambio', 'debe' => $ajusteCosto, 'haber' => 0];
                $detalles[] = ['cuenta_codigo' => self::CUENTA_INVENTARIO, 'descripcion' => 'Salida neta de inventario por cambio', 'debe' => 0, 'haber' => $ajusteCosto];
            } elseif ($ajusteCosto < 0) {
                $monto = abs($ajusteCosto);
                $detalles[] = ['cuenta_codigo' => self::CUENTA_INVENTARIO, 'descripcion' => 'Entrada neta de inventario por devolucion', 'debe' => $monto, 'haber' => 0];
                $detalles[] = ['cuenta_codigo' => self::CUENTA_COSTO_VENTAS, 'descripcion' => 'Reversa neta de costo de ventas', 'debe' => 0, 'haber' => $monto];
            }

            foreach ($detalles as $det) {
                $cuentaId = PlanCuenta::where('codigo', $det['cuenta_codigo'])->value('id');
                if (! $cuentaId) {
                    continue;
                }

                DetalleAsiento::create([
                    'asiento_id' => $asiento->id,
                    'cuenta_id' => $cuentaId,
                    'descripcion' => $det['descripcion'],
                    'debe' => $det['debe'],
                    'haber' => $det['haber'],
                ]);
            }

            return $asiento;
        });
    }

    public function revertirAsientosPorReferencia(string $referenciaTipo, int $referenciaId, ?string $motivo = null): void
    {
        DB::transaction(function () use ($referenciaTipo, $referenciaId, $motivo) {
            $asientos = Asiento::with('detalles')
                ->where('referencia_tipo', $referenciaTipo)
                ->where('referencia_id', $referenciaId)
                ->where('estado', 'confirmado')
                ->where('tipo', 'not like', 'reversa\_%')
                ->get();

            foreach ($asientos as $original) {
                $reversa = Asiento::create([
                    'numero' => $this->generarNumero('R'),
                    'fecha' => now()->toDateString(),
                    'tipo' => 'reversa_' . $original->tipo,
                    'referencia_tipo' => $referenciaTipo,
                    'referencia_id' => $referenciaId,
                    'descripcion' => trim('Reversa de ' . ($original->descripcion ?? "Asiento #{$original->id}") . ($motivo ? " - {$motivo}" : '')),
                    'estado' => 'confirmado',
                    'created_by' => $this->actorId(),
                ]);

                foreach ($original->detalles as $detalle) {
                    DetalleAsiento::create([
                        'asiento_id' => $reversa->id,
                        'cuenta_id' => $detalle->cuenta_id,
                        'descripcion' => 'Reversa: ' . ($detalle->descripcion ?? ''),
                        'debe' => (float) $detalle->haber,
                        'haber' => (float) $detalle->debe,
                    ]);
                }

                $original->update(['estado' => 'anulado']);
            }
        });
    }

    private function generarNumero(string $prefijo): string
    {
        $ultimo = Asiento::where('numero', 'like', "{$prefijo}%")->orderByDesc('id')->value('numero');
        $num = $ultimo ? (intval(substr($ultimo, 1)) + 1) : 1;
        return $prefijo . str_pad((string) $num, 8, '0', STR_PAD_LEFT);
    }
}
