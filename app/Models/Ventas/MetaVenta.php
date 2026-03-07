<?php

namespace App\Models\Ventas;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaVenta extends BaseModel
{
    protected $table = 'metas_ventas';

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(RutaVenta::class, 'ruta_venta_id');
    }
}
