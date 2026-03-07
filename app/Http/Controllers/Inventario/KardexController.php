<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Models\Compras\DetalleCompra;
use App\Models\Inventario\Almacen;
use App\Models\Inventario\Kardex;
use App\Models\Inventario\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class KardexController extends Controller
{
    private array $columnasExport = [
        'fecha' => 'FECHA',
        'almacen' => 'ALMACEN',
        'sku' => 'SKU',
        'producto' => 'PRODUCTO',
        'tipo' => 'TIPO',
        'documento_tipo' => 'DOCUMENTO_TIPO',
        'documento_id' => 'DOCUMENTO_ID',
        'documento' => 'DOCUMENTO',
        'cantidad' => 'CANTIDAD',
        'costo_unitario' => 'COSTO_UNITARIO',
        'costo_total' => 'COSTO_TOTAL',
        'stock_anterior' => 'STOCK_ANTERIOR',
        'stock_nuevo' => 'STOCK_NUEVO',
        'proveedor' => 'PROVEEDOR',
        'usuario' => 'USUARIO',
        'observacion' => 'OBSERVACION',
    ];

    public function index(Request $request): View
    {
        $sku = trim((string) $request->query('sku', ''));
        $producto = trim((string) $request->query('producto', ''));
        $almacenes = Almacen::query()->orderBy('nombre')->get();
        $almacenId = (int) ($request->query('almacen_id') ?: 0);

        $productos = $this->queryProductosKardex($sku, $producto, $almacenId)
            ->paginate(15, ['*'], 'productos_page')
            ->withQueryString();

        $productoIds = $productos->getCollection()->pluck('id')->map(fn ($v) => (int) $v)->all();
        $ultimasComprasPorProducto = $this->ultimasComprasPorProducto($productoIds, $almacenId);
        $ultimosMovimientosPorProducto = $this->ultimosMovimientosPorProducto($productoIds, $almacenId);

        $movimientos = $this->queryMovimientosKardex($sku, $producto, $almacenId)
            ->paginate(25, ['*'], 'mov_page')
            ->withQueryString();

        return view('inventario.kardex.index', [
            'sku' => $sku,
            'producto' => $producto,
            'almacenes' => $almacenes,
            'almacenId' => $almacenId,
            'productos' => $productos,
            'movimientos' => $movimientos,
            'ultimasComprasPorProducto' => $ultimasComprasPorProducto,
            'ultimosMovimientosPorProducto' => $ultimosMovimientosPorProducto,
        ]);
    }

    public function show(Producto $producto): RedirectResponse
    {
        return redirect()->route('inventario.kardex.index', [
            'sku' => $producto->sku,
            'producto' => $producto->nombre,
        ]);
    }

    public function sugerenciasProductos(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([]);
        }

        $items = Producto::query()
            ->select(['id', 'sku', 'nombre'])
            ->where(function ($query) use ($q) {
                $query->where('sku', 'like', "%{$q}%")
                    ->orWhere('nombre', 'like', "%{$q}%");
            })
            ->orderBy('nombre')
            ->limit(10)
            ->get()
            ->map(fn ($p) => [
                'id' => (int) $p->id,
                'sku' => (string) $p->sku,
                'nombre' => (string) $p->nombre,
                'label' => (string) $p->sku . ' - ' . (string) $p->nombre,
            ])
            ->values();

        return response()->json($items);
    }

    public function exportarPdf(Request $request): Response
    {
        $sku = trim((string) $request->input('sku', ''));
        $producto = trim((string) $request->input('producto', ''));
        $almacenId = (int) $request->input('almacen_id', 0);
        $columns = collect((array) $request->input('columns', []))
            ->filter(fn ($c) => array_key_exists((string) $c, $this->columnasExport))
            ->values()
            ->all();
        if (count($columns) === 0) {
            $columns = ['fecha', 'almacen', 'sku', 'producto', 'tipo', 'documento_tipo', 'documento_id', 'cantidad', 'stock_nuevo'];
        }

        $movimientos = $this->queryMovimientosKardex($sku, $producto, $almacenId)->get();
        $almacen = $almacenId > 0 ? Almacen::find($almacenId) : null;

        return response()->view('inventario.kardex.export_pdf', [
            'movimientos' => $movimientos,
            'columns' => $columns,
            'columnasExport' => $this->columnasExport,
            'sku' => $sku,
            'producto' => $producto,
            'almacen' => $almacen,
        ]);
    }

    public function exportarXlsx(Request $request): Response
    {
        $sku = trim((string) $request->input('sku', ''));
        $producto = trim((string) $request->input('producto', ''));
        $almacenId = (int) $request->input('almacen_id', 0);
        $columns = collect((array) $request->input('columns', []))
            ->filter(fn ($c) => array_key_exists((string) $c, $this->columnasExport))
            ->values()
            ->all();
        if (count($columns) === 0) {
            $columns = ['fecha', 'almacen', 'sku', 'producto', 'tipo', 'documento_tipo', 'documento_id', 'cantidad', 'stock_nuevo'];
        }

        $movimientos = $this->queryMovimientosKardex($sku, $producto, $almacenId)->get();
        $rows = [array_map(fn ($col) => $this->columnasExport[$col], $columns)];

        foreach ($movimientos as $m) {
            $row = [];
            foreach ($columns as $col) {
                $row[] = $this->valorColumnaMovimiento($m, $col);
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
            . '<sheets><sheet name="Kardex" sheetId="1" r:id="rId1"/></sheets>'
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
            'Content-Disposition' => 'attachment; filename="kardex_export.xlsx"',
            'Content-Length' => (string) strlen($xlsx),
        ]);
    }

    private function queryProductosKardex(string $sku, string $producto, int $almacenId)
    {
        return Producto::query()
            ->with(['categoria', 'marca', 'unidadMedida'])
            ->when($sku !== '', fn ($q) => $q->where('productos.sku', 'like', "%{$sku}%"))
            ->when($producto !== '', fn ($q) => $q->where('productos.nombre', 'like', "%{$producto}%"))
            ->when($almacenId > 0, function ($q) use ($almacenId) {
                $q->leftJoin('stock_almacenes as sa', function ($join) use ($almacenId) {
                    $join->on('sa.producto_id', '=', 'productos.id')
                        ->where('sa.almacen_id', '=', $almacenId);
                })
                    ->select('productos.*')
                    ->selectRaw('COALESCE(sa.stock_actual, 0) as stock_actual')
                    ->selectRaw('COALESCE(sa.stock_reservado, 0) as stock_reservado')
                    ->selectRaw('COALESCE(sa.costo_promedio, 0) as costo_promedio');
            }, function ($q) {
                $sub = DB::table('stock_almacenes')
                    ->selectRaw('producto_id, SUM(stock_actual) as stock_actual, SUM(stock_reservado) as stock_reservado')
                    ->groupBy('producto_id');

                $q->leftJoinSub($sub, 'sx', fn ($join) => $join->on('sx.producto_id', '=', 'productos.id'))
                    ->select('productos.*')
                    ->selectRaw('COALESCE(sx.stock_actual, 0) as stock_actual')
                    ->selectRaw('COALESCE(sx.stock_reservado, 0) as stock_reservado')
                    ->selectRaw('0 as costo_promedio');
            })
            ->orderBy('productos.nombre');
    }

    private function queryMovimientosKardex(string $sku, string $producto, int $almacenId)
    {
        return Kardex::query()
            ->with(['producto', 'almacen'])
            ->when($almacenId > 0, fn ($q) => $q->where('kardex.almacen_id', $almacenId))
            ->when($sku !== '' || $producto !== '', function ($q) use ($sku, $producto) {
                $q->whereHas('producto', function ($p) use ($sku, $producto) {
                    $p->when($sku !== '', fn ($x) => $x->where('sku', 'like', "%{$sku}%"))
                        ->when($producto !== '', fn ($x) => $x->where('nombre', 'like', "%{$producto}%"));
                });
            })
            ->leftJoin('compras as c', function ($join) {
                $join->on('c.id', '=', 'kardex.documento_id')
                    ->where('kardex.documento_tipo', '=', 'compra');
            })
            ->leftJoin('proveedores as pr', 'pr.id', '=', 'c.proveedor_id')
            ->leftJoin('users as u', 'u.id', '=', 'kardex.created_by')
            ->select('kardex.*')
            ->selectRaw('c.numero as compra_numero, c.fecha as compra_fecha, pr.nombre as proveedor_nombre, u.name as usuario_nombre')
            ->orderByDesc('kardex.fecha')
            ->orderByDesc('kardex.id');
    }

    private function ultimasComprasPorProducto(array $productoIds, int $almacenId): array
    {
        if (count($productoIds) === 0) {
            return [];
        }

        $detalles = DetalleCompra::query()
            ->join('compras', 'compras.id', '=', 'detalle_compras.compra_id')
            ->leftJoin('proveedores', 'proveedores.id', '=', 'compras.proveedor_id')
            ->whereIn('detalle_compras.producto_id', $productoIds)
            ->where('compras.estado', 'confirmada')
            ->when($almacenId > 0, fn ($q) => $q->where('compras.almacen_id', $almacenId))
            ->orderByDesc('compras.fecha')
            ->orderByDesc('compras.id')
            ->orderByDesc('detalle_compras.id')
            ->get([
                'detalle_compras.producto_id',
                'detalle_compras.costo_unitario',
                'detalle_compras.cantidad',
                'compras.id as compra_id',
                'compras.numero as compra_numero',
                'compras.fecha as compra_fecha',
                'proveedores.nombre as proveedor_nombre',
            ]);

        $map = [];
        foreach ($detalles as $d) {
            $pid = (int) $d->producto_id;
            if (! isset($map[$pid])) {
                $map[$pid] = $d;
            }
        }

        return $map;
    }

    private function ultimosMovimientosPorProducto(array $productoIds, int $almacenId): array
    {
        if (count($productoIds) === 0) {
            return [];
        }

        $rows = Kardex::query()
            ->whereIn('producto_id', $productoIds)
            ->when($almacenId > 0, fn ($q) => $q->where('almacen_id', $almacenId))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get(['id', 'producto_id', 'tipo', 'fecha', 'cantidad', 'stock_nuevo']);

        $map = [];
        foreach ($rows as $r) {
            $pid = (int) $r->producto_id;
            if (! isset($map[$pid])) {
                $map[$pid] = $r;
            }
        }

        return $map;
    }

    private function valorColumnaMovimiento(Kardex $m, string $col): string
    {
        $documento = ($m->documento_tipo ?: '-') . ($m->documento_id ? ' #' . $m->documento_id : '');
        if ($m->documento_tipo === 'compra' && ! empty($m->compra_numero)) {
            $documento = 'Compra #' . $m->compra_numero;
        }

        return match ($col) {
            'fecha' => (string) optional($m->fecha)->format('Y-m-d H:i'),
            'almacen' => (string) ($m->almacen?->nombre ?? '-'),
            'sku' => (string) ($m->producto?->sku ?? '-'),
            'producto' => (string) ($m->producto?->nombre ?? '-'),
            'tipo' => (string) $m->tipo,
            'documento_tipo' => (string) ($m->documento_tipo ?? ''),
            'documento_id' => (string) ($m->documento_id ?? ''),
            'documento' => $documento,
            'cantidad' => number_format((float) $m->cantidad, 4, '.', ''),
            'costo_unitario' => number_format((float) $m->costo_unitario, 4, '.', ''),
            'costo_total' => number_format((float) $m->costo_total, 4, '.', ''),
            'stock_anterior' => number_format((float) $m->stock_anterior, 4, '.', ''),
            'stock_nuevo' => number_format((float) $m->stock_nuevo, 4, '.', ''),
            'proveedor' => (string) ($m->proveedor_nombre ?? '-'),
            'usuario' => (string) ($m->usuario_nombre ?? '-'),
            'observacion' => (string) ($m->observacion ?? ''),
            default => '',
        };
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


