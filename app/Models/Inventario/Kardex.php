<?php

namespace App\Models\Inventario;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kardex extends BaseModel
{
    protected $table = 'kardex';

    protected $casts = ['fecha' => 'datetime'];

    public function producto(): BelongsTo { return $this->belongsTo(Producto::class); }

    public function almacen(): BelongsTo { return $this->belongsTo(Almacen::class); }

    public function lote(): BelongsTo { return $this->belongsTo(Lote::class); }
}


