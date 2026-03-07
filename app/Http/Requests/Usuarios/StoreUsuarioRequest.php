<?php

namespace App\Http\Requests\Usuarios;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('usuario')?->id ?? $this->route('user')?->id;
        $isUpdate = in_array($this->method(), ['PUT', 'PATCH'], true);

        return [
            'ci' => ['nullable', 'string', 'max:50', Rule::unique('users', 'ci')->ignore($userId)],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'contract_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'user_type' => ['required', Rule::in(['ADMINISTRADOR', 'VENDEDOR', 'REPARTIDOS', 'ALMACENERO', 'AUDITOR', 'GERENCIA', 'OPERADOR'])],
            'status' => ['required', Rule::in(['activo', 'inactivo'])],
            'menu_permissions' => ['nullable', 'array'],
            'menu_permissions.*' => ['string', 'max:120'],
            'password' => [$isUpdate ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ];
    }
}

