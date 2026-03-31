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

    protected $casts = [
        'precio_compra' => 'float',
        'precio_venta_minorista' => 'float',
        'precio_venta_mayorista' => 'float',
        'margen_porcentaje' => 'float',
        'impuesto_porcentaje' => 'float',
        'control_lote' => 'boolean',
        'control_vencimiento' => 'boolean',
    ];

    public function getCodigoAttribute($value): ?string
    {
        return $value;
    }

    public function setCodigoAttribute($value): void
    {
        $codigo = is_string($value) ? Str::upper(trim($value)) : $value;
        $this->attributes['codigo'] = $codigo;
    }

    protected static function booted(): void
    {
        static::saving(function (self $producto): void {
            $codigo = $producto->attributes['codigo'] ?? null;
            if ($codigo !== null) {
                $codigo = Str::upper(trim((string) $codigo));
                $producto->attributes['codigo'] = $codigo;
            }
        });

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

    public function ensurePresentacionBase(): array
    {
        if (! Schema::hasTable('producto_presentaciones')) {
            return ['created' => false, 'updated' => false];
        }

        $abreviatura = (string) ($this->unidadMedida()->value('abreviatura') ?? 'UND');
        $nombreBase = Str::upper(trim($abreviatura)) !== '' ? Str::upper(trim($abreviatura)) : 'UND';
        $precioBase = (float) ($this->precio_venta_minorista ?? $this->precio_venta_mayorista ?? 0);

        $this->loadMissing('presentaciones');
        $presentaciones = $this->presentaciones;
        $base = $presentaciones->firstWhere('es_base', true)
            ?? $presentaciones->firstWhere('activo', true)
            ?? $presentaciones->first();

        if (! $base) {
            $this->presentaciones()->create([
                'codigo' => 'UND',
                'nombre' => $nombreBase,
                'factor_unidades' => 1,
                'precio_venta_referencia' => $precioBase > 0 ? $precioBase : null,
                'es_base' => true,
                'activo' => true,
            ]);

            return ['created' => true, 'updated' => false];
        }

        $updated = false;
        $payload = [];

        $codigoActual = strtoupper(trim((string) ($base->codigo ?? '')));
        if ($codigoActual === '') {
            $payload['codigo'] = 'UND';
        }

        $nombreActual = strtoupper(trim((string) ($base->nombre ?? '')));
        if ($nombreActual === '') {
            $payload['nombre'] = $nombreBase;
        }

        if (! (bool) $base->activo) {
            $payload['activo'] = true;
        }

        if (! (bool) $base->es_base) {
            $payload['es_base'] = true;
        }

        if ((float) ($base->factor_unidades ?? 0) <= 0) {
            $payload['factor_unidades'] = 1;
        }

        if ((float) ($base->precio_venta_referencia ?? 0) <= 0 && $precioBase > 0) {
            $payload['precio_venta_referencia'] = $precioBase;
        }

        if ($payload !== []) {
            $base->update($payload);
            $updated = true;
        }

        $this->presentaciones()
            ->where('id', '!=', $base->id)
            ->where('es_base', true)
            ->update(['es_base' => false]);

        return ['created' => false, 'updated' => $updated];
    }
}


