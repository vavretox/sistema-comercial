<?php

namespace App\Models\Inventario;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAlmacen extends BaseModel
{
    protected $table = 'stock_almacenes';

    public function producto(): BelongsTo { return $this->belongsTo(Producto::class); }

    public function almacen(): BelongsTo { return $this->belongsTo(Almacen::class); }
}


