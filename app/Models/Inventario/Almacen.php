<?php

namespace App\Models\Inventario;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Almacen extends BaseModel
{
    protected $table = 'almacenes';

    public function stockAlmacenes(): HasMany
    {
        return $this->hasMany(StockAlmacen::class);
    }
}
