<?php

namespace App\Http\Controllers\Comercial;

use App\Http\Controllers\Concerns\InteractsWithSimpleSheets;
use App\Http\Controllers\Concerns\NormalizesComercialValues;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ventas\StoreClienteRequest;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\RutaVenta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClienteController extends Controller
{
    use InteractsWithSimpleSheets;
    use NormalizesComercialValues;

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
        'credito_sin_limite' => 'CREDITO_SIN_LIMITE',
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

        if ($request->boolean('create_another')) {
            return redirect()
                ->route('comercial.clientes.create')
                ->with('success', 'Cliente creado correctamente. Ya puedes registrar el siguiente.');
        }

        return redirect()
            ->route('comercial.clientes.show', $cliente)
            ->with('success', 'Cliente creado correctamente.');
    }

    public function quickStore(StoreClienteRequest $request): JsonResponse
    {
        $data = $this->resolverRutaDesdeCodigo($request->validated());
        $cliente = Cliente::create($data);
        $cliente->load('rutaVenta:id,codigo,nombre');

        return response()->json([
            'message' => 'Cliente creado correctamente.',
            'item' => [
                'id' => (int) $cliente->id,
                'nombre' => (string) $cliente->nombre,
                'ruta_codigo' => (string) ($cliente->ruta_codigo ?: ($cliente->rutaVenta?->codigo ?? '')),
            ],
        ], 201);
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
            'nombre', 'tipo_cliente',
            'ruta_venta_id', 'ruta_codigo',
            'ci', 'nit', 'nit_ci', 'company_name',
            'telefono', 'email', 'direccion',
            'gps_lat', 'gps_lng', 'gps_referencia',
            'limite_credito', 'credito_sin_limite', 'deuda_manual', 'estado',
        ];
        $sample = [
            'JUAN PEREZ',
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

        if (! in_array('nombre', $headers, true) && ! (in_array('first_name', $headers, true) || in_array('last_name', $headers, true))) {
            return back()->withErrors(['archivo_importacion' => 'Falta la columna obligatoria: nombre.']);
        }

        $errors = [];
        $rowsToInsert = [];
        $seenCi = [];
        $seenNit = [];
        $seenEmail = [];

        foreach ($records as $record) {
            $line = (int) ($record['line'] ?? 0);
            $row = (array) ($record['row'] ?? []);

            $nombre = $this->nullOrUpper($row['nombre'] ?? null);
            $firstName = $this->nullOrUpper($row['first_name'] ?? null);
            $lastName = $this->nullOrUpper($row['last_name'] ?? null);

            if (! $nombre && ($firstName || $lastName)) {
                $nombre = trim(implode(' ', array_filter([$firstName, $lastName])));
            }

            if ($nombre && (! $firstName || ! $lastName)) {
                $parts = preg_split('/\s+/', $nombre) ?: [];
                if (! $firstName) {
                    $firstName = $this->nullOrUpper((string) array_shift($parts));
                }
                if (! $lastName) {
                    $lastName = $this->nullOrUpper(trim(implode(' ', $parts)));
                }
            }

            if (! $nombre) {
                $errors[] = "Linea {$line}: nombre es obligatorio.";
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
                'nombre' => $nombre,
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
                'credito_sin_limite' => $this->toBooleanFlag($row['credito_sin_limite'] ?? false),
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
            $sinLimite = (bool) ($cliente->credito_sin_limite ?? false);
            $fechaMora = $moras[$cliente->id] ?? null;
            $diasMora = $fechaMora ? now()->startOfDay()->diffInDays((string) $fechaMora, false) : 0;
            $diasMora = max(0, (int) $diasMora);

            $riesgo = 'BAJO';
            if (! $sinLimite && $deuda > 0 && $limite > 0 && $deuda >= $limite) {
                $riesgo = 'ALTO';
            } elseif ($diasMora >= 30 || (! $sinLimite && $deuda > 0 && $limite > 0 && $deuda >= ($limite * 0.8))) {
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
            'credito_sin_limite' => (bool) ($c->credito_sin_limite ?? false) ? '1' : '0',
            'deuda_manual' => number_format((float) ($c->deuda_manual ?? 0), 2, '.', ''),
            'deuda_total' => number_format((float) ($c->deuda_total ?? 0), 2, '.', ''),
            'dias_mora' => (string) ($c->dias_mora ?? 0),
            'riesgo_cobranza' => (string) ($c->riesgo_cobranza ?? 'BAJO'),
            'estado' => (string) ($c->estado ?? ''),
            default => '',
        };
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

    private function toBooleanFlag(mixed $value): bool
    {
        $text = strtoupper(trim((string) ($value ?? '')));

        return in_array($text, ['1', 'SI', 'S', 'TRUE', 'VERDADERO', 'YES'], true);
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
