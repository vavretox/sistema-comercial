<?php

namespace App\Models\Caja;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Caja extends BaseModel
{
    protected $table = 'cajas';

    protected $casts = [
        'abierta_at' => 'datetime',
        'cerrada_at' => 'datetime',
        'saldo_actual' => 'decimal:2',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoCaja::class, 'caja_id');
    }

    public function arqueos(): HasMany
    {
        return $this->hasMany(Arqueo::class, 'caja_id');
    }
}


