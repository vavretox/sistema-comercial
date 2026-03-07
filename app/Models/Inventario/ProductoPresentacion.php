<?php

namespace App\Models\Inventario;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoPresentacion extends BaseModel
{
    protected $table = 'producto_presentaciones';

    protected $casts = [
        'factor_unidades' => 'float',
        'precio_venta_referencia' => 'float',
        'es_base' => 'bool',
        'activo' => 'bool',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}

