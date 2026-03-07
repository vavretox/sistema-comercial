<?php

namespace App\Models\Compras;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proveedor extends BaseModel
{
    protected $table = 'proveedores';

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }
}
