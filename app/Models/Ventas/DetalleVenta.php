<?php

namespace App\Models\Ventas;

use App\Models\BaseModel;
use App\Models\Inventario\Producto;
use App\Models\Inventario\ProductoPresentacion;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleVenta extends BaseModel
{
    protected $table = 'detalle_ventas';

    protected $casts = [
        'cantidad' => 'float',
        'precio_unitario' => 'float',
        'descuento' => 'float',
        'subtotal' => 'float',
        'es_bonificacion' => 'bool',
        'factor_presentacion' => 'float',
        'cantidad_presentacion' => 'float',
        'precio_unitario_presentacion' => 'float',
        'costo_unitario_historico' => 'float',
        'costo_total_historico' => 'float',
    ];

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function presentacion(): BelongsTo
    {
        return $this->belongsTo(ProductoPresentacion::class, 'presentacion_id');
    }
}
