<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recibo de Cobranza {{ $venta->numero }}</title>
    @php
        $paper = request()->query('paper') === '58' ? '58' : '80';
        $pageWidth = $paper === '58' ? '58mm' : '80mm';
        $contentWidth = $paper === '58' ? '50mm' : '72mm';
        $actionsWidth = $paper === '58' ? '56mm' : '78mm';
        $companyLogo = $systemSettings['logo_path'] ?? '';
    @endphp
    <style>
        @page {
            size: {{ $pageWidth }} auto;
            margin: 4mm;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #fff;
            color: #111827;
            font-family: "Courier New", Courier, monospace;
            font-size: 11px;
            line-height: 1.35;
        }
        body {
            padding: 10px;
        }
        .actions {
            width: {{ $actionsWidth }};
            margin: 0 auto 10px;
            display: flex;
            gap: 8px;
            justify-content: space-between;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 34px;
            padding: 0 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #fff;
            color: #111827;
            text-decoration: none;
            font: inherit;
            font-weight: 700;
        }
        .btn-primary {
            background: #111827;
            border-color: #111827;
            color: #fff;
        }
        .ticket {
            width: {{ $contentWidth }};
            margin: 0 auto;
        }
        .center { text-align: center; }
        .strong { font-weight: 700; }
        .title {
            font-size: 15px;
            font-weight: 700;
            letter-spacing: .04em;
            margin-bottom: 2px;
        }
        .muted {
            color: #4b5563;
        }
        .rule {
            border-top: 1px dashed #111827;
            margin: 8px 0;
        }
        .block {
            margin-bottom: 6px;
        }
        .row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
        }
        .label {
            color: #4b5563;
        }
        .value-right {
            text-align: right;
            white-space: nowrap;
        }
        .doc-number {
            font-size: 14px;
            font-weight: 700;
        }
        .kv {
            display: grid;
            gap: 4px;
        }
        .total-box {
            border: 1px solid #111827;
            padding: 6px 8px;
            margin: 8px 0;
        }
        .signatures {
            display: grid;
            gap: 16px;
            margin-top: 18px;
        }
        .sign-line {
            border-top: 1px solid #111827;
            margin-top: 18px;
            padding-top: 4px;
            text-align: center;
        }
        @media print {
            body {
                padding: 0;
            }
            .actions {
                display: none;
            }
            .ticket {
                width: {{ $contentWidth }};
                margin: 0 auto;
            }
        }
    </style>
</head>
<body>
    <div class="actions">
        <a class="btn" href="{{ route('ventas.ruta.cobranzas.show', $venta) }}">Volver</a>
        <a class="btn {{ $paper === '58' ? 'btn-primary' : '' }}" href="{{ route('ventas.ruta.cobranzas.recibo', [$venta, $cobranza]) }}?paper=58">58 mm</a>
        <a class="btn {{ $paper === '80' ? 'btn-primary' : '' }}" href="{{ route('ventas.ruta.cobranzas.recibo', [$venta, $cobranza]) }}?paper=80">80 mm</a>
        <button class="btn btn-primary" type="button" onclick="window.print()">Imprimir</button>
    </div>

    <main class="ticket">
        <div class="center block">
            @if($companyLogo)
                <div style="margin-bottom:6px;">
                    <img src="{{ asset('storage/' . ltrim((string) $companyLogo, '/')) }}" alt="{{ $systemSettings['company_name'] ?? 'Sistema Comercial' }}" style="max-width: {{ $paper === '58' ? '24mm' : '30mm' }}; max-height: 18mm; object-fit: contain;">
                </div>
            @endif
            <div class="title">{{ $systemSettings['company_name'] ?? 'Sistema Comercial' }}</div>
            @if(!empty($systemSettings['company_nit']))
                <div>NIT: {{ $systemSettings['company_nit'] }}</div>
            @endif
            @if(!empty($systemSettings['company_phone']))
                <div>Tel: {{ $systemSettings['company_phone'] }}</div>
            @endif
            @if(!empty($systemSettings['company_address']))
                <div>{{ $systemSettings['company_address'] }}</div>
            @endif
        </div>

        <div class="rule"></div>

        <div class="center block">
            <div class="strong">RECIBO DE COBRANZA</div>
            <div class="doc-number">NRO {{ str_pad((string) $cobranza->id, 6, '0', STR_PAD_LEFT) }}</div>
        </div>

        <div class="rule"></div>

        <div class="kv block">
            <div class="row"><span class="label">Fecha cobro</span><span class="value-right">{{ optional($cobranza->fecha)->format('d/m/Y') }}</span></div>
            <div class="row"><span class="label">Venta</span><span class="value-right">{{ $venta->numero }}</span></div>
            <div class="row"><span class="label">Tipo venta</span><span class="value-right">{{ strtoupper((string) $venta->tipo) }}</span></div>
            <div class="row"><span class="label">Vendedor</span><span class="value-right">{{ $venta->vendedor?->name ?? '-' }}</span></div>
            <div class="row"><span class="label">Ruta</span><span class="value-right">{{ $venta->cliente?->rutaVenta?->nombre ?? $venta->cliente?->ruta_codigo ?? '-' }}</span></div>
            <div class="row"><span class="label">Almacen</span><span class="value-right">{{ $venta->almacen?->nombre ?? '-' }}</span></div>
        </div>

        <div class="rule"></div>

        <div class="block">
            <div class="strong">CLIENTE</div>
            <div>{{ $venta->cliente?->nombre ?? '-' }}</div>
            @if($venta->cliente?->company_name)
                <div>{{ $venta->cliente->company_name }}</div>
            @endif
            <div>Tel: {{ $venta->cliente?->telefono ?: '-' }}</div>
            <div>Dir: {{ $venta->cliente?->direccion ?: '-' }}</div>
            <div>Ref: {{ $venta->cliente?->gps_referencia ?: '-' }}</div>
        </div>

        <div class="rule"></div>

        <div class="kv block">
            <div class="row"><span class="label">Metodo</span><span class="value-right">{{ $cobranza->metodo ?: '-' }}</span></div>
            <div class="row"><span class="label">Cuenta</span><span class="value-right">{{ $cobranza->cuentaCobro?->nombre ?? '-' }}</span></div>
            <div class="row"><span class="label">Observacion</span><span class="value-right">{{ $cobranza->observacion ?: '-' }}</span></div>
        </div>

        <div class="total-box">
            <div class="row strong"><span>Monto cobrado</span><span>Bs {{ number_format((float) $cobranza->monto, 2) }}</span></div>
            <div class="row"><span class="label">Saldo restante</span><span>Bs {{ number_format((float) $venta->saldo, 2) }}</span></div>
            <div class="row"><span class="label">Cobrado acumulado</span><span>Bs {{ number_format((float) $venta->monto_pagado, 2) }}</span></div>
        </div>

        <div class="rule"></div>

        <div class="center muted">
            Impreso: {{ now()->format('d/m/Y H:i') }}
        </div>

        <div class="signatures">
            <div class="sign-line">Recibi conforme</div>
            <div class="sign-line">Entregado por vendedor</div>
        </div>
    </main>
</body>
</html>
