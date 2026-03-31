<?php

namespace Database\Seeders;

use App\Models\Inventario\Almacen;
use App\Models\Inventario\Categoria;
use App\Models\Inventario\Marca;
use App\Models\Inventario\Producto;
use App\Models\Inventario\StockAlmacen;
use App\Models\Inventario\UnidadMedida;
use App\Models\User;
use App\Models\Compras\Proveedor;
use App\Models\Ventas\Cliente;
use Illuminate\Database\Seeder;

class DatosEjemploSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::query()->value('id') ?? 1;

        $categorias = [
            'Higiene',
            'Comestibles',
            'Golosinas',
            'Bebidas',
        ];

        foreach ($categorias as $nombre) {
            Categoria::firstOrCreate(['nombre' => $nombre], ['slug' => strtolower(str_replace(' ', '-', $nombre))]);
        }

        foreach (['Genérica', 'Pil', 'Coca Cola', 'La Francesa'] as $nombre) {
            Marca::firstOrCreate(['nombre' => $nombre]);
        }

        $unidades = [
            ['nombre' => 'Unidad', 'abreviatura' => 'u'],
            ['nombre' => 'Caja', 'abreviatura' => 'cj'],
            ['nombre' => 'Kilogramo', 'abreviatura' => 'kg'],
            ['nombre' => 'Litro', 'abreviatura' => 'l'],
        ];

        foreach ($unidades as $unidad) {
            UnidadMedida::firstOrCreate(['abreviatura' => $unidad['abreviatura']], $unidad);
        }

        Almacen::firstOrCreate(['codigo' => 'ALM-001'], [
            'nombre' => 'Almacén Central',
            'direccion' => 'Casa matriz',
            'activo' => true,
        ]);

        Proveedor::firstOrCreate(['nombre' => 'Proveedor Demo'], [
            'nit' => '12345601',
            'telefono' => '70000001',
            'email' => 'proveedor.demo@sistema.com',
            'direccion' => 'Zona Central',
            'estado' => 'activo',
        ]);

        Cliente::firstOrCreate(['nombre' => 'Cliente Mostrador'], [
            'nit_ci' => '0',
            'telefono' => '70000002',
            'email' => 'cliente.demo@sistema.com',
            'direccion' => 'Sin dirección',
            'limite_credito' => 500,
            'estado' => 'activo',
        ]);

        $catGolosinas = Categoria::where('nombre', 'Golosinas')->value('id');
        $catHigiene = Categoria::where('nombre', 'Higiene')->value('id');
        $marcaGenerica = Marca::where('nombre', 'Genérica')->value('id');
        $unidad = UnidadMedida::where('abreviatura', 'u')->value('id');

        if ($catGolosinas && $unidad) {
            Producto::firstOrCreate(
                ['codigo' => 'GOL-0001'],
                [
                    'codigo_barras' => '789000000001',
                    'nombre' => 'Caramelo surtido',
                    'categoria_id' => $catGolosinas,
                    'marca_id' => $marcaGenerica,
                    'unidad_medida_id' => $unidad,
                    'contenido' => '1u',
                    'precio_compra' => 0.50,
                    'precio_venta_minorista' => 1.00,
                    'precio_venta_mayorista' => 0.80,
                    'margen_porcentaje' => 100,
                    'impuesto_porcentaje' => 13,
                    'stock_minimo' => 50,
                    'stock_maximo' => 1000,
                    'control_lote' => false,
                    'control_vencimiento' => false,
                    'estado' => 'activo',
                    'descripcion' => 'Producto demo',
                    'created_by' => $adminId,
                ]
            );
        }

        if ($catHigiene && $unidad) {
            Producto::firstOrCreate(
                ['codigo' => 'HIG-0001'],
                [
                    'codigo_barras' => '789000000002',
                    'nombre' => 'Jabón de tocador',
                    'categoria_id' => $catHigiene,
                    'marca_id' => $marcaGenerica,
                    'unidad_medida_id' => $unidad,
                    'contenido' => '90g',
                    'precio_compra' => 4.50,
                    'precio_venta_minorista' => 7.00,
                    'precio_venta_mayorista' => 6.20,
                    'margen_porcentaje' => 55.56,
                    'impuesto_porcentaje' => 13,
                    'stock_minimo' => 20,
                    'stock_maximo' => 500,
                    'control_lote' => true,
                    'control_vencimiento' => true,
                    'estado' => 'activo',
                    'descripcion' => 'Producto demo',
                    'created_by' => $adminId,
                ]
            );
        }

        $almacenId = Almacen::where('codigo', 'ALM-001')->value('id');
        if ($almacenId) {
            foreach (Producto::all() as $producto) {
                StockAlmacen::updateOrCreate(
                    ['producto_id' => $producto->id, 'almacen_id' => $almacenId],
                    [
                        'stock_actual' => 100,
                        'stock_reservado' => 0,
                        'costo_promedio' => (float) ($producto->precio_compra ?? 0),
                    ]
                );
            }
        }
    }
}

