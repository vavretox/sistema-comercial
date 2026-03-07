<?php

namespace App\Http\Controllers\Comercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ventas\StoreClienteRequest;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\RutaVenta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ClienteController extends Controller
{
    private array $columnasExport = [
        'id' => 'ID',
        'nombre' => 'NOMBRE',
        'first_name' => 'NOMBRES',
        'last_name' => 'APELLIDOS',
        'tipo_cliente' => 'TIPO_CLIENTE',
        'ruta_venta_id' => 'RUTA_VENTA_ID',
        'ci' => 'CI',
        'nit' => 'NIT',
        'nit_ci' => 'NIT_CI',
        'company_name' => 'EMPRESA',
        'ruta_codigo' => 'RUTA_CODIGO',
        'telefono' => 'TELEFONO',
        'email' => 'EMAIL',
        'direccion' => 'DIRECCION',
        'gps_lat' => 'GPS_LAT',
        'gps_lng' => 'GPS_LNG',
        'gps_referencia' => 'GPS_REFERENCIA',
        'limite_credito' => 'LIMITE_CREDITO',
        'deuda_manual' => 'DEUDA_MANUAL',
        'deuda_total' => 'DEUDA_TOTAL',
        'dias_mora' => 'DIAS_MORA',
        'riesgo_cobranza' => 'RIESGO_COBRANZA',
        'estado' => 'ESTADO',
    ];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $tipo = trim((string) $request->query('tipo_cliente', ''));
        $estado = trim((string) $request->query('estado', ''));

        $clientes = $this->queryClientesFiltrados($request)
            ->with('rutaVenta:id,codigo,nombre')
            ->paginate(15)
            ->withQueryString();
        $this->enriquecerIndicadores($clientes->getCollection());

        return view('comercial.clientes.index', compact('clientes', 'q', 'tipo', 'estado'));
    }

    public function mapa(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $tipo = trim((string) $request->query('tipo_cliente', ''));
        $estado = trim((string) $request->query('estado', ''));

        $clientes = $this->queryClientesFiltrados($request)
            ->whereNotNull('gps_lat')
            ->whereNotNull('gps_lng')
            ->limit(500)
            ->get();
        $this->enriquecerIndicadores($clientes);

        return view('comercial.clientes.mapa', compact('clientes', 'q', 'tipo', 'estado'));
    }

    public function create(): View
    {
        return view('comercial.clientes.create', [
            'cliente' => new Cliente(),
            'rutasVenta' => RutaVenta::query()->where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    public function store(StoreClienteRequest $request): RedirectResponse
    {
        $data = $this->resolverRutaDesdeCodigo($request->validated());
        $cliente = Cliente::create($data);

        return redirect()
            ->route('comercial.clientes.show', $cliente)
            ->with('success', 'Cliente creado correctamente.');
    }

    public function show(Cliente $cliente): View
    {
        $cliente->loadSum(['ventas as deuda_total' => function ($query) {
            $query->where('estado', 'confirmada')->where('saldo', '>', 0);
        }], 'saldo');
        $this->enriquecerIndicadores(collect([$cliente]));

        return view('comercial.clientes.show', compact('cliente'));
    }

    public function edit(Cliente $cliente): View
    {
        $cliente->loadSum(['ventas as deuda_total' => function ($query) {
            $query->where('estado', 'confirmada')->where('saldo', '>', 0);
        }], 'saldo');
        $this->enriquecerIndicadores(collect([$cliente]));

        return view('comercial.clientes.edit', [
            'cliente' => $cliente,
            'rutasVenta' => RutaVenta::query()->where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    public function update(StoreClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $data = $this->resolverRutaDesdeCodigo($request->validated());
        $cliente->update($data);

        return redirect()
            ->route('comercial.clientes.show', $cliente)
            ->with('success', 'Cliente actualizado correctamente.');
    }

    public function actualizarDeuda(Request $request, Cliente $cliente): RedirectResponse
    {
        $data = $request->validate([
            'deuda_manual' => ['required', 'numeric', 'min:0'],
        ], [
            'deuda_manual.required' => 'La deuda es obligatoria.',
            'deuda_manual.numeric' => 'La deuda debe ser numerica.',
            'deuda_manual.min' => 'La deuda no puede ser negativa.',
        ]);

        $cliente->update([
            'deuda_manual' => (float) $data['deuda_manual'],
        ]);

        return back()->with('success', 'Deuda del cliente actualizada correctamente.');
    }

    public function destroy(Cliente $cliente): RedirectResponse
    {
        $tieneVentas = $cliente->ventas()->exists();
        if ($tieneVentas) {
            return back()->with('warning', 'No se puede eliminar el cliente porque tiene ventas asociadas.');
        }

        $cliente->delete();

        return redirect()
            ->route('comercial.clientes.index')
            ->with('success', 'Cliente eliminado correctamente.');
    }

    public function plantillaImportacion(): Response
    {
        $filename = 'plantilla_clientes_importacion.xlsx';
        $columns = [
            'nombre', 'first_name', 'last_name', 'tipo_cliente',
            'ruta_venta_id', 'ruta_codigo',
            'ci', 'nit', 'nit_ci', 'company_name',
            'telefono', 'email', 'direccion',
            'gps_lat', 'gps_lng', 'gps_referencia',
            'limite_credito', 'deuda_manual', 'estado',
        ];
        $sample = [
            'JUAN PEREZ',
            'Juan',
            'Perez',
            'MINORISTA',
            '',
            'RUTA1',
            '1234567',
            '1234567011',
            '1234567011',
            'Tienda Perez',
            '70000001',
            'cliente@correo.com',
            'Av. Central 123',
            '-16.5000000',
            '-68.1500000',
            'Frente a plaza',
            '0',
            '0',
            'activo',
        ];

        $sheetXml = $this->buildXlsxSheetXml([$columns, $sample]);
        $files = $this->xlsxFiles($sheetXml, 'Clientes');
        $xlsx = $this->buildZipWithoutExtension($files);

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($xlsx),
        ]);
    }

    public function importar(Request $request): RedirectResponse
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
            $records = [];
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
                if (is_array($row)) {
                    $records[] = ['line' => $i + 1, 'row' => $row];
                }
            }
        }

        if (! in_array('first_name', $headers, true) || ! in_array('last_name', $headers, true)) {
            return back()->withErrors(['archivo_importacion' => 'Faltan columnas obligatorias: first_name y last_name.']);
        }

        $errors = [];
        $rowsToInsert = [];
        $seenCi = [];
        $seenNit = [];
        $seenEmail = [];

        foreach ($records as $record) {
            $line = (int) ($record['line'] ?? 0);
            $row = (array) ($record['row'] ?? []);

            $firstName = $this->nullOrUpper($row['first_name'] ?? null);
            $lastName = $this->nullOrUpper($row['last_name'] ?? null);
            $nombre = $this->nullOrUpper($row['nombre'] ?? null);

            if (! $firstName && $nombre) {
                $parts = preg_split('/\s+/', $nombre) ?: [];
                $firstName = $this->nullOrUpper((string) array_shift($parts));
                $lastName = $this->nullOrUpper(trim(implode(' ', $parts)));
            }

            if (! $firstName || ! $lastName) {
                $errors[] = "Linea {$line}: first_name y last_name son obligatorios.";
                continue;
            }

            $tipoCliente = strtoupper(trim((string) ($row['tipo_cliente'] ?? 'MINORISTA')));
            if (! in_array($tipoCliente, ['MINORISTA', 'MAYORISTA'], true)) {
                $tipoCliente = 'MINORISTA';
            }

            $estado = in_array((string) ($row['estado'] ?? ''), ['activo', 'inactivo'], true)
                ? (string) $row['estado']
                : 'activo';

            $nit = $this->nullOrUpper($row['nit'] ?? null);
            $ci = $this->nullOrUpper($row['ci'] ?? null);
            $nitCi = $nit ?: $ci;

            $data = [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'nombre' => $this->nullOrUpper($row['nombre'] ?? null) ?: trim($firstName . ' ' . $lastName),
                'tipo_cliente' => $tipoCliente,
                'ci' => $ci,
                'nit' => $nit,
                'nit_ci' => $this->nullOrUpper($row['nit_ci'] ?? null) ?: $nitCi,
                'company_name' => $this->nullOrUpper($row['company_name'] ?? null),
                'telefono' => $this->nullOrUpper($row['telefono'] ?? null),
                'email' => $this->nullOrLower($row['email'] ?? null),
                'direccion' => $this->nullOrUpper($row['direccion'] ?? null),
                'gps_lat' => $this->toDecimal($row['gps_lat'] ?? null),
                'gps_lng' => $this->toDecimal($row['gps_lng'] ?? null),
                'gps_referencia' => $this->nullOrUpper($row['gps_referencia'] ?? null),
                'limite_credito' => max(0, (float) ($this->toDecimal($row['limite_credito'] ?? null) ?? 0)),
                'deuda_manual' => max(0, (float) ($this->toDecimal($row['deuda_manual'] ?? null) ?? 0)),
                'estado' => $estado,
            ];

            if (! empty($data['ci'])) {
                $key = (string) $data['ci'];
                if (isset($seenCi[$key])) {
                    $errors[] = "Linea {$line}: CI repetido en el archivo ({$key}).";
                    continue;
                }
                $seenCi[$key] = $line;
            }

            if (! empty($data['nit'])) {
                $key = (string) $data['nit'];
                if (isset($seenNit[$key])) {
                    $errors[] = "Linea {$line}: NIT repetido en el archivo ({$key}).";
                    continue;
                }
                $seenNit[$key] = $line;
            }

            if (! empty($data['email'])) {
                $key = (string) $data['email'];
                if (isset($seenEmail[$key])) {
                    $errors[] = "Linea {$line}: email repetido en el archivo ({$key}).";
                    continue;
                }
                $seenEmail[$key] = $line;
            }

            $rutaCodigo = $this->nullOrUpper($row['ruta_codigo'] ?? null);
            if ($rutaCodigo) {
                $ruta = RutaVenta::query()->where('codigo', $rutaCodigo)->first();
                if (! $ruta) {
                    $errors[] = "Linea {$line}: ruta_codigo {$rutaCodigo} no existe.";
                    continue;
                }
                $data['ruta_venta_id'] = (int) $ruta->id;
                $data['ruta_codigo'] = (string) $ruta->codigo;
            } elseif (! empty($row['ruta_venta_id'])) {
                $ruta = RutaVenta::query()->find((int) $row['ruta_venta_id']);
                if (! $ruta) {
                    $errors[] = "Linea {$line}: ruta_venta_id {$row['ruta_venta_id']} no existe.";
                    continue;
                }
                $data['ruta_venta_id'] = (int) $ruta->id;
                $data['ruta_codigo'] = (string) $ruta->codigo;
            } else {
                $data['ruta_venta_id'] = null;
                $data['ruta_codigo'] = null;
            }

            if (! is_null($data['gps_lat']) && ($data['gps_lat'] < -90 || $data['gps_lat'] > 90)) {
                $errors[] = "Linea {$line}: gps_lat fuera de rango.";
                continue;
            }
            if (! is_null($data['gps_lng']) && ($data['gps_lng'] < -180 || $data['gps_lng'] > 180)) {
                $errors[] = "Linea {$line}: gps_lng fuera de rango.";
                continue;
            }

            if (! empty($data['ci']) && Cliente::query()->where('ci', $data['ci'])->exists()) {
                $errors[] = "Linea {$line}: ya existe un cliente con CI {$data['ci']}.";
                continue;
            }

            if (! empty($data['nit']) && Cliente::query()->where('nit', $data['nit'])->exists()) {
                $errors[] = "Linea {$line}: ya existe un cliente con NIT {$data['nit']}.";
                continue;
            }

            if (! empty($data['email']) && Cliente::query()->where('email', $data['email'])->exists()) {
                $errors[] = "Linea {$line}: ya existe un cliente con email {$data['email']}.";
                continue;
            }

            $rowsToInsert[] = $data;
        }

        if (count($errors) > 0) {
            return back()->with('import_warning', $this->buildImportMessage(
                'No se importo ningun cliente porque el archivo contiene errores.',
                $errors
            ));
        }

        DB::transaction(function () use ($rowsToInsert) {
            foreach ($rowsToInsert as $data) {
                Cliente::create($data);
            }
        });

        if (count($rowsToInsert) === 0) {
            return back()->with('import_warning', 'No se encontraron filas validas para importar.');
        }

        return back()->with('import_success', 'Importacion completada correctamente. Clientes nuevos: ' . count($rowsToInsert) . '.');
    }

    public function exportarXlsx(Request $request): Response
    {
        $clientes = $this->queryClientesFiltrados($request)->with('rutaVenta:id,codigo,nombre')->get();
        $columns = collect((array) $request->input('columns', $request->query('columns', [])))
            ->filter(fn ($c) => array_key_exists((string) $c, $this->columnasExport))
            ->values()
            ->all();
        if (count($columns) === 0) {
            $columns = array_keys($this->columnasExport);
        }
        $this->enriquecerIndicadores($clientes);

        $headers = array_map(fn ($col) => $this->columnasExport[$col], $columns);
        $rows = [$headers];
        foreach ($clientes as $c) {
            $row = [];
            foreach ($columns as $col) {
                $row[] = $this->valorColumna($c, $col);
            }
            $rows[] = $row;
        }

        $sheetXml = $this->buildXlsxSheetXml($rows);
        $files = $this->xlsxFiles($sheetXml, 'Clientes');
        $xlsx = $this->buildZipWithoutExtension($files);

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="clientes_export.xlsx"',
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
            $columns = array_keys($this->columnasExport);
        }

        $clientes = $this->queryClientesFiltrados($request)->with('rutaVenta:id,codigo,nombre')->get();
        $this->enriquecerIndicadores($clientes);

        return response()->view('comercial.clientes.export_pdf', [
            'clientes' => $clientes,
            'columns' => $columns,
            'columnasExport' => $this->columnasExport,
            'q' => trim((string) $request->input('q', $request->query('q', ''))),
            'tipo' => (string) $request->input('tipo_cliente', $request->query('tipo_cliente', '')),
            'estado' => (string) $request->input('estado', $request->query('estado', '')),
        ]);
    }

    private function queryClientesFiltrados(Request $request)
    {
        $q = trim((string) $request->input('q', $request->query('q', '')));
        $tipo = trim((string) $request->input('tipo_cliente', $request->query('tipo_cliente', '')));
        $estado = trim((string) $request->input('estado', $request->query('estado', '')));

        return Cliente::query()
            ->withSum(['ventas as deuda_total' => function ($query) {
                $query->where('estado', 'confirmada')->where('saldo', '>', 0);
            }], 'saldo')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nombre', 'like', "%{$q}%")
                        ->orWhere('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhere('ci', 'like', "%{$q}%")
                        ->orWhere('nit', 'like', "%{$q}%")
                        ->orWhere('company_name', 'like', "%{$q}%");
                });
            })
            ->when(in_array($tipo, ['MINORISTA', 'MAYORISTA'], true), fn ($query) => $query->where('tipo_cliente', $tipo))
            ->when(in_array($estado, ['activo', 'inactivo'], true), fn ($query) => $query->where('estado', $estado))
            ->orderBy('first_name')
            ->orderBy('last_name');
    }

    private function enriquecerIndicadores($clientes): void
    {
        if ($clientes->isEmpty()) {
            return;
        }

        $ids = $clientes->pluck('id')->all();

        $moras = \App\Models\Ventas\Venta::query()
            ->selectRaw('cliente_id, MIN(fecha) as fecha_mora')
            ->whereIn('cliente_id', $ids)
            ->where('estado', 'confirmada')
            ->where('saldo', '>', 0)
            ->groupBy('cliente_id')
            ->pluck('fecha_mora', 'cliente_id');

        foreach ($clientes as $cliente) {
            $deudaVentas = (float) ($cliente->deuda_total ?? 0);
            $deudaManual = (float) ($cliente->deuda_manual ?? 0);
            $deuda = $deudaVentas + $deudaManual;
            $limite = (float) ($cliente->limite_credito ?? 0);
            $fechaMora = $moras[$cliente->id] ?? null;
            $diasMora = $fechaMora ? now()->startOfDay()->diffInDays((string) $fechaMora, false) : 0;
            $diasMora = max(0, (int) $diasMora);

            $riesgo = 'BAJO';
            if ($deuda > 0 && $limite > 0 && $deuda >= $limite) {
                $riesgo = 'ALTO';
            } elseif ($diasMora >= 30 || ($deuda > 0 && $limite > 0 && $deuda >= ($limite * 0.8))) {
                $riesgo = 'ALTO';
            } elseif ($diasMora >= 15 || $deuda > 0) {
                $riesgo = 'MEDIO';
            }

            $cliente->setAttribute('deuda_ventas_total', $deudaVentas);
            $cliente->setAttribute('deuda_total', $deuda);
            $cliente->setAttribute('dias_mora', $diasMora);
            $cliente->setAttribute('riesgo_cobranza', $riesgo);
        }
    }

    private function valorColumna(Cliente $c, string $col): string
    {
        return match ($col) {
            'id' => (string) $c->id,
            'nombre' => (string) ($c->nombre ?? ''),
            'first_name' => (string) ($c->first_name ?? ''),
            'last_name' => (string) ($c->last_name ?? ''),
            'tipo_cliente' => (string) ($c->tipo_cliente ?? ''),
            'ruta_venta_id' => (string) ($c->ruta_venta_id ?? ''),
            'ci' => (string) ($c->ci ?? ''),
            'nit' => (string) ($c->nit ?? ''),
            'nit_ci' => (string) ($c->nit_ci ?? ''),
            'company_name' => (string) ($c->company_name ?? ''),
            'ruta_codigo' => (string) ($c->rutaVenta?->codigo ?? ''),
            'telefono' => (string) ($c->telefono ?? ''),
            'email' => (string) ($c->email ?? ''),
            'direccion' => (string) ($c->direccion ?? ''),
            'gps_lat' => is_null($c->gps_lat) ? '' : number_format((float) $c->gps_lat, 7, '.', ''),
            'gps_lng' => is_null($c->gps_lng) ? '' : number_format((float) $c->gps_lng, 7, '.', ''),
            'gps_referencia' => (string) ($c->gps_referencia ?? ''),
            'limite_credito' => number_format((float) ($c->limite_credito ?? 0), 2, '.', ''),
            'deuda_manual' => number_format((float) ($c->deuda_manual ?? 0), 2, '.', ''),
            'deuda_total' => number_format((float) ($c->deuda_total ?? 0), 2, '.', ''),
            'dias_mora' => (string) ($c->dias_mora ?? 0),
            'riesgo_cobranza' => (string) ($c->riesgo_cobranza ?? 'BAJO'),
            'estado' => (string) ($c->estado ?? ''),
            default => '',
        };
    }

    private function xlsxFiles(string $sheetXml, string $sheetName): array
    {
        return [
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
            . '<sheets><sheet name="' . htmlspecialchars($sheetName, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '" sheetId="1" r:id="rId1"/></sheets>'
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
    }

    private function nullOrUpper(mixed $value): ?string
    {
        $v = trim((string) ($value ?? ''));
        return $v === '' ? null : Str::upper($v);
    }

    private function nullOrLower(mixed $value): ?string
    {
        $v = trim((string) ($value ?? ''));
        return $v === '' ? null : Str::lower($v);
    }

    private function toDecimal(mixed $value): ?float
    {
        $txt = trim((string) ($value ?? ''));
        if ($txt === '') {
            return null;
        }
        $txt = str_replace(' ', '', $txt);
        $txt = str_replace(',', '.', $txt);
        if (! is_numeric($txt)) {
            return null;
        }
        return (float) $txt;
    }

    private function resolverRutaDesdeCodigo(array $data): array
    {
        $codigo = strtoupper(trim((string) ($data['ruta_codigo'] ?? '')));
        $rutaId = (int) ($data['ruta_venta_id'] ?? 0);

        if ($codigo !== '') {
            $ruta = RutaVenta::query()->where('codigo', $codigo)->first();
            if ($ruta) {
                $data['ruta_venta_id'] = (int) $ruta->id;
                $data['ruta_codigo'] = (string) $ruta->codigo;
                return $data;
            }
        }

        if ($rutaId > 0) {
            $ruta = RutaVenta::query()->find($rutaId);
            if ($ruta) {
                $data['ruta_venta_id'] = (int) $ruta->id;
                $data['ruta_codigo'] = (string) $ruta->codigo;
                return $data;
            }
        }

        $data['ruta_venta_id'] = null;
        $data['ruta_codigo'] = null;
        return $data;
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
                $colIndex = $this->columnIndexFromLetter($col);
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
            if (! is_array($row)) {
                $line++;
                continue;
            }
            $isEmpty = true;
            foreach ($row as $v) {
                if (trim((string) ($v ?? '')) !== '') {
                    $isEmpty = false;
                    break;
                }
            }
            if (! $isEmpty) {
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

        $length = strlen($bin);
        $entries = [];
        $tailSize = min($length, 65557);
        $tail = substr($bin, $length - $tailSize, $tailSize);
        $eocdPosTail = strrpos($tail, "\x50\x4b\x05\x06");
        if ($eocdPosTail === false) {
            return [];
        }
        $eocdOffset = ($length - $tailSize) + $eocdPosTail;
        if ($eocdOffset + 22 > $length) {
            return [];
        }
        $eocd = unpack('vdisk/vdiskStart/ventriesDisk/ventriesTotal/VcdSize/VcdOffset/vcommentLen', substr($bin, $eocdOffset + 4, 18));
        if (! is_array($eocd)) {
            return [];
        }
        $cdOffset = (int) $eocd['cdOffset'];
        $cdSize = (int) $eocd['cdSize'];
        $cdEnd = $cdOffset + $cdSize;
        if ($cdOffset < 0 || $cdEnd > $length) {
            return [];
        }

        $ptr = $cdOffset;
        while ($ptr + 46 <= $cdEnd) {
            $sig = unpack('V', substr($bin, $ptr, 4))[1] ?? 0;
            if ($sig !== 0x02014b50) {
                break;
            }

            $h = unpack('vverMade/vverNeed/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnlen/veflen/vclen/vdisk/vintattr/Vextattr/VlocalOffset', substr($bin, $ptr + 4, 42));
            if (! is_array($h)) {
                break;
            }

            $name = substr($bin, $ptr + 46, (int) $h['nlen']);
            $ptr += 46 + (int) $h['nlen'] + (int) $h['eflen'] + (int) $h['clen'];

            if ($name === '' || str_ends_with($name, '/')) {
                continue;
            }

            $localOffset = (int) $h['localOffset'];
            if ($localOffset + 30 > $length) {
                continue;
            }
            $localSig = unpack('V', substr($bin, $localOffset, 4))[1] ?? 0;
            if ($localSig !== 0x04034b50) {
                continue;
            }
            $localHeader = unpack('vversion/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnlen/veflen', substr($bin, $localOffset + 4, 26));
            if (! is_array($localHeader)) {
                continue;
            }

            $dataStart = $localOffset + 30 + (int) $localHeader['nlen'] + (int) $localHeader['eflen'];
            $csize = (int) $h['csize'];
            if ($dataStart + $csize > $length) {
                continue;
            }
            $data = substr($bin, $dataStart, $csize);
            $method = (int) $h['method'];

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

            $localHeader = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, $dosTime, $dosDate, $crc, $size, $size, strlen($name), 0);
            $localParts .= $localHeader . $name . $content;

            $centralHeader = pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, $dosTime, $dosDate, $crc, $size, $size, strlen($name), 0, 0, 0, 0, 0, $offset);
            $centralParts .= $centralHeader . $name;
            $offset += strlen($localHeader) + strlen($name) + $size;
        }

        $centralSize = strlen($centralParts);
        $end = pack('VvvvvVVv', 0x06054b50, 0, 0, count($files), count($files), $centralSize, $offset, 0);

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

    private function buildImportMessage(string $intro, array $errors): string
    {
        $message = $intro . ' ';
        $message .= 'Detalle: ' . implode(' | ', array_slice($errors, 0, 6));

        if (count($errors) > 6) {
            $message .= ' | ...';
        }

        return $message;
    }
}
