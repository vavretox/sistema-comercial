<?php

namespace App\Models\Ventas;

use App\Models\BaseModel;
use App\Models\Inventario\Almacen;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DevolucionVenta extends BaseModel
{
    protected $table = 'devoluciones_venta';

    protected $casts = [
        'fecha' => 'date',
        'total' => 'float',
        'total_devuelto' => 'float',
        'total_entregado' => 'float',
        'saldo' => 'float',
        'anulada_at' => 'datetime',
    ];

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(DetalleDevolucionVenta::class, 'devolucion_venta_id');
    }
}


