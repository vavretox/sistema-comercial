<?php

namespace App\Http\Requests\Ventas;

use Illuminate\Foundation\Http\FormRequest;

class StoreDevolucionVentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'venta_id' => ['required', 'integer', 'exists:ventas,id'],
            'tipo' => ['required', 'in:devolucion,cambio'],
            'fecha' => ['required', 'date'],
            'motivo' => ['nullable', 'string'],
            'devueltos' => ['required', 'array'],
            'devueltos.*.producto_id' => ['required', 'integer', 'exists:productos,id'],
            'devueltos.*.cantidad' => ['nullable', 'numeric', 'min:0'],
            'cambios' => ['nullable', 'array'],
            'cambios.*.producto_id' => ['required', 'integer', 'exists:productos,id'],
            'cambios.*.cantidad' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $devueltos = collect((array) $this->input('devueltos', []))
                ->filter(fn ($item) => (float) data_get($item, 'cantidad', 0) > 0);
            if ($devueltos->isEmpty()) {
                $validator->errors()->add('devueltos', 'Debes registrar al menos un producto devuelto.');
            }

            if ($this->input('tipo') === 'cambio') {
                $cambios = collect((array) $this->input('cambios', []))
                    ->filter(fn ($item) => filled(data_get($item, 'producto_id')) && (float) data_get($item, 'cantidad', 0) > 0);

                if ($cambios->isEmpty()) {
                    $validator->errors()->add('cambios', 'Debes registrar al menos un producto de cambio.');
                }
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $devueltos = collect((array) $this->input('devueltos', []))
            ->filter(fn ($item) => filled(data_get($item, 'producto_id')))
            ->map(function ($item) {
                return [
                    'producto_id' => (int) data_get($item, 'producto_id'),
                    'cantidad' => (float) data_get($item, 'cantidad', 0),
                ];
            })
            ->values()
            ->all();

        $cambios = collect((array) $this->input('cambios', []))
            ->filter(fn ($item) => filled(data_get($item, 'producto_id')))
            ->map(function ($item) {
                return [
                    'producto_id' => (int) data_get($item, 'producto_id'),
                    'cantidad' => (float) data_get($item, 'cantidad', 0),
                ];
            })
            ->values()
            ->all();

        $this->merge([
            'tipo' => $this->input('tipo', 'devolucion'),
            'devueltos' => $devueltos,
            'cambios' => $cambios,
        ]);
    }
}

