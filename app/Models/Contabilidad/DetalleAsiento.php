<?php

namespace App\Models\Contabilidad;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleAsiento extends BaseModel
{
    protected $table = 'detalle_asientos';

    public function asiento(): BelongsTo { return $this->belongsTo(Asiento::class); }

    public function cuenta(): BelongsTo { return $this->belongsTo(PlanCuenta::class, 'cuenta_id'); }
}


