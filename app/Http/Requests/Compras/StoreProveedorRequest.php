<?php

namespace App\Http\Requests\Compras;

use Illuminate\Foundation\Http\FormRequest;

class StoreProveedorRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'nombre' => ['required','string','max:255'],
            'razon_social' => ['nullable','string','max:255'],
            'nit' => ['nullable','string','max:50'],
            'telefono' => ['nullable','string','max:50'],
            'telefono_secundario' => ['nullable','string','max:50'],
            'contacto' => ['nullable','string','max:255'],
            'gerente_general' => ['nullable','string','max:255'],
            'ciudad' => ['nullable','string','max:120'],
            'pais' => ['nullable','string','max:120'],
            'email' => ['nullable','email','max:255'],
            'direccion' => ['nullable','string','max:255'],
            'sitio_web' => ['nullable','string','max:255'],
            'observaciones' => ['nullable','string','max:2000'],
            'estado' => ['required','in:activo,inactivo'],
        ];
    }
    protected function prepareForValidation(): void
    {
        $this->merge(['estado' => $this->input('estado','activo')]);
    }
}
