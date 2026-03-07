<?php

namespace App\Models\Inventario;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Producto extends BaseModel
{
    protected $table = 'productos';

    use SoftDeletes;

    protected $casts = ['control_lote' => 'boolean', 'control_vencimiento' => 'boolean'];

    protected static function booted(): void
    {
        static::created(function (self $producto): void {
            $producto->ensurePresentacionBase();
        });
    }

    public function categoria(): BelongsTo { return $this->belongsTo(Categoria::class); }

    public function marca(): BelongsTo { return $this->belongsTo(Marca::class); }

    public function unidadMedida(): BelongsTo { return $this->belongsTo(UnidadMedida::class); }

    public function stockAlmacenes(): HasMany { return $this->hasMany(StockAlmacen::class); }

    public function lotes(): HasMany { return $this->hasMany(Lote::class); }

    public function creador(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function presentaciones(): HasMany
    {
        return $this->hasMany(ProductoPresentacion::class, 'producto_id');
    }

    public function ensurePresentacionBase(): void
    {
        if (! Schema::hasTable('producto_presentaciones')) {
            return;
        }

        $exists = $this->presentaciones()->where('es_base', true)->exists();
        if ($exists) {
            return;
        }

        $abreviatura = (string) ($this->unidadMedida()->value('abreviatura') ?? 'UND');

        $this->presentaciones()->create([
            'codigo' => 'unidad',
            'nombre' => Str::upper($abreviatura) !== '' ? Str::upper($abreviatura) : 'UND',
            'factor_unidades' => 1,
            'precio_venta_referencia' => (float) ($this->precio_venta_minorista ?? 0),
            'es_base' => true,
            'activo' => true,
        ]);
    }
}


