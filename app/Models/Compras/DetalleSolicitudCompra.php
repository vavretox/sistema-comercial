<?php

namespace App\Models\Compras;

use App\Models\BaseModel;
use App\Models\Inventario\Producto;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleSolicitudCompra extends BaseModel
{
    protected $table = 'detalle_solicitudes_compra';

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(SolicitudCompra::class, 'solicitud_compra_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}

