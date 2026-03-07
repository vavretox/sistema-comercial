<?php

namespace App\Http\Requests\Compras;

use Illuminate\Foundation\Http\FormRequest;

class StoreSolicitudCompraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'almacen_id' => ['nullable', 'integer', 'exists:almacenes,id'],
            'observacion' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'integer', 'exists:productos,id'],
            'items.*.cantidad_sugerida' => ['required', 'numeric', 'gt:0'],
            'items.*.stock_actual' => ['nullable', 'numeric', 'min:0'],
            'items.*.stock_minimo' => ['nullable', 'numeric', 'min:0'],
            'items.*.observacion' => ['nullable', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $items = collect((array) $this->input('items', []))
            ->filter(fn ($item) => filled(data_get($item, 'producto_id')))
            ->values()
            ->all();

        $this->merge(['items' => $items]);
    }
}

