<?php

namespace App\Services;

use App\Models\Caja\Arqueo;
use App\Models\Caja\Caja;
use App\Models\Caja\MovimientoCaja;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CajaService
{
    public function asegurarCajaAbiertaParaUsuario(?int $userId): ?Caja
    {
        if (! $userId) {
            return null;
        }

        $caja = $this->cajaActivaParaUsuario($userId);
        if ($caja) {
            return $caja;
        }

        $user = User::query()->find($userId);
        if (! $user) {
            return null;
        }

        return $this->abrirCaja($user, 0, null);
    }

    public function cajaActivaParaUsuario(?int $userId): ?Caja
    {
        return Caja::query()
            ->where('estado', 'abierta')
            ->when($userId, function ($query) use ($userId) {
                $query->where(function ($sub) use ($userId) {
                    $sub->where('usuario_id', $userId)
                        ->orWhereNull('usuario_id');
                })->orderByRaw('CASE WHEN usuario_id = ? THEN 0 ELSE 1 END', [$userId]);
            })
            ->orderByDesc('abierta_at')
            ->orderByDesc('id')
            ->first();
    }

    public function cajaPropiaAbierta(?int $userId): ?Caja
    {
        if (! $userId) {
            return null;
        }

        return Caja::query()
            ->where('estado', 'abierta')
            ->where('usuario_id', $userId)
            ->latest('abierta_at')
            ->latest('id')
            ->first();
    }

    public function abrirCaja(User $user, float $montoInicial, ?string $nombre = null): Caja
    {
        if ($this->cajaPropiaAbierta((int) $user->id)) {
            throw new \RuntimeException('Ya tienes una caja abierta.');
        }

        return DB::transaction(function () use ($user, $montoInicial, $nombre) {
            $caja = Caja::create([
                'nombre' => $this->resolverNombreCaja($user, $nombre),
                'usuario_id' => $user->id,
                'estado' => 'abierta',
                'abierta_at' => now(),
                'saldo_actual' => round($montoInicial, 2),
            ]);

            if ($montoInicial > 0) {
                MovimientoCaja::create([
                    'caja_id' => $caja->id,
                    'tipo' => 'ingreso',
                    'monto' => round($montoInicial, 2),
                    'concepto' => 'Apertura de caja',
                    'created_by' => $user->id,
                ]);
            }

            return $caja->fresh(['usuario']);
        });
    }

    public function registrarMovimiento(Caja $caja, string $tipo, float $monto, string $concepto, ?int $userId): MovimientoCaja
    {
        if ($caja->estado !== 'abierta') {
            throw new \RuntimeException('La caja no esta abierta.');
        }

        $monto = round($monto, 2);
        if ($monto <= 0) {
            throw new \RuntimeException('El monto debe ser mayor a cero.');
        }

        if ($tipo === 'egreso' && $monto > (float) $caja->saldo_actual) {
            throw new \RuntimeException('El egreso no puede ser mayor al saldo actual de caja.');
        }

        return DB::transaction(function () use ($caja, $tipo, $monto, $concepto, $userId) {
            $movimiento = MovimientoCaja::create([
                'caja_id' => $caja->id,
                'tipo' => $tipo,
                'monto' => $monto,
                'concepto' => trim($concepto),
                'created_by' => $userId,
            ]);

            $saldoActual = (float) $caja->saldo_actual;
            $nuevoSaldo = $tipo === 'ingreso'
                ? $saldoActual + $monto
                : $saldoActual - $monto;

            $caja->update([
                'saldo_actual' => round($nuevoSaldo, 2),
            ]);

            return $movimiento->fresh(['creador']);
        });
    }

    public function cerrarCaja(Caja $caja, float $saldoFisico, ?int $userId): Arqueo
    {
        if ($caja->estado !== 'abierta') {
            throw new \RuntimeException('La caja ya esta cerrada.');
        }

        $saldoSistema = round((float) $caja->saldo_actual, 2);
        $saldoFisico = round($saldoFisico, 2);
        $diferencia = round($saldoFisico - $saldoSistema, 2);

        return DB::transaction(function () use ($caja, $saldoSistema, $saldoFisico, $diferencia, $userId) {
            $arqueo = Arqueo::create([
                'caja_id' => $caja->id,
                'fecha' => now()->toDateString(),
                'saldo_sistema' => $saldoSistema,
                'saldo_fisico' => $saldoFisico,
                'diferencia' => $diferencia,
                'created_by' => $userId,
            ]);

            $caja->update([
                'estado' => 'cerrada',
                'cerrada_at' => now(),
            ]);

            return $arqueo->fresh(['caja', 'creador']);
        });
    }

    private function resolverNombreCaja(User $user, ?string $nombre): string
    {
        $nombre = trim((string) $nombre);
        if ($nombre !== '') {
            return $nombre;
        }

        $base = trim((string) ($user->display_name ?? $user->name));

        return $base !== '' ? 'Caja de ' . $base : 'Caja principal';
    }
}

