<?php

namespace App\Models\Inventario;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lote extends BaseModel
{
    protected $table = 'lotes';

    public function producto(): BelongsTo { return $this->belongsTo(Producto::class); }

    public function almacen(): BelongsTo { return $this->belongsTo(Almacen::class); }
}


