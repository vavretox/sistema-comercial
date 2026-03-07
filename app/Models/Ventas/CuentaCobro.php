<?php

namespace App\Models\Ventas;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CuentaCobro extends BaseModel
{
    protected $table = 'cuentas_cobro';

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function cobranzas(): HasMany
    {
        return $this->hasMany(Cobranza::class, 'cuenta_cobro_id');
    }
}
