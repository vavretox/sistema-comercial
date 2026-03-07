<?php

namespace App\Http\Controllers\Comercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Compras\StoreProveedorRequest;
use App\Models\Compras\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProveedorController extends Controller
{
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

        return redirect()
            ->route('comercial.proveedores.show', $proveedor)
            ->with('success', 'Proveedor creado.');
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

            $h = unpack(
                'vverMade/vverNeed/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnlen/veflen/vclen/vdisk/vintattr/Vextattr/VlocalOffset',
                substr($bin, $ptr + 4, 42)
            );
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
            $localHeader = unpack(
                'vversion/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnlen/veflen',
                substr($bin, $localOffset + 4, 26)
            );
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
