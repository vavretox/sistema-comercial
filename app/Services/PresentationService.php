<?php

namespace App\Services;

use App\Models\Inventario\Producto;
use App\Models\Inventario\ProductoPresentacion;

class PresentationService
{
    public function resolvePresentationForProduct(Producto $producto, mixed $presentacionId = null): ProductoPresentacion
    {
        $producto->loadMissing('presentaciones');

        $presentacion = null;
        $id = (int) ($presentacionId ?? 0);
        if ($id > 0) {
            $presentacion = $producto->presentaciones->firstWhere('id', $id);
        }

        if (! $presentacion) {
            $presentacion = $producto->presentaciones->firstWhere('es_base', true)
                ?? $producto->presentaciones->firstWhere('activo', true)
                ?? $producto->presentaciones->first();
        }

        if (! $presentacion) {
            $producto->ensurePresentacionBase();
            $producto->refresh()->load('presentaciones');
            $presentacion = $producto->presentaciones->firstWhere('es_base', true)
                ?? $producto->presentaciones->first();
        }

        if (! $presentacion) {
            throw new \RuntimeException('No se pudo resolver la presentacion base del producto.');
        }

        return $presentacion;
    }

    public function enrichSaleItems(array $items): array
    {
        $productoIds = collect($items)
            ->pluck('producto_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $productos = Producto::query()
            ->with(['presentaciones' => fn ($q) => $q->where('activo', true)])
            ->whereIn('id', $productoIds)
            ->get()
            ->keyBy('id');

        return collect($items)->map(function ($item) use ($productos) {
            $producto = $productos->get((int) $item['producto_id']);
            if (! $producto) {
                throw new \RuntimeException('Producto no encontrado para presentacion.');
            }

            $presentacion = $this->resolvePresentationForProduct($producto, $item['presentacion_id'] ?? null);

            $item['presentacion_id'] = (int) $presentacion->id;
            $item['presentacion_codigo'] = (string) $presentacion->codigo;
            $item['presentacion_nombre'] = (string) $presentacion->nombre;
            $item['factor_presentacion'] = max(0.0001, (float) ($presentacion->factor_unidades ?? 1));

            return $item;
        })->all();
    }

    public function normalizePurchaseLine(
        Producto $producto,
        mixed $presentacionId,
        float $cantidadPresentacion,
        float $costoPresentacion
    ): array {
        $presentacion = $this->resolvePresentationForProduct($producto, $presentacionId);
        $cantidadPresentacion = round(max(0, $cantidadPresentacion), 4);
        $costoPresentacion = round(max(0, $costoPresentacion), 4);
        $factorPresentacion = max(0.0001, (float) ($presentacion->factor_unidades ?? 1));
        $cantidadBase = round($cantidadPresentacion * $factorPresentacion, 4);
        $costoBase = $factorPresentacion > 0
            ? round($costoPresentacion / $factorPresentacion, 4)
            : $costoPresentacion;
        $linea = round($cantidadPresentacion * $costoPresentacion, 2);

        return [
            'presentacion_id' => (int) $presentacion->id,
            'presentacion_codigo' => (string) $presentacion->codigo,
            'presentacion_nombre' => (string) $presentacion->nombre,
            'factor_presentacion' => $factorPresentacion,
            'cantidad' => $cantidadBase,
            'cantidad_presentacion' => $cantidadPresentacion,
            'costo_unitario' => $costoBase,
            'costo_unitario_presentacion' => $costoPresentacion,
            'subtotal' => $linea,
        ];
    }
}
