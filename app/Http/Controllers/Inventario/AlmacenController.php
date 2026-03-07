<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventario\StoreAlmacenRequest;
use App\Models\Inventario\Producto;
use App\Models\Inventario\Almacen;
use App\Models\Inventario\Kardex;
use App\Models\Inventario\Lote;
use App\Models\Inventario\StockAlmacen;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AlmacenController extends Controller
{
    public function __construct(
        private readonly StockService $stockService,
    ) {
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $almacenes = Almacen::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nombre', 'like', "%{$q}%")
                        ->orWhere('codigo', 'like', "%{$q}%");
                });
            })
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('inventario.almacenes.index', compact('almacenes', 'q'));
    }

    public function create(): View
    {
        return view('inventario.almacenes.create', ['almacen' => new Almacen()]);
    }

    public function store(StoreAlmacenRequest $request): RedirectResponse
    {
        $almacen = Almacen::create($request->validated());
        return redirect()->route('inventario.almacenes.edit', $almacen)->with('success', 'Almacen creado correctamente.');
    }

    public function show(Almacen $almacene): View
    {
        return view('inventario.almacenes.show', ['almacen' => $almacene]);
    }

    public function edit(Almacen $almacene): View
    {
        return view('inventario.almacenes.edit', ['almacen' => $almacene]);
    }

    public function update(StoreAlmacenRequest $request, Almacen $almacene): RedirectResponse
    {
        $almacene->update($request->validated());
        return redirect()->route('inventario.almacenes.edit', $almacene)->with('success', 'Almacen actualizado correctamente.');
    }

    public function destroy(Almacen $almacene): RedirectResponse
    {
        $almacene->delete();
        return redirect()->route('inventario.almacenes.index')->with('success', 'Almacen eliminado.');
    }

    public function stock(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $almacenes = Almacen::where('activo', true)->orderBy('nombre')->get();
        $almacenId = (int) ($request->query('almacen_id') ?: ($almacenes->first()->id ?? 0));
        $soloConStock = $request->boolean('solo_con_stock', false);

        $productos = Producto::query()
            ->with(['categoria', 'unidadMedida'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nombre', 'like', "%{$q}%")
                        ->orWhere('sku', 'like', "%{$q}%")
                        ->orWhere('codigo_barras', 'like', "%{$q}%");
                });
            })
            ->when($almacenId > 0, function ($query) use ($almacenId) {
                $query->leftJoin('stock_almacenes as sa', function ($join) use ($almacenId) {
                    $join->on('sa.producto_id', '=', 'productos.id')
                        ->where('sa.almacen_id', '=', $almacenId);
                })
                    ->select('productos.*')
                    ->selectRaw('COALESCE(sa.stock_actual, 0) as stock_actual')
                    ->selectRaw('COALESCE(sa.stock_reservado, 0) as stock_reservado')
                    ->selectRaw('COALESCE(sa.costo_promedio, 0) as costo_promedio')
                    ->orderByDesc(DB::raw('COALESCE(sa.stock_actual, 0)'));
            }, function ($query) {
                $query->select('productos.*')
                    ->selectRaw('0 as stock_actual')
                    ->selectRaw('0 as stock_reservado')
                    ->selectRaw('0 as costo_promedio')
                    ->orderBy('productos.nombre');
            })
            ->when($soloConStock, fn ($query) => $query->havingRaw('COALESCE(stock_actual, 0) > 0'))
            ->paginate(20)
            ->withQueryString();

        $ingresosPorStock = collect();
        $vencimientosPorProducto = collect();
        $rows = $productos->getCollection();
        if ($rows->isNotEmpty() && $almacenId > 0) {
            $productoIds = $rows->pluck('id')->map(fn ($id) => (int) $id)->values();

            $ingresos = Kardex::query()
                ->select(['producto_id', 'almacen_id', 'fecha', 'cantidad'])
                ->where('cantidad', '>', 0)
                ->where('almacen_id', $almacenId)
                ->whereIn('producto_id', $productoIds)
                ->orderByDesc('fecha')
                ->get();

            $ingresosPorStock = $ingresos
                ->groupBy(fn ($mov) => $mov->producto_id . '-' . $mov->almacen_id)
                ->map(fn ($grupo) => $grupo->map(fn ($mov) => [
                    'fecha' => optional($mov->fecha)->format('Y-m-d H:i'),
                    'cantidad' => (float) $mov->cantidad,
                ])->values());

            $vencimientosPorProducto = Lote::query()
                ->select(['producto_id', 'fecha_vencimiento', 'numero_lote', 'stock_disponible'])
                ->where('almacen_id', $almacenId)
                ->whereIn('producto_id', $productoIds)
                ->whereNotNull('fecha_vencimiento')
                ->where('stock_disponible', '>', 0)
                ->orderBy('fecha_vencimiento')
                ->get()
                ->groupBy('producto_id')
                ->map(function ($grupo) {
                    $lote = $grupo->first();
                    $fecha = $lote?->fecha_vencimiento;

                    return [
                        'fecha_vencimiento' => $fecha ? date('Y-m-d', strtotime((string) $fecha)) : null,
                        'numero_lote' => (string) ($lote?->numero_lote ?? ''),
                        'stock_disponible' => (float) ($lote?->stock_disponible ?? 0),
                    ];
                });
        }

        $almacenSeleccionado = $almacenes->firstWhere('id', $almacenId);
        $diasAlertaVencimiento = 30;

        return view('inventario.almacenes.stock', compact(
            'productos',
            'almacenes',
            'almacenSeleccionado',
            'q',
            'almacenId',
            'soloConStock',
            'ingresosPorStock',
            'vencimientosPorProducto',
            'diasAlertaVencimiento'
        ));
    }

    public function actualizarStock(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'almacen_id' => ['required', 'integer', 'exists:almacenes,id'],
            'stock_actual' => ['required', 'numeric', 'min:0'],
            'q' => ['nullable', 'string'],
            'solo_con_stock' => ['nullable', 'in:0,1'],
        ]);

        $stockNuevo = round((float) $data['stock_actual'], 4);

        DB::transaction(function () use ($data, $stockNuevo) {
            $stock = StockAlmacen::firstOrCreate(
                ['producto_id' => (int) $data['producto_id'], 'almacen_id' => (int) $data['almacen_id']],
                ['stock_actual' => 0, 'stock_reservado' => 0, 'costo_promedio' => 0]
            );

            $stockAnterior = (float) $stock->stock_actual;
            $cantidad = $stockNuevo - $stockAnterior;

            $stock->update(['stock_actual' => $stockNuevo]);

            if (abs($cantidad) > 0.00001) {
                $costoUnitario = $this->stockService->costoUnitarioSalida((int) $data['producto_id'], (int) $data['almacen_id']);

                Kardex::create([
                    'producto_id' => (int) $data['producto_id'],
                    'almacen_id' => (int) $data['almacen_id'],
                    'lote_id' => null,
                    'tipo' => 'AJUSTE',
                    'documento_tipo' => 'ajuste_manual',
                    'documento_id' => null,
                    'cantidad' => $cantidad,
                    'costo_unitario' => $costoUnitario,
                    'costo_total' => $cantidad * $costoUnitario,
                    'stock_anterior' => $stockAnterior,
                    'stock_nuevo' => $stockNuevo,
                    'observacion' => 'Ajuste manual desde pantalla de inventario',
                    'created_by' => $this->actorId(),
                    'fecha' => now(),
                ]);
            }
        });

        return redirect()
            ->route('inventario.stock.index', [
                'q' => $data['q'] ?? '',
                'almacen_id' => (int) $data['almacen_id'],
                'solo_con_stock' => $data['solo_con_stock'] ?? '0',
            ])
            ->with('success', 'Stock actualizado correctamente.');
    }

    public function plantillaImportacionStock(): Response
    {
        $filename = 'plantilla_inventario_importacion.xlsx';
        $columns = ['almacen_codigo', 'sku', 'nombre', 'stock_actual'];
        $sample = ['ALM-001', 'GOL-1001', 'CARAMELO MENTA', '125.0000'];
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
            . '<sheets><sheet name="Inventario" sheetId="1" r:id="rId1"/></sheets>'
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

    public function importarStock(Request $request): RedirectResponse
    {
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
        } else {
            $lines = @file($path, FILE_IGNORE_NEW_LINES);
            if (! is_array($lines) || count($lines) === 0) {
                return back()->withErrors(['archivo_importacion' => 'El archivo esta vacio.']);
            }

            $sep = $this->detectarSeparadorCsv((string) $lines[0]);
            $headers = $this->normalizarHeadersCsv(str_getcsv((string) $lines[0], $sep));
            $records = [];
            for ($i = 1; $i < count($lines); $i++) {
                $rawLine = trim((string) $lines[$i]);
                if ($rawLine === '') {
                    continue;
                }
                $values = str_getcsv((string) $lines[$i], $sep);
                $row = array_combine($headers, array_pad($values, count($headers), null));
                if (is_array($row)) {
                    $records[] = ['line' => $i + 1, 'row' => $row];
                }
            }
        }

        $headers = $headers ?? [];
        $headerAlmacen = in_array('almacen_codigo', $headers, true)
            || in_array('almacen', $headers, true)
            || in_array('almacen_nombre', $headers, true);
        if (! $headerAlmacen) {
            return back()->withErrors([
                'archivo_importacion' => 'Falta la columna obligatoria de almacen (almacen_codigo o almacen). Descarga y usa la plantilla.',
            ]);
        }
        foreach (['sku', 'nombre', 'stock_actual'] as $required) {
            if (! in_array($required, $headers, true)) {
                return back()->withErrors([
                    'archivo_importacion' => "Falta la columna obligatoria: {$required}. Descarga y usa la plantilla.",
                ]);
            }
        }

        $productosNoEncontrados = $this->detectarProductosNoExistentesEnCatalogo($records);
        if (count($productosNoEncontrados) > 0) {
            $ejemplos = array_slice($productosNoEncontrados, 0, 5);
            $detalle = implode(' | ', array_map(
                fn ($e) => "L{$e['line']}: SKU {$e['sku']} ({$e['nombre']})",
                $ejemplos
            ));

            return back()->with('warning_modal',
                'Advertencia: hay productos del Excel que no existen en la pestana Productos. '
                . 'Debes modificar o revisar el documento importado y volver a intentarlo. '
                . $detalle
                . (count($productosNoEncontrados) > 5 ? ' | ...' : '')
            );
        }

        $actualizados = 0;
        $errores = [];
        $almacenesActivos = Almacen::query()
            ->where('activo', true)
            ->get(['id', 'codigo', 'nombre']);
        $mapAlmacenes = [];
        foreach ($almacenesActivos as $a) {
            $kCodigo = $this->normalizarClave((string) $a->codigo);
            $kNombre = $this->normalizarClave((string) $a->nombre);
            if ($kCodigo !== '' && ! isset($mapAlmacenes[$kCodigo])) {
                $mapAlmacenes[$kCodigo] = $a;
            }
            if ($kNombre !== '' && ! isset($mapAlmacenes[$kNombre])) {
                $mapAlmacenes[$kNombre] = $a;
            }
        }

        DB::beginTransaction();
        try {
            foreach ($records as $record) {
                $line = (int) ($record['line'] ?? 0);
                $row = (array) ($record['row'] ?? []);

                $almacenRef = (string) ($row['almacen_codigo'] ?? ($row['almacen'] ?? ($row['almacen_nombre'] ?? '')));
                $almacenRef = Str::upper(trim($almacenRef));
                $sku = Str::upper(preg_replace('/\s+/', '', (string) ($row['sku'] ?? '')));
                $nombre = $this->normalizarTextoComparacion((string) ($row['nombre'] ?? ''));
                $stockRaw = (string) ($row['stock_actual'] ?? '');
                $stockNuevo = $this->toDecimal($stockRaw);

                if ($almacenRef === '' || $sku === '' || $nombre === '') {
                    $errores[] = "Linea {$line}: almacen, sku y nombre son obligatorios.";
                    continue;
                }
                if ($stockNuevo === null || $stockNuevo < 0) {
                    $errores[] = "Linea {$line}: stock_actual debe ser numerico y >= 0.";
                    continue;
                }

                $almacenKey = $this->normalizarClave($almacenRef);
                $almacen = $mapAlmacenes[$almacenKey] ?? null;
                if (! $almacen && in_array($almacenKey, ['PRINCIPAL', 'CENTRAL', 'GENERAL'], true) && $almacenesActivos->count() === 1) {
                    $almacen = $almacenesActivos->first();
                }
                // Si solo existe un almacen activo, usarlo como fallback aunque el texto venga con typo.
                if (! $almacen && $almacenesActivos->count() === 1) {
                    $almacen = $almacenesActivos->first();
                }
                if (! $almacen) {
                    $errores[] = "Linea {$line}: almacen {$almacenRef} no existe.";
                    continue;
                }

                $producto = Producto::query()->where('sku', $sku)->first();
                if (! $producto) {
                    $errores[] = "Linea {$line}: SKU {$sku} no existe en productos.";
                    continue;
                }

                $nombreDb = $this->normalizarTextoComparacion((string) $producto->nombre);
                if ($nombre !== $nombreDb) {
                    $errores[] = "Linea {$line}: SKU {$sku} no coincide con nombre de productos.";
                    continue;
                }

                $stock = StockAlmacen::firstOrCreate(
                    ['producto_id' => (int) $producto->id, 'almacen_id' => (int) $almacen->id],
                    ['stock_actual' => 0, 'stock_reservado' => 0, 'costo_promedio' => 0]
                );

                $stockAnterior = (float) $stock->stock_actual;
                $stockNuevo = round($stockNuevo, 4);
                $cantidad = $stockNuevo - $stockAnterior;
                $stock->update(['stock_actual' => $stockNuevo]);

                if (abs($cantidad) > 0.00001) {
                    $costoUnitario = $this->stockService->costoUnitarioSalida((int) $producto->id, (int) $almacen->id);

                    Kardex::create([
                        'producto_id' => (int) $producto->id,
                        'almacen_id' => (int) $almacen->id,
                        'lote_id' => null,
                        'tipo' => 'AJUSTE',
                        'documento_tipo' => 'importacion_inventario',
                        'documento_id' => null,
                        'cantidad' => $cantidad,
                        'costo_unitario' => $costoUnitario,
                        'costo_total' => $cantidad * $costoUnitario,
                        'stock_anterior' => $stockAnterior,
                        'stock_nuevo' => $stockNuevo,
                        'observacion' => 'Ajuste por importacion de inventario',
                        'created_by' => $this->actorId(),
                        'fecha' => now(),
                    ]);
                }

                $actualizados++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error importando inventario', ['error' => $e->getMessage()]);
            return back()->withErrors(['archivo_importacion' => 'Error al importar inventario. Revisa el formato e intenta de nuevo.']);
        }

        $msg = "Importacion de inventario completada. Filas procesadas: {$actualizados}.";
        if (count($errores) > 0) {
            $msg .= ' Observaciones: ' . implode(' | ', array_slice($errores, 0, 5));
            if (count($errores) > 5) {
                $msg .= ' | ...';
            }
            return back()->with('import_warning', $msg);
        }

        return back()->with('import_success', $msg);
    }

    public function exportarPdfStock(Request $request): Response
    {
        $q = trim((string) $request->input('q', ''));
        $almacenId = (int) $request->input('almacen_id', 0);
        $soloConStock = in_array((string) $request->input('solo_con_stock', '0'), ['1', 'true'], true);
        $allowed = ['almacen', 'sku', 'nombre', 'categoria', 'unidad', 'stock_actual', 'stock_reservado', 'disponible'];
        $columns = collect((array) $request->input('columns', []))
            ->map(fn ($c) => (string) $c)
            ->filter(fn ($c) => in_array($c, $allowed, true))
            ->values()
            ->all();
        if (count($columns) === 0) {
            $columns = ['almacen', 'sku', 'nombre', 'categoria', 'unidad', 'stock_actual'];
        }

        $productos = $this->queryStock($q, $almacenId, $soloConStock)->get();
        $almacenSeleccionado = $almacenId > 0 ? Almacen::find($almacenId) : null;

        return response()->view('inventario.almacenes.export_pdf', [
            'productos' => $productos,
            'almacenSeleccionado' => $almacenSeleccionado,
            'q' => $q,
            'soloConStock' => $soloConStock,
            'columns' => $columns,
        ]);
    }

    public function exportarXlsxStock(Request $request): Response
    {
        $q = trim((string) $request->input('q', ''));
        $almacenId = (int) $request->input('almacen_id', 0);
        $soloConStock = in_array((string) $request->input('solo_con_stock', '0'), ['1', 'true'], true);
        $allowed = ['almacen', 'sku', 'nombre', 'categoria', 'unidad', 'stock_actual', 'stock_reservado', 'disponible'];
        $columns = collect((array) $request->input('columns', []))
            ->map(fn ($c) => (string) $c)
            ->filter(fn ($c) => in_array($c, $allowed, true))
            ->values()
            ->all();
        if (count($columns) === 0) {
            $columns = ['almacen', 'sku', 'nombre', 'categoria', 'unidad', 'stock_actual'];
        }

        $productos = $this->queryStock($q, $almacenId, $soloConStock)->get();
        $almacenSeleccionado = $almacenId > 0 ? Almacen::find($almacenId) : null;

        $headersMap = [
            'almacen' => 'ALMACEN',
            'sku' => 'SKU',
            'nombre' => 'PRODUCTO',
            'categoria' => 'CATEGORIA',
            'unidad' => 'UNIDAD',
            'stock_actual' => 'STOCK_ACTUAL',
            'stock_reservado' => 'STOCK_RESERVADO',
            'disponible' => 'DISPONIBLE',
        ];

        $rows = [array_map(fn ($c) => $headersMap[$c], $columns)];
        foreach ($productos as $row) {
            $disp = (float) $row->stock_actual - (float) $row->stock_reservado;
            $data = [
                'almacen' => (string) ($almacenSeleccionado?->nombre ?? '-'),
                'sku' => (string) ($row->sku ?? ''),
                'nombre' => (string) ($row->nombre ?? ''),
                'categoria' => (string) ($row->categoria?->nombre ?? '-'),
                'unidad' => (string) ($row->unidadMedida?->abreviatura ?? '-'),
                'stock_actual' => number_format((float) $row->stock_actual, 4, '.', ''),
                'stock_reservado' => number_format((float) $row->stock_reservado, 4, '.', ''),
                'disponible' => number_format($disp, 4, '.', ''),
            ];
            $rows[] = array_map(fn ($c) => $data[$c] ?? '', $columns);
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
            . '<sheets><sheet name="Inventario" sheetId="1" r:id="rId1"/></sheets>'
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
            'Content-Disposition' => 'attachment; filename="inventario_export.xlsx"',
            'Content-Length' => (string) strlen($xlsx),
        ]);
    }

    private function queryStock(string $q, int $almacenId, bool $soloConStock)
    {
        return Producto::query()
            ->with(['categoria', 'unidadMedida'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nombre', 'like', "%{$q}%")
                        ->orWhere('sku', 'like', "%{$q}%")
                        ->orWhere('codigo_barras', 'like', "%{$q}%");
                });
            })
            ->when($almacenId > 0, function ($query) use ($almacenId) {
                $query->leftJoin('stock_almacenes as sa', function ($join) use ($almacenId) {
                    $join->on('sa.producto_id', '=', 'productos.id')
                        ->where('sa.almacen_id', '=', $almacenId);
                })
                    ->select('productos.*')
                    ->selectRaw('COALESCE(sa.stock_actual, 0) as stock_actual')
                    ->selectRaw('COALESCE(sa.stock_reservado, 0) as stock_reservado')
                    ->orderByDesc(DB::raw('COALESCE(sa.stock_actual, 0)'));
            }, function ($query) {
                $query->select('productos.*')
                    ->selectRaw('0 as stock_actual')
                    ->selectRaw('0 as stock_reservado')
                    ->orderBy('productos.nombre');
            })
            ->when($soloConStock, fn ($query) => $query->havingRaw('COALESCE(stock_actual, 0) > 0'));
    }

    private function normalizarTextoComparacion(string $value): string
    {
        $value = Str::upper(trim($value));
        return preg_replace('/\s+/', ' ', $value) ?? '';
    }

    private function normalizarClave(string $value): string
    {
        $value = Str::of($value)->ascii()->upper()->trim()->value();
        return preg_replace('/\s+/', '', $value) ?? '';
    }

    private function toDecimal(string $value): ?float
    {
        $v = trim($value);
        if ($v === '') {
            return null;
        }
        $v = str_replace(' ', '', $v);
        if (str_contains($v, ',') && str_contains($v, '.')) {
            $v = str_replace('.', '', $v);
            $v = str_replace(',', '.', $v);
        } elseif (str_contains($v, ',')) {
            $v = str_replace(',', '.', $v);
        }
        if (! is_numeric($v)) {
            return null;
        }

        return (float) $v;
    }

    private function detectarProductosNoExistentesEnCatalogo(array $records): array
    {
        $skus = collect($records)
            ->map(fn ($r) => Str::upper(preg_replace('/\s+/', '', (string) (($r['row']['sku'] ?? '')))))
            ->filter()
            ->unique()
            ->values();

        if ($skus->isEmpty()) {
            return [];
        }

        $existentes = Producto::query()
            ->whereIn('sku', $skus->all())
            ->pluck('sku')
            ->map(fn ($sku) => Str::upper((string) $sku))
            ->all();
        $map = array_fill_keys($existentes, true);

        $faltantes = [];
        foreach ($records as $record) {
            $line = (int) ($record['line'] ?? 0);
            $row = (array) ($record['row'] ?? []);
            $sku = Str::upper(preg_replace('/\s+/', '', (string) ($row['sku'] ?? '')));
            $nombre = $this->normalizarTextoComparacion((string) ($row['nombre'] ?? ''));
            if ($sku === '') {
                continue;
            }
            if (! isset($map[$sku])) {
                $faltantes[] = [
                    'line' => $line,
                    'sku' => $sku,
                    'nombre' => $nombre !== '' ? $nombre : '-',
                ];
            }
        }

        return $faltantes;
    }

    private function detectarSeparadorCsv(string $headerLine): string
    {
        return substr_count($headerLine, ';') > substr_count($headerLine, ',') ? ';' : ',';
    }

    private function normalizarHeadersCsv(array $headers): array
    {
        return array_map(function ($h) {
            $h = trim((string) $h);
            $h = strtolower($h);
            return str_replace([' ', '-'], '_', $h);
        }, $headers);
    }

    private function leerRegistrosDesdeXlsx(string $path): array
    {
        $entries = $this->leerEntradasZip($path);
        if (! isset($entries['xl/worksheets/sheet1.xml'])) {
            return [[], []];
        }

        $sharedStrings = [];
        if (isset($entries['xl/sharedStrings.xml'])) {
            $sx = @simplexml_load_string($entries['xl/sharedStrings.xml']);
            if ($sx !== false) {
                $nodes = $sx->xpath("//*[local-name()='si']");
                if (is_array($nodes)) {
                    foreach ($nodes as $si) {
                        $t = $si->xpath(".//*[local-name()='t']");
                        $sharedStrings[] = is_array($t) && isset($t[0]) ? (string) $t[0] : '';
                    }
                }
            }
        }

        $sheet = @simplexml_load_string($entries['xl/worksheets/sheet1.xml']);
        if ($sheet === false) {
            return [[], []];
        }

        $rowNodes = $sheet->xpath("//*[local-name()='sheetData']/*[local-name()='row']");
        if (! is_array($rowNodes) || count($rowNodes) === 0) {
            return [[], []];
        }

        $rows = [];
        foreach ($rowNodes as $rowNode) {
            $cells = [];
            $cellNodes = $rowNode->xpath("./*[local-name()='c']");
            if (! is_array($cellNodes)) {
                continue;
            }
            foreach ($cellNodes as $cell) {
                $ref = (string) $cell['r'];
                $col = preg_replace('/\d+/', '', $ref);
                $colIndex = $this->columnIndexFromLetter((string) $col);
                $type = (string) $cell['t'];
                $value = '';
                if ($type === 'inlineStr') {
                    $inline = $cell->xpath("./*[local-name()='is']/*[local-name()='t']");
                    $value = is_array($inline) && isset($inline[0]) ? (string) $inline[0] : '';
                } else {
                    $vNode = $cell->xpath("./*[local-name()='v']");
                    $raw = is_array($vNode) && isset($vNode[0]) ? (string) $vNode[0] : '';
                    if ($type === 's') {
                        $idx = (int) $raw;
                        $value = $sharedStrings[$idx] ?? '';
                    } else {
                        $value = $raw;
                    }
                }
                $cells[$colIndex] = $value;
            }
            if (! empty($cells)) {
                ksort($cells);
                $rows[] = $cells;
            }
        }

        if (count($rows) === 0) {
            return [[], []];
        }

        $headerCells = array_shift($rows);
        $maxIndex = max(array_keys($headerCells));
        $headerList = [];
        for ($i = 1; $i <= $maxIndex; $i++) {
            $headerList[] = $headerCells[$i] ?? '';
        }
        $headers = $this->normalizarHeadersCsv($headerList);

        $records = [];
        $line = 2;
        foreach ($rows as $cells) {
            $values = [];
            for ($i = 1; $i <= count($headers); $i++) {
                $values[] = $cells[$i] ?? null;
            }
            $row = array_combine($headers, $values);
            if (is_array($row)) {
                $records[] = ['line' => $line, 'row' => $row];
            }
            $line++;
        }

        return [$headers, $records];
    }

    private function leerEntradasZip(string $path): array
    {
        $bin = @file_get_contents($path);
        if ($bin === false) {
            return [];
        }

        $entries = [];
        $offset = 0;
        $length = strlen($bin);
        while ($offset + 30 <= $length) {
            $signature = unpack('V', substr($bin, $offset, 4))[1] ?? 0;
            if ($signature !== 0x04034b50) {
                break;
            }

            $header = unpack(
                'vversion/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnlen/veflen',
                substr($bin, $offset + 4, 26)
            );
            if (! is_array($header)) {
                break;
            }

            $nameStart = $offset + 30;
            $name = substr($bin, $nameStart, (int) $header['nlen']);
            $dataStart = $nameStart + (int) $header['nlen'] + (int) $header['eflen'];
            $csize = (int) $header['csize'];
            $method = (int) $header['method'];
            if ($dataStart + $csize > $length) {
                break;
            }

            $data = substr($bin, $dataStart, $csize);
            if ($method === 0) {
                $content = $data;
            } elseif ($method === 8) {
                $content = @gzinflate($data);
                if ($content === false) {
                    $content = '';
                }
            } else {
                $content = '';
            }

            $entries[$name] = $content;
            $offset = $dataStart + $csize;
        }

        return $entries;
    }

    private function columnIndexFromLetter(string $letters): int
    {
        $letters = strtoupper(trim($letters));
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - 64);
        }
        return max(1, $index);
    }

    private function buildXlsxSheetXml(array $rows): string
    {
        $rowCount = count($rows);
        $colCount = 0;
        foreach ($rows as $row) {
            $colCount = max($colCount, count($row));
        }
        $lastCell = $this->columnLetter(max(1, $colCount)) . max(1, $rowCount);

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="A1:' . $lastCell . '"/>'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<sheetData>';

        foreach ($rows as $rIndex => $row) {
            $r = $rIndex + 1;
            $xml .= '<row r="' . $r . '">';
            foreach ($row as $cIndex => $value) {
                $c = $cIndex + 1;
                $cellRef = $this->columnLetter($c) . $r;
                $safe = htmlspecialchars((string) $value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
                $xml .= '<c r="' . $cellRef . '" t="inlineStr"><is><t>' . $safe . '</t></is></c>';
            }
            $xml .= '</row>';
        }

        $xml .= '</sheetData></worksheet>';
        return $xml;
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = intdiv($index - 1, 26);
        }
        return $letter;
    }

    private function buildZipWithoutExtension(array $files): string
    {
        $offset = 0;
        $localParts = '';
        $centralParts = '';

        [$dosTime, $dosDate] = $this->dosDateTime();

        foreach ($files as $name => $content) {
            $name = str_replace('\\', '/', (string) $name);
            $content = (string) $content;
            $crc = crc32($content);
            $size = strlen($content);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20,
                0,
                0,
                $dosTime,
                $dosDate,
                $crc,
                $size,
                $size,
                strlen($name),
                0
            );

            $localParts .= $localHeader . $name . $content;

            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                0,
                0,
                $dosTime,
                $dosDate,
                $crc,
                $size,
                $size,
                strlen($name),
                0,
                0,
                0,
                0,
                0,
                $offset
            );
            $centralParts .= $centralHeader . $name;

            $offset += strlen($localHeader) + strlen($name) + $size;
        }

        $centralSize = strlen($centralParts);
        $end = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            count($files),
            count($files),
            $centralSize,
            $offset,
            0
        );

        return $localParts . $centralParts . $end;
    }

    private function dosDateTime(): array
    {
        $dt = now();
        $year = max(1980, (int) $dt->format('Y'));
        $month = (int) $dt->format('n');
        $day = (int) $dt->format('j');
        $hour = (int) $dt->format('G');
        $minute = (int) $dt->format('i');
        $second = (int) $dt->format('s');

        $dosTime = ($hour << 11) | ($minute << 5) | intdiv($second, 2);
        $dosDate = (($year - 1980) << 9) | ($month << 5) | $day;

        return [$dosTime, $dosDate];
    }
}
