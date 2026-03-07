<?php

namespace App\Models\Ventas;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RutaClienteVisita extends BaseModel
{
    protected $table = 'ruta_cliente_visitas';

    protected $casts = [
        'checkin_at' => 'datetime',
        'checkout_at' => 'datetime',
        'checkin_lat' => 'float',
        'checkin_lng' => 'float',
        'checkout_lat' => 'float',
        'checkout_lng' => 'float',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function rutaVenta(): BelongsTo
    {
        return $this->belongsTo(RutaVenta::class, 'ruta_venta_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
