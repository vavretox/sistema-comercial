<?php

namespace App\Models\Caja;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Arqueo extends BaseModel
{
    protected $table = 'arqueos';

    protected $casts = [
        'fecha' => 'date',
        'saldo_sistema' => 'decimal:2',
        'saldo_fisico' => 'decimal:2',
        'diferencia' => 'decimal:2',
    ];

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'caja_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}


