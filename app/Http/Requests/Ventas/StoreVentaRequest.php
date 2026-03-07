<?php

namespace App\Http\Requests\Ventas;

use Illuminate\Foundation\Http\FormRequest;

class StoreVentaRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'cliente_id' => ['required','integer','exists:clientes,id'],
            'almacen_id' => ['required','integer','exists:almacenes,id'],
            'fecha' => ['required','date'],
            'tipo' => ['required','in:contado,credito'],
            'descuento' => ['nullable','numeric','min:0'],
            'observacion' => ['nullable','string'],
            'items' => ['required','array','min:1'],
            'items.*.producto_id' => ['required','integer','exists:productos,id'],
            'items.*.presentacion_id' => ['nullable', 'integer', 'exists:producto_presentaciones,id'],
            'items.*.cantidad' => ['required','numeric','gt:0'],
            'items.*.precio_unitario' => ['required','numeric','min:0'],
            'items.*.descuento' => ['nullable','numeric','min:0'],
            'items.*.es_bonificacion' => ['nullable','boolean'],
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
                    ->exists();

                if (! $esValida) {
                    $validator->errors()->add("items.{$index}.presentacion_id", 'La presentacion no pertenece al producto seleccionado.');
                }
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $items = collect((array) $this->input('items', []))
            ->filter(fn ($item) => filled(data_get($item, 'producto_id')))
            ->map(function ($item) {
                $item['descuento'] = $item['descuento'] ?? 0;
                $item['es_bonificacion'] = filter_var($item['es_bonificacion'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $item['presentacion_id'] = filled(data_get($item, 'presentacion_id'))
                    ? (int) data_get($item, 'presentacion_id')
                    : null;
                return $item;
            })
            ->values()
            ->all();

        $this->merge([
            'items' => $items,
            'tipo' => $this->input('tipo', 'contado'),
            'descuento' => $this->input('descuento', 0),
        ]);
    }
}
