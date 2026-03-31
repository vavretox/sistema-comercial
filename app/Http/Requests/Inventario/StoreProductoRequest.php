<?php

namespace App\Http\Requests\Inventario;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $producto = $this->route('producto');
        $productoId = is_object($producto) ? $producto->id : $producto;

        return [
            'codigo' => ['required', 'string', 'max:100', Rule::unique('productos', 'codigo')->ignore($productoId)],
            'codigo_barras' => ['nullable', 'string', 'max:100', Rule::unique('productos', 'codigo_barras')->ignore($productoId)],
            'nombre' => ['required', 'string', 'max:255'],
            'categoria_id' => ['nullable', 'integer', 'exists:categorias,id', 'required_without:categoria_nombre_nueva'],
            'categoria_nombre_nueva' => ['nullable', 'string', 'max:255', 'required_without:categoria_id'],
            'marca_id' => ['nullable', 'integer', 'exists:marcas,id'],
            'marca_nombre_nueva' => ['nullable', 'string', 'max:255'],
            'unidad_medida_id' => ['nullable', 'integer', 'exists:unidades_medida,id', 'required_without:unidad_nombre_nueva'],
            'unidad_nombre_nueva' => ['nullable', 'string', 'max:255', 'required_without:unidad_medida_id'],
            'unidad_abreviatura_nueva' => ['nullable', 'string', 'max:10', 'required_with:unidad_nombre_nueva'],
            'contenido' => ['nullable', 'string', 'max:100'],
            'precio_compra' => ['nullable', 'numeric', 'min:0'],
            'precio_venta_minorista' => ['nullable', 'numeric', 'min:0'],
            'precio_venta_mayorista' => ['nullable', 'numeric', 'min:0'],
            'margen_porcentaje' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'impuesto_porcentaje' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'imagen_file' => ['nullable', 'file', 'mimes:jpg,jpeg,jfif,png,webp,gif,bmp,svg,heic,heif,avif', 'max:10240'],
            'imagen_base64' => ['nullable', 'string'],
            'stock_minimo' => ['nullable', 'integer', 'min:0'],
            'stock_maximo' => ['nullable', 'integer', 'min:0'],
            'control_lote' => ['nullable', 'boolean'],
            'control_vencimiento' => ['nullable', 'boolean'],
            'estado' => ['required', Rule::in(['activo', 'inactivo', 'descontinuado'])],
            'descripcion' => ['nullable', 'string'],
            'usar_java' => ['nullable', 'boolean'],
            'factor_java' => ['nullable', 'numeric', 'gt:1'],
            'precio_venta_java' => ['nullable', 'numeric', 'min:0'],
            'usar_caja' => ['nullable', 'boolean'],
            'factor_caja' => ['nullable', 'numeric', 'gt:1'],
            'precio_venta_caja' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'codigo' => strtoupper(preg_replace('/\s+/', '', (string) $this->input('codigo', ''))),
            'control_lote' => $this->boolean('control_lote'),
            'control_vencimiento' => $this->boolean('control_vencimiento'),
            'precio_compra' => $this->input('precio_compra', 0),
            'precio_venta_minorista' => $this->input('precio_venta_minorista', 0),
            'precio_venta_mayorista' => $this->input('precio_venta_mayorista', 0),
            'margen_porcentaje' => $this->input('margen_porcentaje', 0),
            'impuesto_porcentaje' => 0,
            'stock_minimo' => $this->input('stock_minimo', 0),
            'stock_maximo' => $this->input('stock_maximo', 9999),
            'estado' => $this->input('estado', 'activo'),
            'marca_id' => $this->filled('marca_id') ? $this->input('marca_id') : null,
            'categoria_id' => $this->filled('categoria_id') ? $this->input('categoria_id') : null,
            'unidad_medida_id' => $this->filled('unidad_medida_id') ? $this->input('unidad_medida_id') : null,
            'codigo_barras' => $this->filled('codigo_barras') ? Str::upper(trim((string) $this->input('codigo_barras'))) : null,
            'categoria_nombre_nueva' => $this->filled('categoria_nombre_nueva') ? Str::upper(trim((string) $this->input('categoria_nombre_nueva'))) : null,
            'marca_nombre_nueva' => $this->filled('marca_nombre_nueva') ? Str::upper(trim((string) $this->input('marca_nombre_nueva'))) : null,
            'unidad_nombre_nueva' => $this->filled('unidad_nombre_nueva') ? Str::upper(trim((string) $this->input('unidad_nombre_nueva'))) : null,
            'unidad_abreviatura_nueva' => $this->filled('unidad_abreviatura_nueva') ? Str::upper(trim((string) $this->input('unidad_abreviatura_nueva'))) : null,
            'contenido' => $this->filled('contenido') ? Str::upper(trim((string) $this->input('contenido'))) : null,
            'nombre' => $this->filled('nombre') ? Str::upper(trim((string) $this->input('nombre'))) : null,
            'descripcion' => $this->filled('descripcion') ? Str::upper(trim((string) $this->input('descripcion'))) : null,
            'usar_java' => $this->boolean('usar_java'),
            'factor_java' => $this->filled('factor_java') ? (float) $this->input('factor_java') : null,
            'precio_venta_java' => $this->input('precio_venta_java', 0),
            'usar_caja' => $this->boolean('usar_caja'),
            'factor_caja' => $this->filled('factor_caja') ? (float) $this->input('factor_caja') : null,
            'precio_venta_caja' => $this->input('precio_venta_caja', 0),
        ]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $precioCompra = (float) $this->input('precio_compra', 0);
            $precioMinorista = (float) $this->input('precio_venta_minorista', 0);
            $precioMayorista = (float) $this->input('precio_venta_mayorista', 0);

            if ($precioMinorista < $precioCompra) {
                $validator->errors()->add(
                    'precio_venta_minorista',
                    'El precio de venta minorista no puede ser menor al precio de compra.'
                );
            }

            if ($precioMayorista < $precioCompra) {
                $validator->errors()->add(
                    'precio_venta_mayorista',
                    'El precio de venta mayorista no puede ser menor al precio de compra.'
                );
            }

            if ($this->boolean('usar_java') && ! $this->filled('factor_java')) {
                $validator->errors()->add('factor_java', 'Debes indicar cuantas unidades tiene una bolsa.');
            }

            if ($this->boolean('usar_caja') && ! $this->filled('factor_caja')) {
                $validator->errors()->add('factor_caja', 'Debes indicar cuantas unidades tiene una caja.');
            }

            $producto = $this->route('producto');
            $productoId = (int) (is_object($producto) ? ($producto->id ?? 0) : $producto);
            if ($productoId <= 0) {
                return;
            }

            $presentacionesActuales = \App\Models\Inventario\ProductoPresentacion::query()
                ->where('producto_id', $productoId)
                ->whereIn('codigo', ['java', 'caja'])
                ->get()
                ->keyBy('codigo');

            $this->validarCambioFactorEmpaque(
                $validator,
                $productoId,
                'java',
                'usar_java',
                'factor_java',
                'bolsa',
                $presentacionesActuales
            );

            $this->validarCambioFactorEmpaque(
                $validator,
                $productoId,
                'caja',
                'usar_caja',
                'factor_caja',
                'caja',
                $presentacionesActuales
            );

            if (! $this->filled('nombre')) {
                return;
            }

            $producto = $this->route('producto');
            $productoId = is_object($producto) ? $producto->id : $producto;

            $existe = \App\Models\Inventario\Producto::query()
                ->when($productoId, fn ($q) => $q->where('id', '!=', $productoId))
                ->whereRaw('LOWER(nombre) = ?', [mb_strtolower((string) $this->input('nombre'))])
                ->where(function ($q) {
                    if ($this->filled('marca_id')) {
                        $q->where('marca_id', $this->input('marca_id'));
                    } else {
                        $q->whereNull('marca_id');
                    }
                })
                ->where(function ($q) {
                    if ($this->filled('contenido')) {
                        $q->whereRaw('LOWER(contenido) = ?', [mb_strtolower((string) $this->input('contenido'))]);
                    } else {
                        $q->whereNull('contenido');
                    }
                })
                ->exists();

            if ($existe) {
                $validator->errors()->add('nombre', 'Ya existe un producto con el mismo nombre, marca y contenido.');
            }

            if ($validator->errors()->has('imagen_file')) {
                Log::warning('Validacion imagen producto fallo', [
                    'user_id' => $this->user()?->id,
                    'errors' => $validator->errors()->get('imagen_file'),
                    'has_file' => $this->hasFile('imagen_file'),
                ]);
            }
        });
    }

    protected function passedValidation(): void
    {
        Log::info('StoreProductoRequest passedValidation', [
            'method' => $this->method(),
            'url' => $this->fullUrl(),
            'route' => optional($this->route())->getName(),
            'has_file' => $this->hasFile('imagen_file'),
            'base64_len' => strlen((string) $this->input('imagen_base64', '')),
        ]);
    }

    protected function failedValidation(Validator $validator): void
    {
        Log::warning('StoreProductoRequest failedValidation', [
            'method' => $this->method(),
            'url' => $this->fullUrl(),
            'route' => optional($this->route())->getName(),
            'errors' => $validator->errors()->toArray(),
            'has_file' => $this->hasFile('imagen_file'),
            'base64_len' => strlen((string) $this->input('imagen_base64', '')),
        ]);

        parent::failedValidation($validator);
    }

    public function messages(): array
    {
        return [
            'imagen_file.mimes' => 'Formato no permitido. Usa JPG, PNG, WEBP, GIF, BMP, SVG, HEIC, HEIF o AVIF.',
            'imagen_file.max' => 'La imagen no debe superar los 10 MB.',
        ];
    }

    private function validarCambioFactorEmpaque(
        Validator $validator,
        int $productoId,
        string $codigo,
        string $usarField,
        string $factorField,
        string $label,
        \Illuminate\Support\Collection $presentacionesActuales
    ): void {
        $actual = $presentacionesActuales->get($codigo);
        if (! $actual || ! (bool) $actual->activo) {
            return;
        }

        $nuevoActivo = $this->boolean($usarField);
        if (! $nuevoActivo) {
            return;
        }

        $nuevoFactor = (float) $this->input($factorField, 0);
        $factorActual = (float) ($actual->factor_unidades ?? 0);
        if ($nuevoFactor <= 0 || abs($nuevoFactor - $factorActual) < 0.0001) {
            return;
        }

        if ($this->tieneMovimientosConfirmadosEmpaque($productoId, $codigo)) {
            $validator->errors()->add(
                $factorField,
                'No puedes cambiar el factor de ' . $label . ' porque ya tiene movimientos confirmados.'
            );
        }
    }

    private function tieneMovimientosConfirmadosEmpaque(int $productoId, string $codigo): bool
    {
        $presentacionIds = DB::table('producto_presentaciones')
            ->where('producto_id', $productoId)
            ->where('codigo', $codigo)
            ->pluck('id');

        $enCompras = DB::table('detalle_compras')
            ->join('compras', 'compras.id', '=', 'detalle_compras.compra_id')
            ->where('detalle_compras.producto_id', $productoId)
            ->where('compras.estado', 'confirmada')
            ->where(function ($query) use ($codigo, $presentacionIds) {
                $query->where('detalle_compras.presentacion_codigo', $codigo);
                if ($presentacionIds->isNotEmpty()) {
                    $query->orWhereIn('detalle_compras.presentacion_id', $presentacionIds->all());
                }
            })
            ->exists();

        if ($enCompras) {
            return true;
        }

        return DB::table('detalle_ventas')
            ->join('ventas', 'ventas.id', '=', 'detalle_ventas.venta_id')
            ->where('detalle_ventas.producto_id', $productoId)
            ->where('ventas.estado', 'confirmada')
            ->where(function ($query) use ($codigo, $presentacionIds) {
                $query->where('detalle_ventas.presentacion_codigo', $codigo);
                if ($presentacionIds->isNotEmpty()) {
                    $query->orWhereIn('detalle_ventas.presentacion_id', $presentacionIds->all());
                }
            })
            ->exists();
    }
}
