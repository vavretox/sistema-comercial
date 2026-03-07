<?php

namespace App\Models\Compras;

use App\Models\BaseModel;
use App\Models\Inventario\Almacen;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Compra extends BaseModel
{
    protected $table = 'compras';

    protected $casts = [
        'fecha' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $compra): void {
            if ($compra->subtotal !== null) {
                $subtotal = round((float) $compra->subtotal, 2);
                $compra->subtotal = $subtotal;
                $compra->impuesto = 0.00;
                $compra->total = $subtotal;
            }
        });
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCompra::class);
    }
}
