<?php

namespace App\Models;

use App\Models\Ventas\RutaVenta;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistribucionConfirmacion extends BaseModel
{
    protected $table = 'distribucion_confirmaciones';

    protected $casts = [
        'fecha' => 'date',
        'confirmado_at' => 'datetime',
        'total_unidades' => 'float',
        'total_monto' => 'float',
    ];

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendedor_id');
    }

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(RutaVenta::class, 'ruta_id');
    }

    public function confirmadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmado_por');
    }
}
