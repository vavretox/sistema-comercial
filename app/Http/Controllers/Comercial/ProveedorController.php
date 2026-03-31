<?php

namespace App\Http\Controllers\Comercial;

use App\Http\Controllers\Concerns\InteractsWithSimpleSheets;
use App\Http\Controllers\Concerns\NormalizesComercialValues;
use App\Http\Controllers\Controller;
use App\Http\Requests\Compras\StoreProveedorRequest;
use App\Models\Compras\Proveedor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProveedorController extends Controller
{
    use InteractsWithSimpleSheets;
    use NormalizesComercialValues;

    private array $columnasExport = [
        'id' => 'ID',
        'nombre' => 'NOMBRE',
        'razon_social' => 'RAZON_SOCIAL',
        'nit' => 'NIT',
        'gerente_general' => 'GERENTE_GENERAL',
        'contacto' => 'CONTACTO',
        'telefono' => 'TELEFONO',
        'telefono_secundario' => 'TELEFONO_SECUNDARIO',
        'email' => 'EMAIL',
        'sitio_web' => 'SITIO_WEB',
        'direccion' => 'DIRECCION',
        'ciudad' => 'CIUDAD',
        'pais' => 'PAIS',
        'estado' => 'ESTADO',
        'observaciones' => 'OBSERVACIONES',
    ];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $estado = (string) $request->query('estado', '');

        $proveedores = Proveedor::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nombre', 'like', "%{$q}%")
                        ->orWhere('nit', 'like', "%{$q}%")
                        ->orWhere('ciudad', 'like', "%{$q}%")
                        ->orWhere('gerente_general', 'like', "%{$q}%");
                });
            })
            ->when(in_array($estado, ['activo', 'inactivo'], true), fn ($query) => $query->where('estado', $estado))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('comercial.proveedores.index', compact('proveedores', 'q', 'estado'));
    }

    public function create(): View
    {
        return view('comercial.proveedores.create', ['proveedor' => new Proveedor()]);
    }

    public function store(StoreProveedorRequest $request): RedirectResponse
    {
        $proveedor = Proveedor::create($request->validated());

        if ($request->boolean('create_another')) {
            return redirect()
                ->route('comercial.proveedores.create')
                ->with('success', 'Proveedor creado. Ya puedes registrar el siguiente.');
        }

        return redirect()
            ->route('comercial.proveedores.show', $proveedor)
            ->with('success', 'Proveedor creado.');
    }

    public function quickStore(StoreProveedorRequest $request): JsonResponse
    {
        $proveedor = Proveedor::create($request->validated());

        return response()->json([
            'message' => 'Proveedor creado.',
            'item' => [
                'id' => (int) $proveedor->id,
                'nombre' => (string) $proveedor->nombre,
            ],
        ], 201);
    }

    public function show(Proveedor $proveedore): View
    {
        return view('comercial.proveedores.show', ['proveedor' => $proveedore]);
    }

    public function edit(Proveedor $proveedore): View
    {
        return view('comercial.proveedores.edit', ['proveedor' => $proveedore]);
    }

    public function update(StoreProveedorRequest $request, Proveedor $proveedore): RedirectResponse
    {
        $proveedore->update($request->validated());

        return redirect()
            ->route('comercial.proveedores.show', $proveedore)
            ->with('success', 'Proveedor actualizado.');
    }

    public function destroy(Proveedor $proveedore): RedirectResponse
    {
        $proveedore->delete();

        return redirect()
            ->route('comercial.proveedores.index')
            ->with('success', 'Proveedor eliminado.');
    }

    public function plantillaImportacion(): Response
    {
        $filename = 'plantilla_proveedores_importacion.xlsx';
        $columns = [
            'nombre', 'razon_social', 'nit', 'gerente_general', 'contacto',
            'telefono', 'telefono_secundario', 'email', 'sitio_web',
            'direccion', 'ciudad', 'pais', 'estado', 'observaciones',
        ];
        $sample = [
            'Proveedor Demo',
            'Proveedor Demo S.R.L.',
            '123456789',
            'Juan Perez',
            'Maria Lopez',
            '70000001',
            '70000002',
            'compras@proveedor.com',
            'https://proveedor.com',
            'Av. Principal 123',
            'La Paz',
            'Bolivia',
            'activo',
            'Observaciones de ejemplo',
        ];

        $sheetXml = $this->buildXlsxSheetXml([$columns, $sample]);
        $files = $this->xlsxFiles($sheetXml, 'Proveedores');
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

        if (! in_array('nombre', $headers, true)) {
            return back()->withErrors(['archivo_importacion' => 'Falta la columna obligatoria: nombre.']);
        }

        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($records as $record) {
            $line = (int) ($record['line'] ?? 0);
            $row = (array) ($record['row'] ?? []);

            $nombre = trim((string) ($row['nombre'] ?? ''));
            if ($nombre === '') {
                $errors[] = "Linea {$line}: nombre es obligatorio.";
                continue;
            }

            $estado = in_array((string) ($row['estado'] ?? ''), ['activo', 'inactivo'], true)
                ? (string) $row['estado']
                : 'activo';

            $data = [
                'nombre' => Str::upper($nombre),
                'razon_social' => $this->nullOrUpper($row['razon_social'] ?? null),
                'nit' => $this->nullOrUpper($row['nit'] ?? null),
                'gerente_general' => $this->nullOrUpper($row['gerente_general'] ?? null),
                'contacto' => $this->nullOrUpper($row['contacto'] ?? null),
                'telefono' => $this->nullOrUpper($row['telefono'] ?? null),
                'telefono_secundario' => $this->nullOrUpper($row['telefono_secundario'] ?? null),
                'email' => $this->nullOrLower($row['email'] ?? null),
                'sitio_web' => $this->nullOrLower($row['sitio_web'] ?? null),
                'direccion' => $this->nullOrUpper($row['direccion'] ?? null),
                'ciudad' => $this->nullOrUpper($row['ciudad'] ?? null),
                'pais' => $this->nullOrUpper($row['pais'] ?? null),
                'estado' => $estado,
                'observaciones' => $this->nullOrUpper($row['observaciones'] ?? null),
            ];

            $nit = $data['nit'];
            $proveedor = null;
            if (! empty($nit)) {
                $proveedor = Proveedor::query()->where('nit', $nit)->first();
            }
            if (! $proveedor) {
                $proveedor = Proveedor::query()->where('nombre', $data['nombre'])->first();
            }

            if ($proveedor) {
                $proveedor->update($data);
                $updated++;
            } else {
                Proveedor::create($data);
                $created++;
            }
        }

        $msg = "Importacion completada. Nuevos: {$created}, actualizados: {$updated}.";
        if (count($errors) > 0) {
            $msg .= ' Observaciones: ' . implode(' | ', array_slice($errors, 0, 5));
            if (count($errors) > 5) {
                $msg .= ' | ...';
            }
            return back()->with('import_warning', $msg);
        }

        return back()->with('import_success', $msg);
    }

    public function exportarXlsx(Request $request): Response
    {
        $proveedores = $this->queryProveedoresFiltrados($request)->get();
        $columns = collect((array) $request->input('columns', $request->query('columns', [])))
            ->filter(fn ($c) => array_key_exists((string) $c, $this->columnasExport))
            ->values()
            ->all();
        if (count($columns) === 0) {
            $columns = ['nombre', 'nit', 'ciudad', 'telefono', 'estado'];
        }

        $headers = array_map(fn ($col) => $this->columnasExport[$col], $columns);
        $rows = [$headers];
        foreach ($proveedores as $p) {
            $row = [];
            foreach ($columns as $col) {
                $row[] = $this->valorColumna($p, $col);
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
            . '<sheets><sheet name="Proveedores" sheetId="1" r:id="rId1"/></sheets>'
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
            'Content-Disposition' => 'attachment; filename="proveedores_export.xlsx"',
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
            $columns = ['nombre', 'nit', 'ciudad', 'telefono', 'estado'];
        }

        $proveedores = $this->queryProveedoresFiltrados($request)->get();

        return response()->view('comercial.proveedores.export_pdf', [
            'proveedores' => $proveedores,
            'columns' => $columns,
            'columnasExport' => $this->columnasExport,
            'q' => trim((string) $request->input('q', $request->query('q', ''))),
            'estado' => (string) $request->input('estado', $request->query('estado', '')),
        ]);
    }

    private function queryProveedoresFiltrados(Request $request)
    {
        $q = trim((string) $request->input('q', $request->query('q', '')));
        $estado = (string) $request->input('estado', $request->query('estado', ''));

        return Proveedor::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nombre', 'like', "%{$q}%")
                        ->orWhere('nit', 'like', "%{$q}%")
                        ->orWhere('ciudad', 'like', "%{$q}%")
                        ->orWhere('gerente_general', 'like', "%{$q}%");
                });
            })
            ->when(in_array($estado, ['activo', 'inactivo'], true), fn ($query) => $query->where('estado', $estado))
            ->orderBy('nombre');
    }

    private function valorColumna(Proveedor $p, string $col): string
    {
        return match ($col) {
            'id' => (string) $p->id,
            'nombre' => (string) $p->nombre,
            'razon_social' => (string) ($p->razon_social ?? ''),
            'nit' => (string) ($p->nit ?? ''),
            'gerente_general' => (string) ($p->gerente_general ?? ''),
            'contacto' => (string) ($p->contacto ?? ''),
            'telefono' => (string) ($p->telefono ?? ''),
            'telefono_secundario' => (string) ($p->telefono_secundario ?? ''),
            'email' => (string) ($p->email ?? ''),
            'sitio_web' => (string) ($p->sitio_web ?? ''),
            'direccion' => (string) ($p->direccion ?? ''),
            'ciudad' => (string) ($p->ciudad ?? ''),
            'pais' => (string) ($p->pais ?? ''),
            'estado' => (string) ($p->estado ?? ''),
            'observaciones' => (string) ($p->observaciones ?? ''),
            default => '',
        };
    }

}
