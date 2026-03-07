<?php

namespace App\Http\Requests\Compras;

use Illuminate\Foundation\Http\FormRequest;

class StoreCompraRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'proveedor_id' => ['required','integer','exists:proveedores,id'],
            'almacen_id' => ['required','integer','exists:almacenes,id'],
            'fecha' => ['required','date'],
            'estado' => ['nullable','in:borrador,confirmada'],
            'observacion' => ['nullable','string'],
            'items' => ['required','array','min:1'],
            'items.*.producto_id' => ['required','integer','exists:productos,id'],
            'items.*.presentacion_id' => ['required', 'integer', 'exists:producto_presentaciones,id'],
            'items.*.cantidad' => ['required','numeric','gt:0'],
            'items.*.costo_unitario' => ['required','numeric','min:0'],
            'items.*.fecha_vencimiento' => [
                'nullable',
                'date',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (blank($value)) {
                        return;
                    }

                    $fechaCompra = (string) $this->input('fecha', '');
                    if ($fechaCompra !== '' && $value < $fechaCompra) {
                        $fail('La fecha de vencimiento no puede ser menor a la fecha de compra.');
                    }
                },
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $items = (array) $this->input('items', []);
            foreach ($items as $index => $item) {
                $productoId = (int) ($item['producto_id'] ?? 0);
                $presentacionId = (int) ($item['presentacion_id'] ?? 0);
                if ($productoId <= 0 || $presentacionId <= 0) {
                    continue;
                }

                $esValida = \App\Models\Inventario\ProductoPresentacion::query()
                    ->where('id', $presentacionId)
                    ->where('producto_id', $productoId)
                    ->where('activo', true)
                    ->exists();

                if (! $esValida) {
                    $validator->errors()->add("items.{$index}.presentacion_id", 'La presentacion no pertenece al producto seleccionado o esta inactiva.');
                }
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $itemsNormalizados = collect((array) $this->input('items', []))
            ->filter(fn ($item) => filled(data_get($item, 'producto_id')))
            ->map(function ($item) {
                $item['fecha_vencimiento'] = blank(data_get($item, 'fecha_vencimiento'))
                    ? null
                    : data_get($item, 'fecha_vencimiento');
                $item['presentacion_id'] = filled(data_get($item, 'presentacion_id'))
                    ? (int) data_get($item, 'presentacion_id')
                    : null;
                $item['cantidad'] = round((float) data_get($item, 'cantidad', 0), 4);
                $item['costo_unitario'] = round((float) data_get($item, 'costo_unitario', 0), 4);

                return $item;
            })
            ->values();

        // Fusiona lineas repetidas del mismo producto + presentacion + costo + vencimiento.
        $items = $itemsNormalizados
            ->groupBy(function ($item) {
                return implode('|', [
                    (int) ($item['producto_id'] ?? 0),
                    (int) ($item['presentacion_id'] ?? 0),
                    number_format((float) ($item['costo_unitario'] ?? 0), 4, '.', ''),
                    (string) ($item['fecha_vencimiento'] ?? ''),
                ]);
            })
            ->map(function ($group) {
                $first = (array) $group->first();
                $first['cantidad'] = round((float) $group->sum(function ($row) {
                    return (float) ($row['cantidad'] ?? 0);
                }), 4);

                return $first;
            })
            ->values()
            ->all();

        $this->merge([
            'items' => $items,
            'estado' => $this->input('estado', 'borrador'),
        ]);
    }
}
