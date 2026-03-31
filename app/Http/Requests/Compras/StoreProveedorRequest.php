<?php

namespace App\Http\Requests\Compras;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProveedorRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        $proveedorId = $this->route('proveedore')?->id
            ?? $this->route('proveedor')?->id
            ?? $this->route('proveedore')
            ?? $this->route('proveedor');

        return [
            'nombre' => ['required','string','max:255'],
            'razon_social' => ['nullable','string','max:255'],
            'nit' => ['nullable','string','max:50', Rule::unique('proveedores', 'nit')->ignore($proveedorId)],
            'telefono' => ['nullable','string','max:50'],
            'telefono_secundario' => ['nullable','string','max:50'],
            'contacto' => ['nullable','string','max:255'],
            'gerente_general' => ['nullable','string','max:255'],
            'ciudad' => ['nullable','string','max:120'],
            'pais' => ['nullable','string','max:120'],
            'email' => ['nullable','email','max:255', Rule::unique('proveedores', 'email')->ignore($proveedorId)],
            'direccion' => ['nullable','string','max:255'],
            'sitio_web' => ['nullable','string','max:255'],
            'observaciones' => ['nullable','string','max:2000'],
            'estado' => ['required','in:activo,inactivo'],
        ];
    }
    protected function prepareForValidation(): void
    {
        $nullableFields = [
            'razon_social',
            'nit',
            'telefono',
            'telefono_secundario',
            'contacto',
            'gerente_general',
            'ciudad',
            'pais',
            'email',
            'direccion',
            'sitio_web',
            'observaciones',
        ];

        $data = ['estado' => $this->input('estado','activo')];
        foreach ($nullableFields as $field) {
            $value = trim((string) $this->input($field, ''));
            $data[$field] = $value !== '' ? $value : null;
        }

        $this->merge($data);
    }
}
