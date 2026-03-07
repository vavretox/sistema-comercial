<?php

namespace App\Models\Ventas;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends BaseModel
{
    protected $table = 'clientes';

    protected $casts = [
        'gps_lat' => 'float',
        'gps_lng' => 'float',
    ];

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class);
    }

    public function rutaVenta(): BelongsTo
    {
        return $this->belongsTo(RutaVenta::class, 'ruta_venta_id');
    }

    public function visitasRuta(): HasMany
    {
        return $this->hasMany(RutaClienteVisita::class, 'cliente_id');
    }

    public function programacionesRuta(): HasMany
    {
        return $this->hasMany(RutaClienteProgramacion::class, 'cliente_id');
    }
}
