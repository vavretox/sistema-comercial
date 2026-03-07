<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Exportacion Proveedores</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_purchases'])
    <style>
        body { font-family: Arial, sans-serif; color: #111827; font-size: 12px; }
        .head { margin-bottom: 12px; }
        h1 { margin: 0 0 4px; font-size: 18px; }
        .meta { color: #4b5563; font-size: 11px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 6px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; font-size: 11px; }
    </style>
</head>
<body>
    <div class="head">
        @include('configuracion.pdf_branding', ['documentTitle' => 'Proveedores'])
        <div class="meta">
            Fecha: {{ now()->format('d/m/Y H:i') }}
            @if($q !== '') | Busqueda: {{ $q }} @endif
            @if($estado !== '') | Estado: {{ ucfirst($estado) }} @endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                @foreach($columns as $col)
                    <th>{{ $columnasExport[$col] ?? strtoupper($col) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($proveedores as $p)
                <tr>
                    @foreach($columns as $col)
                        <td>
                            @switch($col)
                                @case('id'){{ $p->id }}@break
                                @case('nombre'){{ $p->nombre }}@break
                                @case('razon_social'){{ $p->razon_social }}@break
                                @case('nit'){{ $p->nit }}@break
                                @case('gerente_general'){{ $p->gerente_general }}@break
                                @case('contacto'){{ $p->contacto }}@break
                                @case('telefono'){{ $p->telefono }}@break
                                @case('telefono_secundario'){{ $p->telefono_secundario }}@break
                                @case('email'){{ $p->email }}@break
                                @case('sitio_web'){{ $p->sitio_web }}@break
                                @case('direccion'){{ $p->direccion }}@break
                                @case('ciudad'){{ $p->ciudad }}@break
                                @case('pais'){{ $p->pais }}@break
                                @case('estado'){{ $p->estado }}@break
                                @case('observaciones'){{ $p->observaciones }}@break
                                @default -
                            @endswitch
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) }}">Sin registros</td></tr>
            @endforelse
        </tbody>
    </table>
    @include('configuracion.pdf_footer')
</body>
</html>
