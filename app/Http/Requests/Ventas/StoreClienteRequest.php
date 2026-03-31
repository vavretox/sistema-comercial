<?php

namespace App\Http\Requests\Ventas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClienteRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        $clienteId = $this->route('cliente')?->id ?? $this->route('cliente');

        return [
            'nombre' => ['nullable','string','max:255'],
            'first_name' => ['required','string','max:120'],
            'last_name' => ['required','string','max:120'],
            'ci' => ['nullable','string','max:60', Rule::unique('clientes', 'ci')->ignore($clienteId)],
            'nit' => ['nullable','string','max:60', Rule::unique('clientes', 'nit')->ignore($clienteId)],
            'company_name' => ['nullable','string','max:180'],
            'tipo_cliente' => ['required','in:MINORISTA,MAYORISTA'],
            'ruta_venta_id' => ['nullable','integer','exists:rutas_ventas,id'],
            'ruta_codigo' => ['nullable','string','max:30'],
            'nit_ci' => ['nullable','string','max:60', Rule::unique('clientes', 'nit_ci')->ignore($clienteId)],
            'telefono' => ['nullable','string','max:50'],
            'email' => ['nullable','email','max:255', Rule::unique('clientes', 'email')->ignore($clienteId)],
            'direccion' => ['nullable','string','max:255'],
            'gps_lat' => ['nullable','numeric','between:-90,90'],
            'gps_lng' => ['nullable','numeric','between:-180,180'],
            'gps_referencia' => ['nullable','string','max:255'],
            'limite_credito' => ['nullable','numeric','min:0'],
            'credito_sin_limite' => ['nullable', 'boolean'],
            'deuda_manual' => ['nullable','numeric','min:0'],
            'estado' => ['required','in:activo,inactivo'],
        ];
    }
    protected function prepareForValidation(): void
    {
        $first = trim((string) $this->input('first_name', ''));
        $last = trim((string) $this->input('last_name', ''));
        $nombre = trim((string) $this->input('nombre', ''));
        $nit = $this->nullableTrimmed('nit');
        $ci = $this->nullableTrimmed('ci');
        $email = $this->nullableTrimmed('email');
        $companyName = $this->nullableTrimmed('company_name');
        $telefono = $this->nullableTrimmed('telefono');
        $direccion = $this->nullableTrimmed('direccion');
        $gpsReferencia = $this->nullableTrimmed('gps_referencia');

        if (($first === '' || $last === '') && $nombre !== '') {
            $parts = preg_split('/\s+/', $nombre) ?: [];
            if ($first === '') {
                $first = (string) array_shift($parts);
            }
            if ($last === '') {
                $last = trim(implode(' ', $parts));
            }
        }

        if ($first === '') {
            $first = 'SIN';
        }
        if ($last === '') {
            $last = 'APELLIDO';
        }

        if ($nombre === '') {
            $nombre = trim($first . ' ' . $last);
        }

        $nitCi = $this->nullableTrimmed('nit_ci');
        if ($nitCi === '') {
            $nitCi = $nit !== '' ? $nit : $ci;
        }

        $this->merge([
            'nombre' => $nombre,
            'first_name' => $first,
            'last_name' => $last,
            'ci' => $ci !== '' ? $ci : null,
            'nit' => $nit !== '' ? $nit : null,
            'nit_ci' => $nitCi !== '' ? $nitCi : null,
            'company_name' => $companyName,
            'telefono' => $telefono,
            'email' => $email,
            'direccion' => $direccion,
            'gps_referencia' => $gpsReferencia,
            'tipo_cliente' => strtoupper((string) $this->input('tipo_cliente', 'MINORISTA')),
            'ruta_codigo' => ($rutaCodigo = strtoupper(trim((string) $this->input('ruta_codigo', '')))) !== '' ? $rutaCodigo : null,
            'estado' => $this->input('estado','activo'),
            'limite_credito' => $this->input('limite_credito',0),
            'credito_sin_limite' => $this->boolean('credito_sin_limite'),
            'deuda_manual' => $this->input('deuda_manual',0),
        ]);
    }

    private function nullableTrimmed(string $key): string
    {
        return trim((string) $this->input($key, ''));
    }
}
