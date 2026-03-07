<?php

namespace App\Models\Contabilidad;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanCuenta extends BaseModel
{
    protected $table = 'plan_cuentas';

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function esCuentaMovimiento(): bool { return $this->tipo === 'cuenta'; }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleAsiento::class, 'cuenta_id');
    }
}


