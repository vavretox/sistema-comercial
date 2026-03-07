<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_reports'])
    <style>
        body { font-family: Arial, sans-serif; color: #111827; font-size: 12px; }
        h1 { font-size: 18px; margin: 0 0 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 6px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; font-size: 11px; }
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => $title])
    <table>
        <thead>
            <tr>
                @foreach($headers as $h)
                    <th>{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $r)
                <tr>
                    @foreach($r as $v)
                        <td>{{ $v }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ max(1, count($headers)) }}">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table>
    @include('configuracion.pdf_footer')
</body>
</html>
