<?php

namespace App\Http\Controllers\Concerns;

trait InteractsWithSimpleSheets
{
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

    private function detectarSeparadorCsv(string $headerLine): string
    {
        return substr_count($headerLine, ';') > substr_count($headerLine, ',') ? ';' : ',';
    }

    private function normalizarHeadersCsv(array $headers): array
    {
        return array_map(function ($header) {
            $header = trim((string) $header);
            $header = strtolower($header);

            return str_replace([' ', '-'], '_', $header);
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
                        $text = $si->xpath(".//*[local-name()='t']");
                        $sharedStrings[] = is_array($text) && isset($text[0]) ? (string) $text[0] : '';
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
                $column = preg_replace('/\d+/', '', $ref);
                $columnIndex = $this->columnIndexFromLetter((string) $column);
                $type = (string) $cell['t'];
                $value = '';

                if ($type === 'inlineStr') {
                    $inline = $cell->xpath("./*[local-name()='is']/*[local-name()='t']");
                    $value = is_array($inline) && isset($inline[0]) ? (string) $inline[0] : '';
                } else {
                    $valueNode = $cell->xpath("./*[local-name()='v']");
                    $raw = is_array($valueNode) && isset($valueNode[0]) ? (string) $valueNode[0] : '';
                    $value = $type === 's' ? ($sharedStrings[(int) $raw] ?? '') : $raw;
                }

                $cells[$columnIndex] = $value;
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
            foreach ($row as $value) {
                if (trim((string) ($value ?? '')) !== '') {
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

            $header = unpack(
                'vverMade/vverNeed/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnlen/veflen/vclen/vdisk/vintattr/Vextattr/VlocalOffset',
                substr($bin, $ptr + 4, 42)
            );
            if (! is_array($header)) {
                break;
            }

            $name = substr($bin, $ptr + 46, (int) $header['nlen']);
            $ptr += 46 + (int) $header['nlen'] + (int) $header['eflen'] + (int) $header['clen'];

            if ($name === '' || str_ends_with($name, '/')) {
                continue;
            }

            $localOffset = (int) $header['localOffset'];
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
            $compressedSize = (int) $header['csize'];
            if ($dataStart + $compressedSize > $length) {
                continue;
            }

            $data = substr($bin, $dataStart, $compressedSize);
            $method = (int) $header['method'];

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

        return $xml . '</sheetData></worksheet>';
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
}
