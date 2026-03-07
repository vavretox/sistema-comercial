<?php

namespace App\Models\Ventas;

use App\Models\BaseModel;
use App\Models\Inventario\Producto;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleDevolucionVenta extends BaseModel
{
    protected $table = 'detalle_devoluciones_venta';

    protected $casts = [
        'cantidad' => 'float',
        'precio_unitario' => 'float',
        'subtotal' => 'float',
    ];

    public function devolucion(): BelongsTo
    {
        return $this->belongsTo(DevolucionVenta::class, 'devolucion_venta_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}

