<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Concerns\InteractsWithSimpleSheets;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventario\QuickStoreProductoRequest;
use App\Http\Requests\Inventario\StoreProductoRequest;
use App\Models\Compras\DetalleCompra;
use App\Models\Inventario\Almacen;
use App\Models\Inventario\Categoria;
use App\Models\Inventario\Lote;
use App\Models\Inventario\Marca;
use App\Models\Inventario\Producto;
use App\Models\Inventario\ProductoPresentacion;
use App\Models\Inventario\UnidadMedida;
use App\Models\Ventas\DetalleVenta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProductoController extends Controller
{
    use InteractsWithSimpleSheets;

    private array $columnasExport = [
        'id' => 'ID',
        'codigo' => 'CODIGO',
        'nombre' => 'NOMBRE',
        'codigo_barras' => 'CODIGO_BARRAS',
        'categoria' => 'CATEGORIA',
        'marca' => 'MARCA',
        'unidad' => 'UNIDAD',
        'precio_compra' => 'PRECIO_COMPRA',
        'precio_venta_minorista' => 'PRECIO_VENTA_MINORISTA',
        'precio_venta_mayorista' => 'PRECIO_VENTA_MAYORISTA',
        'stock' => 'STOCK',
        'estado' => 'ESTADO',
        'descripcion' => 'DESCRIPCION',
    ];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $estado = $request->query('estado');

        $query = Producto::query()
            ->when($q !== '', fn ($builder) => $this->aplicarBusquedaProductos($builder, $q))
            ->when(in_array($estado, ['activo', 'inactivo', 'descontinuado'], true), fn ($builder) => $builder->where('estado', $estado));

        $productos = (clone $query)
            ->with(['categoria', 'marca', 'unidadMedida'])
            ->withSum('stockAlmacenes', 'stock_actual')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $stockQuery = (clone $query)
            ->withSum('stockAlmacenes', 'stock_actual')
            ->get(['id', 'stock_minimo']);

        $resumen = [
            'total' => (clone $query)->count(),
            'activos' => (clone $query)->where('estado', 'activo')->count(),
            'descontinuados' => (clone $query)->where('estado', 'descontinuado')->count(),
            'stock_bajo' => $stockQuery->filter(function ($producto) {
                $stockActual = (float) ($producto->stock_almacenes_sum_stock_actual ?? 0);
                return $stockActual <= (float) ($producto->stock_minimo ?? 0);
            })->count(),
        ];

        $filtrosActivos = collect([
            $q !== '' ? 'Busqueda' : null,
            in_array($estado, ['activo', 'inactivo', 'descontinuado'], true) ? 'Estado' : null,
        ])->filter()->values();

        return view('inventario.productos.index', compact('productos', 'q', 'estado', 'resumen', 'filtrosActivos'));
    }

    public function sugerencias(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $estado = trim((string) $request->query('estado', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $items = Producto::query()
            ->select(['id', 'codigo', 'nombre', 'codigo_barras', 'estado'])
            ->when(in_array($estado, ['activo', 'inactivo', 'descontinuado'], true), fn ($query) => $query->where('estado', $estado))
            ->where(function ($query) use ($q) {
                $query->where('nombre', 'like', "%{$q}%")
                    ->orWhere('codigo', 'like', "%{$q}%")
                    ->orWhere('codigo_barras', 'like', "%{$q}%");
            })
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn ($p) => [
                'id' => (int) $p->id,
                'codigo' => (string) ($p->codigo ?? ''),
                'nombre' => (string) ($p->nombre ?? ''),
                'codigo_barras' => (string) ($p->codigo_barras ?? ''),
                'estado' => (string) ($p->estado ?? ''),
                'texto' => trim((string) (($p->codigo ?? '') . ' - ' . ($p->nombre ?? ''))),
            ])
            ->values();

        return response()->json($items);
    }

    public function exportarXlsx(Request $request): Response
    {
        $productos = $this->queryProductosFiltrados($request)->get();
        $columns = collect((array) $request->input('columns', $request->query('columns', [])))
            ->filter(fn ($c) => array_key_exists((string) $c, $this->columnasExport))
            ->values()
            ->all();
        if (count($columns) === 0) {
            $columns = ['codigo', 'nombre', 'categoria', 'precio_venta_minorista', 'stock'];
        }
        $headers = array_map(fn ($col) => $this->columnasExport[$col], $columns);
        $rows = [$headers];

        foreach ($productos as $producto) {
            $row = [];
            foreach ($columns as $col) {
                $row[] = $this->valorColumnaProducto($producto, $col);
            }
            $rows[] = $row;
        }

        $sheetXml = $this->buildXlsxSheetXml($rows);
        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Productos" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="1"><fill><patternFill patternType="none"/></fill></fills>'
            . '<borders count="1"><border/></borders>'
            . '<cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="1"><xf xfId="0"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>',
            'xl/worksheets/sheet1.xml' => $sheetXml,
        ];

        $xlsx = $this->buildZipWithoutExtension($files);

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="productos_export.xlsx"',
            'Content-Length' => (string) strlen($xlsx),
        ]);
    }

    public function exportarPdf(Request $request): Response
    {
        $columns = collect((array) $request->input('columns', []))
            ->filter(fn ($c) => array_key_exists((string) $c, $this->columnasExport))
            ->values()
            ->all();
        if (count($columns) === 0) {
            $columns = ['codigo', 'nombre', 'categoria', 'precio_venta_minorista', 'stock'];
        }

        $productos = $this->queryProductosFiltrados($request)->get();

        return response()->view('inventario.productos.export_pdf', [
            'productos' => $productos,
            'columns' => $columns,
            'columnasExport' => $this->columnasExport,
            'q' => trim((string) $request->input('q', $request->query('q', ''))),
            'estado' => $request->input('estado', $request->query('estado')),
        ]);
    }

    public function create(): View
    {
        return view('inventario.productos.create', [
            'producto' => new Producto(),
            'categorias' => Categoria::orderBy('nombre')->get(),
            'marcas' => Marca::orderBy('nombre')->get(),
            'unidades' => UnidadMedida::orderBy('nombre')->get(),
            'stockActualInventario' => 0,
            'ultimoPrecioCompra' => null,
            'stockPorAlmacen' => collect(),
        ]);
    }

    public function store(StoreProductoRequest $request): RedirectResponse
    {
        $producto = $this->crearProductoDesdeDatos($request, $request->validated());
        $this->registrarBitacoraProducto('producto.creado', $producto, ['nombre' => $producto->nombre, 'codigo' => $producto->codigo]);

        if ($request->boolean('create_another')) {
            return redirect()
                ->route('inventario.productos.create')
                ->with('success', 'Producto creado correctamente. Ya puedes cargar el siguiente.');
        }

        return redirect()
            ->route('inventario.productos.show', $producto)
            ->with('success', 'Producto creado correctamente.');
    }

    public function quickStore(QuickStoreProductoRequest $request): JsonResponse
    {
        $producto = $this->crearProductoDesdeDatos($request, $request->validated());
        $producto->load(['presentaciones' => fn ($q) => $q->where('activo', true)->orderByDesc('es_base')->orderBy('id')]);

        return response()->json([
            'message' => 'Producto creado correctamente.',
            'item' => [
                'id' => (int) $producto->id,
                'codigo' => (string) ($producto->codigo ?? ''),
                'nombre' => (string) $producto->nombre,
                'precio_venta_minorista' => (float) $producto->precio_venta_minorista,
                'presentaciones' => $producto->presentaciones->map(fn ($p) => [
                    'id' => (int) $p->id,
                    'nombre' => (string) $p->nombre,
                    'factor' => (float) $p->factor_unidades,
                    'precio' => (float) ($p->precio_venta_referencia ?? 0),
                    'es_base' => (bool) $p->es_base,
                ])->values()->all(),
            ],
        ], 201);
    }

    public function show(Producto $producto): View
    {
        $producto->load(['categoria', 'marca', 'unidadMedida', 'stockAlmacenes.almacen', 'lotes.almacen', 'creador']);

        $ultimasCompras = DetalleCompra::query()
            ->with(['compra.proveedor'])
            ->where('producto_id', $producto->id)
            ->whereHas('compra', fn ($q) => $q->where('estado', 'confirmada'))
            ->join('compras', 'compras.id', '=', 'detalle_compras.compra_id')
            ->orderByDesc('compras.fecha')
            ->orderByDesc('compras.id')
            ->select('detalle_compras.*')
            ->limit(10)
            ->get();

        $ultimasVentas = DetalleVenta::query()
            ->with(['venta.cliente'])
            ->where('producto_id', $producto->id)
            ->whereHas('venta', fn ($q) => $q->where('estado', 'confirmada'))
            ->join('ventas', 'ventas.id', '=', 'detalle_ventas.venta_id')
            ->orderByDesc('ventas.fecha')
            ->orderByDesc('ventas.id')
            ->select('detalle_ventas.*')
            ->limit(10)
            ->get();

        $stockActualInventario = (float) $producto->stockAlmacenes->sum('stock_actual');
        $estadoStock = $this->resolverEstadoStock($producto, $stockActualInventario);

        $sugeridos = Producto::query()
            ->with(['marca'])
            ->where('id', '!=', $producto->id)
            ->where('estado', 'activo')
            ->where('categoria_id', $producto->categoria_id)
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $sustitutos = Producto::query()
            ->with(['marca'])
            ->where('id', '!=', $producto->id)
            ->where('estado', 'activo')
            ->where('categoria_id', $producto->categoria_id)
            ->when($producto->contenido, fn ($q) => $q->where('contenido', $producto->contenido))
            ->orderByDesc('precio_venta_minorista')
            ->limit(6)
            ->get();

        $lotesProximos = Lote::query()
            ->with('almacen')
            ->where('producto_id', $producto->id)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '>=', now()->toDateString())
            ->whereDate('fecha_vencimiento', '<=', now()->addDays(60)->toDateString())
            ->orderBy('fecha_vencimiento')
            ->limit(10)
            ->get();

        $bitacoraProducto = DB::table('bitacora')
            ->leftJoin('users', 'users.id', '=', 'bitacora.user_id')
            ->where('bitacora.modelo', Producto::class)
            ->where('bitacora.modelo_id', $producto->id)
            ->orderByDesc('bitacora.id')
            ->limit(15)
            ->get([
                'bitacora.*',
                'users.name as usuario_nombre',
            ]);

        return view('inventario.productos.show', compact(
            'producto',
            'ultimasCompras',
            'ultimasVentas',
            'stockActualInventario',
            'estadoStock',
            'sugeridos',
            'sustitutos',
            'lotesProximos',
            'bitacoraProducto'
        ));
    }

    public function edit(Producto $producto): View
    {
        $producto->load(['stockAlmacenes.almacen', 'presentaciones'])
            ->loadSum('stockAlmacenes as stock_actual_inventario', 'stock_actual');

        return view('inventario.productos.edit', [
            'producto' => $producto,
            'categorias' => Categoria::orderBy('nombre')->get(),
            'marcas' => Marca::orderBy('nombre')->get(),
            'unidades' => UnidadMedida::orderBy('nombre')->get(),
            'stockActualInventario' => (float) ($producto->stock_actual_inventario ?? 0),
            'ultimoPrecioCompra' => $this->obtenerUltimoPrecioCompraConfirmada((int) $producto->id),
            'stockPorAlmacen' => $producto->stockAlmacenes,
        ]);
    }

    public function update(StoreProductoRequest $request, Producto $producto): RedirectResponse
    {
        $before = $producto->only([
            'codigo', 'nombre', 'categoria_id', 'marca_id', 'unidad_medida_id',
            'precio_venta_minorista', 'precio_venta_mayorista', 'margen_porcentaje', 'estado'
        ]);

        $data = $this->resolverCatalogos($request->validated());
        $presentacionesPayload = [
            'usar_java' => (bool) ($data['usar_java'] ?? false),
            'factor_java' => $data['factor_java'] ?? null,
            'precio_venta_java' => $data['precio_venta_java'] ?? null,
            'usar_caja' => (bool) ($data['usar_caja'] ?? false),
            'factor_caja' => $data['factor_caja'] ?? null,
            'precio_venta_caja' => $data['precio_venta_caja'] ?? null,
        ];
        unset(
            $data['usar_java'],
            $data['factor_java'],
            $data['precio_venta_java'],
            $data['usar_caja'],
            $data['factor_caja'],
            $data['precio_venta_caja'],
        );

        $ultimoPrecioCompra = $this->obtenerUltimoPrecioCompraConfirmada((int) $producto->id);
        if ($ultimoPrecioCompra !== null) {
            $data['precio_compra'] = $ultimoPrecioCompra;
        }
        $data['impuesto_porcentaje'] = 0;

        $rutaNuevaImagen = $this->procesarImagenRequest($request, $data, $producto->id);
        $imagenIntentada = $request->hasFile('imagen_file') || ! empty($data['imagen_base64']);
        if ($imagenIntentada && empty($rutaNuevaImagen)) {
            return back()
                ->withInput()
                ->withErrors(['imagen_file' => 'No se pudo procesar la imagen seleccionada. Intenta con JPG o PNG y vuelve a guardar.']);
        }

        // Reemplazar la imagen solo si la nueva se guardo correctamente.
        if (! empty($rutaNuevaImagen)) {
            $rutaImagenAnterior = $producto->imagen;
            $data['imagen'] = $rutaNuevaImagen;

            if (! empty($rutaImagenAnterior) && $rutaImagenAnterior !== $rutaNuevaImagen) {
                Storage::disk('public')->delete($rutaImagenAnterior);
            }
        }
        unset($data['imagen_file']);
        unset($data['imagen_base64']);
        $data['margen_porcentaje'] = $this->calcularMargenPorcentaje(
            (float) ($data['precio_compra'] ?? $producto->precio_compra ?? 0),
            (float) ($data['precio_venta_minorista'] ?? $producto->precio_venta_minorista ?? 0)
        );

        $producto->update($data);
        $this->sincronizarPresentacionesProducto($producto, $presentacionesPayload);
        $producto->refresh();
        $after = $producto->only([
            'codigo', 'nombre', 'categoria_id', 'marca_id', 'unidad_medida_id',
            'precio_venta_minorista', 'precio_venta_mayorista', 'margen_porcentaje', 'estado'
        ]);
        $changes = [];
        foreach ($after as $k => $v) {
            if (($before[$k] ?? null) != $v) {
                $changes[$k] = ['antes' => $before[$k] ?? null, 'despues' => $v];
            }
        }
        $this->registrarBitacoraProducto('producto.actualizado', $producto, ['cambios' => $changes]);

        return redirect()
            ->route('inventario.productos.show', $producto)
            ->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        $stockActual = (float) $producto->stockAlmacenes()->sum('stock_actual');
        if ($stockActual > 0) {
            return redirect()
                ->route('inventario.productos.show', $producto)
                ->with('warning', 'No se puede eliminar el producto porque tiene stock en inventario.');
        }

        $this->registrarBitacoraProducto('producto.eliminado', $producto, ['nombre' => $producto->nombre]);
        if (! empty($producto->imagen)) {
            Storage::disk('public')->delete($producto->imagen);
        }
        $producto->delete();

        return redirect()
            ->route('inventario.productos.index')
            ->with('success', 'Producto eliminado correctamente.');
    }
    public function importar(Request $request): RedirectResponse
    {
        $action = (string) $request->input('import_action', '');
        $token = trim((string) $request->input('import_token', ''));

        $headers = [];
        $records = [];

        if (in_array($action, ['overwrite', 'cancel'], true) && $token !== '') {
            $pending = $this->obtenerImportPendiente($token);
            if ($pending === null) {
                return back()->withErrors(['archivo_importacion' => 'La sesion de importacion expiro. Vuelve a cargar el archivo.']);
            }

            if ($action === 'cancel') {
                $this->eliminarImportPendiente($token);
                return back()->with('warning', 'Importacion cancelada por el usuario.');
            }

            $headers = (array) ($pending['headers'] ?? []);
            $records = (array) ($pending['records'] ?? []);
            $this->eliminarImportPendiente($token);
        } else {
            $validated = $request->validate([
                'archivo_importacion' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
            ], [
                'archivo_importacion.required' => 'Debes seleccionar un archivo para importar.',
                'archivo_importacion.mimes' => 'El archivo debe ser CSV, XLS o XLSX.',
            ]);

            $file = $validated['archivo_importacion'];
            $ext = strtolower((string) $file->getClientOriginalExtension());
            if ($ext === 'xls') {
                return back()->with('warning', 'Formato XLS no soportado. Usa XLSX o CSV UTF-8.');
            }

            $path = $file->getRealPath();
            if ($path === false || ! is_readable($path)) {
                return back()->withErrors(['archivo_importacion' => 'No se pudo leer el archivo subido.']);
            }

            if ($ext === 'xlsx') {
                [$headers, $records] = $this->leerRegistrosDesdeXlsx($path);
                if (count($headers) === 0) {
                    return back()->withErrors(['archivo_importacion' => 'No se detectaron columnas en el XLSX.']);
                }
            } else {
                $lines = @file($path, FILE_IGNORE_NEW_LINES);
                if (! is_array($lines) || count($lines) === 0) {
                    return back()->withErrors(['archivo_importacion' => 'El archivo esta vacio.']);
                }
                $sep = $this->detectarSeparadorCsv((string) $lines[0]);
                $headers = $this->normalizarHeadersCsv(str_getcsv((string) $lines[0], $sep));
                for ($i = 1; $i < count($lines); $i++) {
                    $rawLine = trim((string) $lines[$i]);
                    if ($rawLine === '') {
                        continue;
                    }

                    $values = str_getcsv((string) $lines[$i], $sep);
                    if (count($values) === 1 && str_contains((string) $values[0], ';') && $sep !== ';') {
                        $values = str_getcsv((string) $lines[$i], ';');
                    }
                    $row = array_combine($headers, array_pad($values, count($headers), null));
                    if (! is_array($row)) {
                        continue;
                    }
                    $records[] = ['line' => $i + 1, 'row' => $row];
                }
            }

            $requiredHeaders = ['codigo', 'nombre'];
            foreach ($requiredHeaders as $required) {
                if (! in_array($required, $headers, true)) {
                    return back()->withErrors([
                        'archivo_importacion' => "Falta la columna obligatoria: {$required}. Descarga y usa la plantilla.",
                    ]);
                }
            }

            $duplicados = $this->detectarDuplicadosCodigo($records);
            if (count($duplicados) > 0) {
                $pendingToken = $this->guardarImportPendiente($headers, $records);
                return back()
                    ->with('warning', 'Se encontraron productos con codigo ya existente.')
                    ->with('import_pending', [
                        'token' => $pendingToken,
                        'count' => count($duplicados),
                        'ejemplos' => array_slice($duplicados, 0, 5),
                    ]);
            }
        }

        $created = 0;
        $updated = 0;
        $errors = [];
        $userId = $this->actorId();

        foreach ($records as $record) {
            $line = (int) ($record['line'] ?? 0);
            $row = (array) ($record['row'] ?? []);

            try {
                $codigo = strtoupper(preg_replace('/\s+/', '', (string) ($row['codigo'] ?? '')));
                $nombre = Str::upper(trim((string) ($row['nombre'] ?? '')));
                $categoriaNombre = Str::upper(trim((string) ($row['categoria'] ?? '')));
                $unidadAbrev = strtoupper(trim((string) ($row['unidad_abreviatura'] ?? '')));

                if ($codigo === '') {
                    $errors[] = "Linea {$line}: Codigo es obligatorio.";
                    continue;
                }
                if ($nombre === '') {
                    $errors[] = "Linea {$line}: Nombre de producto es obligatorio.";
                    continue;
                }
                if ($categoriaNombre === '') {
                    $errors[] = "Linea {$line}: Categoria es obligatoria.";
                    continue;
                }
                if ($unidadAbrev === '') {
                    $errors[] = "Linea {$line}: Unidad abreviatura es obligatoria.";
                    continue;
                }

                $precioCompra = (float) ($row['precio_compra'] ?? 0);
                $precioMinorista = (float) ($row['precio_venta_minorista'] ?? 0);
                $precioMayorista = (float) ($row['precio_venta_mayorista'] ?? 0);
                if ($precioMinorista < $precioCompra || $precioMayorista < $precioCompra) {
                    $errors[] = "Linea {$line}: precio de venta no puede ser menor al precio de compra.";
                    continue;
                }

                $categoria = Categoria::firstOrCreate(
                    ['nombre' => $categoriaNombre],
                    ['slug' => Str::slug($categoriaNombre), 'activo' => true]
                );

                $unidadNombre = Str::upper(trim((string) ($row['unidad'] ?? '')));
                $unidad = UnidadMedida::firstOrCreate(
                    ['abreviatura' => $unidadAbrev],
                    ['nombre' => $unidadNombre !== '' ? $unidadNombre : $unidadAbrev]
                );

                $marcaId = null;
                $marcaNombre = Str::upper(trim((string) ($row['marca'] ?? '')));
                if ($marcaNombre !== '') {
                    $marcaId = Marca::firstOrCreate(['nombre' => $marcaNombre], ['activo' => true])->id;
                }

                $estado = in_array((string) ($row['estado'] ?? ''), ['activo', 'inactivo', 'descontinuado'], true)
                    ? (string) $row['estado']
                    : 'activo';

                $codigoBarras = $this->upperNullable($row['codigo_barras'] ?? null);
                $producto = Producto::query()
                    ->where('codigo', $codigo)
                    ->first();

                if ($codigoBarras !== null) {
                    $conflictoCodigo = Producto::query()
                        ->where('codigo_barras', $codigoBarras)
                        ->when($producto, fn ($q) => $q->where('id', '!=', $producto->id))
                        ->exists();
                    if ($conflictoCodigo) {
                        $errors[] = "Linea {$line}: codigo de barras {$codigoBarras} ya existe en otro producto.";
                        continue;
                    }
                }

                $payload = [
                    'codigo' => $codigo,
                    'codigo_barras' => $codigoBarras,
                    'nombre' => $nombre,
                    'categoria_id' => $categoria->id,
                    'marca_id' => $marcaId,
                    'unidad_medida_id' => $unidad->id,
                    'contenido' => $this->upperNullable($row['contenido'] ?? null),
                    'precio_compra' => $precioCompra,
                    'precio_venta_minorista' => $precioMinorista,
                    'precio_venta_mayorista' => $precioMayorista,
                    'margen_porcentaje' => $this->calcularMargenPorcentaje($precioCompra, $precioMinorista),
                    'impuesto_porcentaje' => 0,
                    'stock_minimo' => (int) ($row['stock_minimo'] ?? 0),
                    'stock_maximo' => (int) ($row['stock_maximo'] ?? 9999),
                    'control_lote' => in_array(strtolower((string) ($row['control_lote'] ?? '0')), ['1', 'si', 'sí', 'true'], true),
                    'control_vencimiento' => in_array(strtolower((string) ($row['control_vencimiento'] ?? '0')), ['1', 'si', 'sí', 'true'], true),
                    'estado' => $estado,
                    'descripcion' => $this->upperNullable($row['descripcion'] ?? null),
                ];

                if ($producto) {
                    $producto->update($payload);
                    $updated++;
                } else {
                    $payload['created_by'] = $userId;
                    Producto::create($payload);
                    $created++;
                }
            } catch (\Throwable $e) {
                Log::error('Error importando linea de productos', [
                    'line' => $line,
                    'error' => $e->getMessage(),
                ]);
                $errors[] = "Linea {$line}: error inesperado, revisa los datos de esa fila.";
            }
        }

        $msg = "Importacion completada. Nuevos: {$created}, actualizados: {$updated}.";
        if (count($errors) > 0) {
            $msg .= ' Con observaciones: ' . implode(' | ', array_slice($errors, 0, 5));
            if (count($errors) > 5) {
                $msg .= ' | ...';
            }
            return back()->with('warning', $msg);
        }

        return back()->with('import_success', $msg);
    }

    public function plantillaImportacion(): Response
    {
        $filename = 'plantilla_productos_importacion.xlsx';
        $columns = [
            'codigo',
            'nombre',
            'codigo_barras',
            'categoria',
            'marca',
            'unidad',
            'unidad_abreviatura',
            'contenido',
            'precio_compra',
            'precio_venta_minorista',
            'precio_venta_mayorista',
            'stock_minimo',
            'stock_maximo',
            'control_lote',
            'control_vencimiento',
            'estado',
            'descripcion',
        ];

        $sample = [
            'GOL-1001',
            'Caramelo menta',
            '1234567890123',
            'Golosinas',
            'Mi Marca',
            'Unidad',
            'UND',
            '50g',
            '2.50',
            '3.20',
            '3.00',
            '5',
            '500',
            '0',
            '0',
            'activo',
            'Producto de ejemplo para importacion',
        ];

        $sheetXml = $this->buildXlsxSheetXml([$columns, $sample]);
        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Productos" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="1"><fill><patternFill patternType="none"/></fill></fills>'
            . '<borders count="1"><border/></borders>'
            . '<cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="1"><xf xfId="0"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>',
            'xl/worksheets/sheet1.xml' => $sheetXml,
        ];

        $xlsx = $this->buildZipWithoutExtension($files);

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($xlsx),
        ]);
    }

    private function resolverCatalogos(array $data): array
    {
        if (! empty($data['categoria_nombre_nueva'])) {
            $nombreCategoria = Str::upper(trim((string) $data['categoria_nombre_nueva']));
            $categoria = Categoria::firstOrCreate(
                ['nombre' => $nombreCategoria],
                ['slug' => Str::slug($nombreCategoria), 'activo' => true]
            );
            $data['categoria_id'] = $categoria->id;
        }

        if (! empty($data['marca_nombre_nueva'])) {
            $nombreMarca = Str::upper(trim((string) $data['marca_nombre_nueva']));
            $marca = Marca::firstOrCreate(
                ['nombre' => $nombreMarca],
                ['activo' => true]
            );
            $data['marca_id'] = $marca->id;
        }

        if (! empty($data['unidad_nombre_nueva'])) {
            $abreviatura = strtoupper((string) ($data['unidad_abreviatura_nueva'] ?? ''));
            $unidadNombre = Str::upper(trim((string) $data['unidad_nombre_nueva']));
            $unidad = UnidadMedida::firstOrCreate(
                ['abreviatura' => $abreviatura],
                ['nombre' => $unidadNombre]
            );

            if (blank($unidad->nombre)) {
                $unidad->update(['nombre' => $unidadNombre]);
            }

            $data['unidad_medida_id'] = $unidad->id;
        }

        unset(
            $data['categoria_nombre_nueva'],
            $data['marca_nombre_nueva'],
            $data['unidad_nombre_nueva'],
            $data['unidad_abreviatura_nueva']
        );

        return $data;
    }

    private function crearProductoDesdeDatos(Request $request, array $data): Producto
    {
        $data = $this->resolverCatalogos($data);
        $data['created_by'] = $this->actorId();
        $data['impuesto_porcentaje'] = 0;

        $rutaImagen = $this->procesarImagenRequest($request, $data, null);
        if (! empty($rutaImagen)) {
            $data['imagen'] = $rutaImagen;
        }
        if (! empty($data['imagen_base64']) && empty($rutaImagen)) {
            Log::warning('Producto store: imagen_base64 recibida pero no se pudo procesar', [
                'user_id' => $this->actorIdOrNull(),
                'len' => strlen((string) $data['imagen_base64']),
            ]);
        }
        unset($data['imagen_file']);
        unset($data['imagen_base64']);
        $data['margen_porcentaje'] = $this->calcularMargenPorcentaje(
            (float) ($data['precio_compra'] ?? 0),
            (float) ($data['precio_venta_minorista'] ?? 0)
        );

        $presentacionesPayload = [
            'usar_java' => (bool) ($data['usar_java'] ?? false),
            'factor_java' => $data['factor_java'] ?? null,
            'precio_venta_java' => $data['precio_venta_java'] ?? null,
            'usar_caja' => (bool) ($data['usar_caja'] ?? false),
            'factor_caja' => $data['factor_caja'] ?? null,
            'precio_venta_caja' => $data['precio_venta_caja'] ?? null,
        ];
        unset(
            $data['usar_java'],
            $data['factor_java'],
            $data['precio_venta_java'],
            $data['usar_caja'],
            $data['factor_caja'],
            $data['precio_venta_caja'],
        );

        $producto = Producto::create($data);
        $this->sincronizarPresentacionesProducto($producto, $presentacionesPayload);

        return $producto;
    }

    private function queryProductosFiltrados(Request $request)
    {
        $q = trim((string) ($request->input('q', $request->query('q', ''))));
        $estado = $request->input('estado', $request->query('estado'));

        return Producto::query()
            ->with(['categoria', 'marca', 'unidadMedida'])
            ->withSum('stockAlmacenes', 'stock_actual')
            ->when($q !== '', fn ($query) => $this->aplicarBusquedaProductos($query, $q))
            ->when(in_array($estado, ['activo', 'inactivo', 'descontinuado'], true), fn ($query) => $query->where('estado', $estado))
            ->orderByDesc('id');
    }

    private function aplicarBusquedaProductos($query, string $q): void
    {
        $term = trim($q);
        if ($term === '') {
            return;
        }

        $terms = collect([$term]);
        if (str_contains($term, ' - ')) {
            [$izq, $der] = array_pad(explode(' - ', $term, 2), 2, '');
            if (trim($izq) !== '') {
                $terms->push(trim($izq));
            }
            if (trim($der) !== '') {
                $terms->push(trim($der));
            }
        }

        $terms = $terms
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique()
            ->values();

        $query->where(function ($outer) use ($terms) {
            foreach ($terms as $t) {
                $outer->orWhere(function ($inner) use ($t) {
                    $inner->where('nombre', 'like', "%{$t}%")
                        ->orWhere('codigo', 'like', "%{$t}%")
                        ->orWhere('codigo_barras', 'like', "%{$t}%");
                });
            }
        });
    }

    private function valorColumnaProducto(Producto $producto, string $col): string
    {
        return match ($col) {
            'id' => (string) $producto->id,
            'codigo' => (string) ($producto->codigo ?? ''),
            'nombre' => (string) $producto->nombre,
            'codigo_barras' => (string) ($producto->codigo_barras ?? ''),
            'categoria' => (string) ($producto->categoria->nombre ?? ''),
            'marca' => (string) ($producto->marca->nombre ?? ''),
            'unidad' => (string) ($producto->unidadMedida->abreviatura ?? ''),
            'precio_compra' => number_format((float) $producto->precio_compra, 2, '.', ''),
            'precio_venta_minorista' => number_format((float) $producto->precio_venta_minorista, 2, '.', ''),
            'precio_venta_mayorista' => number_format((float) $producto->precio_venta_mayorista, 2, '.', ''),
            'stock' => number_format((float) ($producto->stock_almacenes_sum_stock_actual ?? 0), 4, '.', ''),
            'estado' => (string) $producto->estado,
            'descripcion' => (string) ($producto->descripcion ?? ''),
            default => '',
        };
    }

    private function resolverEstadoStock(Producto $producto, float $stockActual): array
    {
        $min = (float) ($producto->stock_minimo ?? 0);
        $max = (float) ($producto->stock_maximo ?? 0);

        if ($stockActual <= $min) {
            return ['label' => 'Bajo minimo', 'class' => 'badge-danger'];
        }
        if ($max > 0 && $stockActual >= $max) {
            return ['label' => 'Sobre stock', 'class' => 'badge-warn'];
        }

        return ['label' => 'Normal', 'class' => 'badge-ok-soft'];
    }

    private function obtenerUltimoPrecioCompraConfirmada(int $productoId): ?float
    {
        $detalle = DetalleCompra::query()
            ->select('detalle_compras.costo_unitario')
            ->join('compras', 'compras.id', '=', 'detalle_compras.compra_id')
            ->where('detalle_compras.producto_id', $productoId)
            ->where('compras.estado', 'confirmada')
            ->orderByDesc('compras.fecha')
            ->orderByDesc('compras.id')
            ->orderByDesc('detalle_compras.id')
            ->first();

        return $detalle ? (float) $detalle->costo_unitario : null;
    }

    private function sincronizarPresentacionesProducto(Producto $producto, array $payload): void
    {
        $producto->ensurePresentacionBase();

        $base = ProductoPresentacion::query()
            ->where('producto_id', $producto->id)
            ->where('es_base', true)
            ->first();

        if (! $base) {
            return;
        }

        $base->update([
            'nombre' => strtoupper((string) ($producto->unidadMedida()->value('abreviatura') ?? $base->nombre ?? 'UND')),
            'factor_unidades' => 1,
            'precio_venta_referencia' => (float) ($producto->precio_venta_minorista ?? 0),
            'activo' => true,
        ]);

        $javaActiva = (bool) ($payload['usar_java'] ?? false);
        $cajaActiva = (bool) ($payload['usar_caja'] ?? false);
        $factorJava = (float) ($payload['factor_java'] ?? 0);
        $factorCaja = (float) ($payload['factor_caja'] ?? 0);

        $this->guardarPresentacionEmpaque(
            $producto,
            'java',
            'BOLSA',
            $javaActiva,
            $factorJava,
            $javaActiva
                ? (float) ($payload['precio_venta_java'] ?? 0)
                : (float) ($producto->precio_venta_minorista ?? 0) * max(1, $factorJava)
        );

        $this->guardarPresentacionEmpaque(
            $producto,
            'caja',
            'CAJA',
            $cajaActiva,
            $factorCaja,
            $cajaActiva
                ? (float) ($payload['precio_venta_caja'] ?? 0)
                : (float) ($producto->precio_venta_minorista ?? 0) * max(1, $factorCaja)
        );
    }

    private function guardarPresentacionEmpaque(
        Producto $producto,
        string $codigo,
        string $nombre,
        bool $activa,
        float $factor,
        float $precio
    ): void {
        $existente = ProductoPresentacion::query()
            ->where('producto_id', $producto->id)
            ->where('codigo', $codigo)
            ->first();

        if (! $activa || $factor <= 1) {
            if ($existente) {
                $existente->update(['activo' => false]);
            }
            return;
        }

        if (! $existente) {
            ProductoPresentacion::create([
                'producto_id' => $producto->id,
                'codigo' => $codigo,
                'nombre' => $nombre,
                'factor_unidades' => $factor,
                'precio_venta_referencia' => $precio > 0 ? $precio : null,
                'es_base' => false,
                'activo' => true,
            ]);
            return;
        }

        $existente->update([
            'nombre' => $nombre,
            'factor_unidades' => $factor,
            'precio_venta_referencia' => $precio > 0 ? $precio : null,
            'activo' => true,
        ]);
    }

    private function registrarBitacoraProducto(string $accion, Producto $producto, array $payload = []): void
    {
        try {
            DB::table('bitacora')->insert([
                'user_id' => $this->actorIdOrNull(),
                'accion' => $accion,
                'modelo' => Producto::class,
                'modelo_id' => $producto->id,
                'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'ip' => request()->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable) {
            // No bloquear flujo principal si falla bitacora
        }
    }

    private function calcularMargenPorcentaje(float $costo, float $precioVenta): float
    {
        if ($costo <= 0) {
            return 0.00;
        }

        return round((($precioVenta - $costo) / $costo) * 100, 2);
    }

    private function procesarImagenRequest(StoreProductoRequest $request, array $data, ?int $productoId): ?string
    {
        if ($request->hasFile('imagen_file')) {
            $file = $request->file('imagen_file');
            if ($file && $file->isValid()) {
                $ruta = $file->store('productos', 'public');
                Log::info('Producto imagen subida via archivo', [
                    'producto_id' => $productoId,
                    'user_id' => $this->actorIdOrNull(),
                    'name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'mime' => $file->getClientMimeType(),
                    'ruta' => $ruta,
                ]);

                return $ruta;
            }

            Log::warning('Producto imagen archivo invalido', [
                'producto_id' => $productoId,
                'user_id' => $this->actorIdOrNull(),
                'upload_error' => $file?->getError(),
                'upload_error_msg' => $file?->getErrorMessage(),
            ]);
        }

        if (! empty($data['imagen_base64'])) {
            $ruta = $this->guardarImagenDesdeBase64((string) $data['imagen_base64']);
            Log::info('Producto imagen procesada via base64', [
                'producto_id' => $productoId,
                'user_id' => $this->actorIdOrNull(),
                'len' => strlen((string) $data['imagen_base64']),
                'ruta' => $ruta,
            ]);

            return $ruta;
        }

        Log::info('Producto imagen no enviada en request', [
            'producto_id' => $productoId,
            'user_id' => $this->actorIdOrNull(),
            'has_file' => $request->hasFile('imagen_file'),
            'base64_len' => strlen((string) ($data['imagen_base64'] ?? '')),
        ]);

        return null;
    }

    private function guardarImagenDesdeBase64(string $imagenBase64): ?string
    {
        if (! preg_match('/^data:image\/([a-zA-Z0-9.+-]+);base64,(.+)$/s', $imagenBase64, $matches)) {
            return null;
        }

        $mime = strtolower((string) $matches[1]);
        $payload = preg_replace('/\s+/', '', (string) $matches[2]);
        if ($payload === null) {
            return null;
        }

        $bytes = base64_decode($payload, true);
        if ($bytes === false) {
            return null;
        }

        $extension = match ($mime) {
            'jpeg', 'jpg' => 'jpg',
            'png' => 'png',
            'webp' => 'webp',
            'gif' => 'gif',
            'bmp' => 'bmp',
            default => null,
        };
        if ($extension === null) {
            return null;
        }

        $ruta = 'productos/' . Str::uuid() . '.' . $extension;
        Storage::disk('public')->put($ruta, $bytes);

        return $ruta;
    }

    private function csvNullable(mixed $value): ?string
    {
        $v = trim((string) ($value ?? ''));
        return $v === '' ? null : $v;
    }

    private function upperNullable(mixed $value): ?string
    {
        $v = $this->csvNullable($value);
        return $v === null ? null : Str::upper($v);
    }

    private function detectarDuplicadosCodigo(array $records): array
    {
        $codigos = collect($records)
            ->map(fn ($r) => strtoupper(preg_replace('/\s+/', '', (string) (($r['row']['codigo'] ?? '')))))
            ->filter()
            ->unique()
            ->values();

        if ($codigos->isEmpty()) {
            return [];
        }

        $existentes = Producto::query()
            ->whereIn('codigo', $codigos->all())
            ->get(['codigo'])
            ->map(fn ($p) => strtoupper((string) $p->codigo))
            ->all();
        $map = array_fill_keys($existentes, true);

        $duplicados = [];
        foreach ($records as $record) {
            $line = (int) ($record['line'] ?? 0);
            $row = (array) ($record['row'] ?? []);
            $codigo = strtoupper(preg_replace('/\s+/', '', (string) ($row['codigo'] ?? '')));
            if ($codigo === '') {
                continue;
            }
            if (isset($map[$codigo])) {
                $duplicados[] = [
                    'line' => $line,
                    'codigo' => $codigo,
                ];
            }
        }

        return $duplicados;
    }

    private function validarCodigoNombreCoincidenConProductos(array $records): array
    {
        $codigos = collect($records)
            ->map(fn ($r) => strtoupper(preg_replace('/\s+/', '', (string) (($r['row']['codigo'] ?? '')))))
            ->filter()
            ->unique()
            ->values();

        if ($codigos->isEmpty()) {
            return [];
        }

        $productos = Producto::query()
            ->select(['codigo', 'nombre'])
            ->whereIn('codigo', $codigos->all())
            ->get()
            ->keyBy(fn ($p) => strtoupper((string) $p->codigo));

        $errores = [];
        foreach ($records as $record) {
            $line = (int) ($record['line'] ?? 0);
            $row = (array) ($record['row'] ?? []);
            $codigo = strtoupper(preg_replace('/\s+/', '', (string) (($row['codigo'] ?? ''))));
            $nombre = $this->normalizarTextoComparacion((string) ($row['nombre'] ?? ''));

            if ($codigo === '') {
                $errores[] = ['line' => $line, 'detalle' => 'Codigo vacio'];
                continue;
            }
            if ($nombre === '') {
                $errores[] = ['line' => $line, 'detalle' => "Codigo {$codigo} sin nombre"];
                continue;
            }

            $producto = $productos->get($codigo);
            if (! $producto) {
                $errores[] = ['line' => $line, 'detalle' => "Codigo {$codigo} no existe"];
                continue;
            }

            $nombreDb = $this->normalizarTextoComparacion((string) $producto->nombre);
            if ($nombre !== $nombreDb) {
                $errores[] = ['line' => $line, 'detalle' => "Codigo {$codigo} no coincide con nombre de productos"];
            }
        }

        return $errores;
    }

    private function normalizarTextoComparacion(string $value): string
    {
        $value = Str::upper(trim($value));
        return preg_replace('/\s+/', ' ', $value) ?? '';
    }

    private function guardarImportPendiente(array $headers, array $records): string
    {
        $token = (string) Str::uuid();
        $payload = [
            'headers' => $headers,
            'records' => $records,
            'created_at' => now()->toDateTimeString(),
        ];
        Storage::disk('local')->put('imports/' . $token . '.json', json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $token;
    }

    private function obtenerImportPendiente(string $token): ?array
    {
        $path = 'imports/' . $token . '.json';
        if (! Storage::disk('local')->exists($path)) {
            return null;
        }
        $content = Storage::disk('local')->get($path);
        $data = json_decode((string) $content, true);
        return is_array($data) ? $data : null;
    }

    private function eliminarImportPendiente(string $token): void
    {
        $path = 'imports/' . $token . '.json';
        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

}








