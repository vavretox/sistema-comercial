<?php

namespace App\Models\Ventas;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RutaClienteProgramacion extends BaseModel
{
    public const STATUS_PENDIENTE = 'pendiente';
    public const STATUS_EN_PROGRESO = 'en_progreso';
    public const STATUS_REALIZADA = 'realizada';
    public const STATUS_NO_REALIZADA = 'no_realizada';
    public const STATUS_OMITIDA = 'omitida';

    protected $table = 'ruta_cliente_programaciones';

    protected $casts = [
        'programado_para' => 'date',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function rutaVenta(): BelongsTo
    {
        return $this->belongsTo(RutaVenta::class, 'ruta_venta_id');
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendedor_id');
    }

    public static function estadosDisponibles(): array
    {
        return [
            self::STATUS_PENDIENTE,
            self::STATUS_EN_PROGRESO,
            self::STATUS_REALIZADA,
            self::STATUS_NO_REALIZADA,
            self::STATUS_OMITIDA,
        ];
    }

    public static function labelsEstados(): array
    {
        return [
            self::STATUS_PENDIENTE => 'Pendiente',
            self::STATUS_EN_PROGRESO => 'En progreso',
            self::STATUS_REALIZADA => 'Realizada',
            self::STATUS_NO_REALIZADA => 'No realizada',
            self::STATUS_OMITIDA => 'Omitida',
        ];
    }
}
