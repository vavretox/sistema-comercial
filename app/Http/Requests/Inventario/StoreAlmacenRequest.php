<?php

namespace App\Http\Requests\Inventario;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAlmacenRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $almacen = $this->route('almacene') ?? $this->route('almacen');
        $id = is_object($almacen) ? $almacen->id : $almacen;

        return [
            'nombre' => ['required','string','max:255'],
            'codigo' => ['required','string','max:20', Rule::unique('almacenes','codigo')->ignore($id)],
            'direccion' => ['nullable','string','max:255'],
            'activo' => ['nullable','boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['activo' => $this->boolean('activo')]);
    }
}
