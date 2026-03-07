<?php

namespace App\Models\Pedidos;

use App\Models\BaseModel;
use App\Models\User;
use App\Models\Ventas\Cliente;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends BaseModel
{
    protected $table = 'pedidos';

    protected $casts = [
        'fecha' => 'date',
        'total' => 'float',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function distribuidor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distribuidor_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'pedido_id');
    }
}


