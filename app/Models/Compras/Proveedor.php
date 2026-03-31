<?php

namespace App\Models\Compras;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Proveedor extends BaseModel
{
    protected $table = 'proveedores';

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $proveedor): void {
            $proveedor->nombre = self::upperOrNull($proveedor->nombre) ?? '';
            $proveedor->razon_social = self::upperOrNull($proveedor->razon_social);
            $proveedor->nit = self::upperOrNull($proveedor->nit);
            $proveedor->telefono = self::upperOrNull($proveedor->telefono);
            $proveedor->telefono_secundario = self::upperOrNull($proveedor->telefono_secundario);
            $proveedor->contacto = self::upperOrNull($proveedor->contacto);
            $proveedor->gerente_general = self::upperOrNull($proveedor->gerente_general);
            $proveedor->ciudad = self::upperOrNull($proveedor->ciudad);
            $proveedor->pais = self::upperOrNull($proveedor->pais);
            $proveedor->direccion = self::upperOrNull($proveedor->direccion);
            $proveedor->sitio_web = self::lowerOrNull($proveedor->sitio_web);
            $proveedor->email = self::lowerOrNull($proveedor->email);
            $proveedor->observaciones = self::upperOrNull($proveedor->observaciones);
            $proveedor->estado = $proveedor->estado ?: 'activo';
        });
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }

    private static function upperOrNull($value): ?string
    {
        $text = trim((string) $value);

        return $text !== '' ? Str::upper(Str::squish($text)) : null;
    }

    private static function lowerOrNull($value): ?string
    {
        $text = trim((string) $value);

        return $text !== '' ? Str::lower($text) : null;
    }
}
