<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Notas de Venta Masivas</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_sales'])
    <style>
        body { font-family: Arial, sans-serif; color:#111827; margin:20px; font-size:11px; }
        .page-break { page-break-after: always; }
        .note-sheet { width: 100%; page-break-inside: avoid; }
        .note-branding-row { margin-bottom: 12px; }
        .note-branding-company { display:flex; align-items:flex-start; gap:12px; }
        .note-branding-logo { max-width:90px; max-height:70px; object-fit:contain; }
        .note-branding-name { font-size:16px; font-weight:800; margin-bottom:2px; }
        .note-branding-meta { font-size:11px; line-height:1.35; }
        .note-header { display:grid; grid-template-columns: 1fr 200px; gap:18px; align-items:start; }
        .note-title { font-size:26px; font-weight:800; letter-spacing:.03em; margin-bottom:16px; }
        .note-address-line { line-height:1.5; font-size:12px; }
        .note-doc-box { border:1px solid #111827; border-radius:8px; padding:10px 14px; }
        .note-doc-name { text-align:center; font-weight:800; font-size:18px; margin-bottom:12px; }
        .note-doc-number-row { display:flex; justify-content:center; gap:12px; align-items:center; font-size:14px; }
        .note-doc-number-row strong { font-size:22px; }
        .note-meta-grid { display:grid; grid-template-columns: 1fr 380px; gap:10px; margin-top:8px; align-items:start; }
        .note-client-box { border:1px solid #111827; min-height:94px; padding:6px 8px; }
        .note-client-label { font-weight:700; margin-bottom:2px; }
        .note-client-name { font-size:26px; line-height:1.05; font-weight:800; margin-bottom:4px; text-transform:uppercase; }
        .note-client-extra { line-height:1.35; }
        .note-meta-table { width:100%; border-collapse:collapse; }
        .note-meta-table td { border:1px solid #111827; padding:6px 8px; vertical-align:top; }
        .meta-cell-wide { width:60%; }
        .note-items-table { width:100%; border-collapse:collapse; margin-top:0; }
        .note-items-table th, .note-items-table td { border-bottom:1px solid #111827; padding:2px 6px; vertical-align:top; }
        .note-items-table thead th { border-top:1px solid #111827; font-size:10.5px; font-weight:700; }
        .note-items-table tbody td { font-size:11px; }
        .note-items-table .code-col { width:90px; }
        .note-items-table .unit-col { width:82px; }
        .note-items-table .qty-col { width:72px; }
        .note-items-table .price-col { width:92px; }
        .note-items-table .amount-col { width:105px; }
        .numeric { text-align:right; white-space:nowrap; }
        .note-total-row { display:flex; justify-content:flex-end; margin-top:16px; }
        .note-total-box { border:1px solid #111827; min-width:240px; padding:4px 10px; display:flex; justify-content:space-between; gap:12px; font-weight:800; }
        .note-signatures { display:grid; grid-template-columns: 1fr 1fr; gap:46px; margin-top:54px; }
        .note-signature { text-align:center; border-top:1px solid #111827; padding-top:8px; }
    </style>
</head>
<body>
    @forelse($ventas as $venta)
        @php
            $diasCredito = $venta->tipo === 'credito' ? 3 : 0;
            $fechaEmision = $venta->fecha ?? now();
            $fechaVencimiento = $diasCredito > 0 ? $fechaEmision->copy()->addDays($diasCredito) : $fechaEmision;
        @endphp
        @include('ventas.ventas._nota_venta_sheet', [
            'venta' => $venta,
            'diasCredito' => $diasCredito,
            'fechaVencimiento' => $fechaVencimiento,
        ])
        @if(! $loop->last)
            <div class="page-break"></div>
        @endif
    @empty
        <div>No hay ventas para imprimir con este filtro.</div>
    @endforelse
</body>
</html>
