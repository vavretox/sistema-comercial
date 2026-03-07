<?php

namespace App\Models\Contabilidad;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asiento extends BaseModel
{
    protected $table = 'asientos';

    protected $casts = [
        'fecha' => 'date',
    ];

    public function detalles(): HasMany { return $this->hasMany(DetalleAsiento::class); }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}


