<?php

namespace App\Models\Compras;

use App\Models\BaseModel;
use App\Models\Inventario\Producto;
use App\Models\Inventario\ProductoPresentacion;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleCompra extends BaseModel
{
    protected $table = 'detalle_compras';

    protected $casts = [
        'cantidad' => 'float',
        'costo_unitario' => 'float',
        'subtotal' => 'float',
        'factor_presentacion' => 'float',
        'cantidad_presentacion' => 'float',
        'costo_unitario_presentacion' => 'float',
        'fecha_vencimiento' => 'date',
    ];

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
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
