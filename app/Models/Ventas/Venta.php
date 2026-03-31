<?php

namespace App\Models\Ventas;

use App\Models\BaseModel;
use App\Models\Inventario\Almacen;
use App\Models\Caja\Caja;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Venta extends BaseModel
{
    use SoftDeletes;

    protected $table = 'ventas';

    protected $casts = [
        'fecha' => 'date',
        'anulada_at' => 'datetime',
        'subtotal' => 'float',
        'descuento' => 'float',
        'impuesto' => 'float',
        'total' => 'float',
        'monto_pagado' => 'float',
        'saldo' => 'float',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class);
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class);
    }

    public function cuentaCobro(): BelongsTo
    {
        return $this->belongsTo(CuentaCobro::class, 'cuenta_cobro_id');
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendedor_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class);
    }

    public function cobranzas(): HasMany
    {
        return $this->hasMany(Cobranza::class);
    }

    public function devoluciones(): HasMany
    {
        return $this->hasMany(DevolucionVenta::class);
    }
}
