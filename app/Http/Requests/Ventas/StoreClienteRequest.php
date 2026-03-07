<?php

namespace App\Http\Requests\Ventas;

use Illuminate\Foundation\Http\FormRequest;

class StoreClienteRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'nombre' => ['nullable','string','max:255'],
            'first_name' => ['required','string','max:120'],
            'last_name' => ['required','string','max:120'],
            'ci' => ['nullable','string','max:60'],
            'nit' => ['nullable','string','max:60'],
            'company_name' => ['nullable','string','max:180'],
            'tipo_cliente' => ['required','in:MINORISTA,MAYORISTA'],
            'ruta_venta_id' => ['nullable','integer','exists:rutas_ventas,id'],
            'ruta_codigo' => ['nullable','string','max:30'],
            'nit_ci' => ['nullable','string','max:60'],
            'telefono' => ['nullable','string','max:50'],
            'email' => ['nullable','email','max:255'],
            'direccion' => ['nullable','string','max:255'],
            'gps_lat' => ['nullable','numeric','between:-90,90'],
            'gps_lng' => ['nullable','numeric','between:-180,180'],
            'gps_referencia' => ['nullable','string','max:255'],
            'limite_credito' => ['nullable','numeric','min:0'],
            'deuda_manual' => ['nullable','numeric','min:0'],
            'estado' => ['required','in:activo,inactivo'],
        ];
    }
    protected function prepareForValidation(): void
    {
        $first = trim((string) $this->input('first_name', ''));
        $last = trim((string) $this->input('last_name', ''));
        $nombre = trim((string) $this->input('nombre', ''));
        $nit = trim((string) $this->input('nit', ''));
        $ci = trim((string) $this->input('ci', ''));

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

        $nitCi = trim((string) $this->input('nit_ci', ''));
        if ($nitCi === '') {
            $nitCi = $nit !== '' ? $nit : $ci;
        }

        $this->merge([
            'nombre' => $nombre,
            'first_name' => $first,
            'last_name' => $last,
            'nit_ci' => $nitCi !== '' ? $nitCi : null,
            'tipo_cliente' => strtoupper((string) $this->input('tipo_cliente', 'MINORISTA')),
            'ruta_codigo' => strtoupper(trim((string) $this->input('ruta_codigo', ''))),
            'estado' => $this->input('estado','activo'),
            'limite_credito' => $this->input('limite_credito',0),
            'deuda_manual' => $this->input('deuda_manual',0),
        ]);
    }
}
