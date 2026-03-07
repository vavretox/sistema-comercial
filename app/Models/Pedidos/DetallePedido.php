<?php

namespace App\Models\Pedidos;

use App\Models\BaseModel;
use App\Models\Inventario\Producto;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetallePedido extends BaseModel
{
    protected $table = 'detalle_pedidos';

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }
}


