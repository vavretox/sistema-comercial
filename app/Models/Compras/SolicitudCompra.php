<?php

namespace App\Models\Compras;

use App\Models\BaseModel;
use App\Models\Inventario\Almacen;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SolicitudCompra extends BaseModel
{
    protected $table = 'solicitudes_compra';

    protected $casts = [
        'aprobado_at' => 'datetime',
        'rechazado_at' => 'datetime',
    ];

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleSolicitudCompra::class);
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

