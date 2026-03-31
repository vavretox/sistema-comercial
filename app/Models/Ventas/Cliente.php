<?php

namespace App\Models\Ventas;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Cliente extends BaseModel
{
    protected $table = 'clientes';

    protected $casts = [
        'gps_lat' => 'float',
        'gps_lng' => 'float',
        'limite_credito' => 'float',
        'credito_sin_limite' => 'bool',
        'deuda_manual' => 'float',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $cliente): void {
            $cliente->nombre = self::upperOrNull($cliente->nombre) ?? '';
            $cliente->first_name = self::upperOrNull($cliente->first_name);
            $cliente->last_name = self::upperOrNull($cliente->last_name);
            $cliente->ci = self::upperOrNull($cliente->ci);
            $cliente->nit = self::upperOrNull($cliente->nit);
            $cliente->company_name = self::upperOrNull($cliente->company_name);
            $cliente->ruta_codigo = self::upperOrNull($cliente->ruta_codigo);
            $cliente->telefono = self::upperOrNull($cliente->telefono);
            $cliente->direccion = self::upperOrNull($cliente->direccion);
            $cliente->gps_referencia = self::upperOrNull($cliente->gps_referencia);
            $cliente->email = self::lowerOrNull($cliente->email);
            $cliente->tipo_cliente = self::upperOrNull($cliente->tipo_cliente) ?? 'MINORISTA';
            $cliente->estado = $cliente->estado ?: 'activo';

            if (($cliente->first_name === null || $cliente->last_name === null) && $cliente->nombre !== '') {
                $parts = preg_split('/\s+/', (string) $cliente->nombre) ?: [];
                if ($cliente->first_name === null) {
                    $cliente->first_name = self::upperOrNull(array_shift($parts));
                }
                if ($cliente->last_name === null) {
                    $cliente->last_name = self::upperOrNull(implode(' ', $parts));
                }
            }

            if ($cliente->nombre === '') {
                $cliente->nombre = trim((string) collect([$cliente->first_name, $cliente->last_name])->filter()->implode(' '));
            }

            if (! $cliente->nit_ci) {
                $cliente->nit_ci = $cliente->nit ?: $cliente->ci;
            }
        });
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class);
    }

    public function rutaVenta(): BelongsTo
    {
        return $this->belongsTo(RutaVenta::class, 'ruta_venta_id');
    }

    public function visitasRuta(): HasMany
    {
        return $this->hasMany(RutaClienteVisita::class, 'cliente_id');
    }

    public function programacionesRuta(): HasMany
    {
        return $this->hasMany(RutaClienteProgramacion::class, 'cliente_id');
    }

    public function cobranzasManual(): HasMany
    {
        return $this->hasMany(CobranzaManualCliente::class, 'cliente_id');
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
