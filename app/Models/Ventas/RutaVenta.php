<?php

namespace App\Models\Ventas;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RutaVenta extends BaseModel
{
    protected $table = 'rutas_ventas';

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendedor_id');
    }

    public function clientes(): HasMany
    {
        return $this->hasMany(Cliente::class, 'ruta_venta_id');
    }

    public function programaciones(): HasMany
    {
        return $this->hasMany(RutaClienteProgramacion::class, 'ruta_venta_id');
    }
}
