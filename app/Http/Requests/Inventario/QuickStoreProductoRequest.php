<?php

namespace App\Http\Requests\Inventario;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class QuickStoreProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo' => ['nullable', 'string', 'max:100', Rule::unique('productos', 'codigo')],
            'nombre' => ['required', 'string', 'max:255'],
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            'unidad_medida_id' => ['required', 'integer', 'exists:unidades_medida,id'],
            'codigo_barras' => ['nullable', 'string', 'max:100', Rule::unique('productos', 'codigo_barras')],
            'contenido' => ['nullable', 'string', 'max:100'],
            'precio_compra' => ['nullable', 'numeric', 'min:0'],
            'precio_venta_minorista' => ['nullable', 'numeric', 'min:0'],
            'precio_venta_mayorista' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $nombre = Str::upper(trim((string) $this->input('nombre', '')));
        $codigo = strtoupper(preg_replace('/\s+/', '', (string) $this->input('codigo', '')));
        if ($codigo === '') {
            $base = strtoupper(Str::slug($nombre !== '' ? $nombre : 'PROD', ''));
            $base = substr($base !== '' ? $base : 'PROD', 0, 10);
            $codigo = $base . '-' . strtoupper(Str::random(4));
        }

        $precioCompra = (float) $this->input('precio_compra', 0);
        $precioMinorista = (float) $this->input('precio_venta_minorista', $precioCompra);
        $precioMayorista = $this->filled('precio_venta_mayorista')
            ? (float) $this->input('precio_venta_mayorista')
            : $precioMinorista;

        $this->merge([
            'codigo' => $codigo,
            'nombre' => $nombre,
            'codigo_barras' => $this->filled('codigo_barras') ? Str::upper(trim((string) $this->input('codigo_barras'))) : null,
            'contenido' => $this->filled('contenido') ? Str::upper(trim((string) $this->input('contenido'))) : null,
            'precio_compra' => $precioCompra,
            'precio_venta_minorista' => $precioMinorista,
            'precio_venta_mayorista' => $precioMayorista,
        ]);
    }
}
