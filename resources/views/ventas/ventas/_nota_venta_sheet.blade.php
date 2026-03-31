@php
    $cliente = $venta->cliente;
    $vendedorNombre = $venta->vendedor?->display_name ?? $venta->vendedor?->name ?? '-';
    $direccionCliente = $cliente?->direccion ?: 'S/D';
    $telefonoCliente = $cliente?->telefono ?: '-';
    $zonaCliente = $cliente?->rutaVenta?->nombre ?: ($cliente?->ruta_codigo ?: '-');
    $empresaCliente = $cliente?->company_name ?: '';
    $fechaLiteral = optional($venta->fecha)->translatedFormat('d \\d\\e F \\d\\e Y');
    $fechaVencimientoLiteral = optional($fechaVencimiento)->translatedFormat('d \\d\\e F \\d\\e Y');
    $numeroDocumento = preg_replace('/^V-/', '', (string) $venta->numero);
    $companyName = $systemSettings['company_name'] ?? 'Sistema Comercial';
    $companyLogo = $systemSettings['logo_path'] ?? '';
@endphp

<div class="note-sheet">
    <div class="note-branding-row">
        <div class="note-branding-company">
            @if($companyLogo)
                <img class="note-branding-logo" src="{{ asset('storage/' . ltrim((string) $companyLogo, '/')) }}" alt="{{ $companyName }}">
            @endif
            <div>
                <div class="note-branding-name">{{ $companyName }}</div>
                @if(!empty($systemSettings['company_phone']))
                    <div class="note-branding-meta">Tel: {{ $systemSettings['company_phone'] }}</div>
                @endif
                @if(!empty($systemSettings['company_address']))
                    <div class="note-branding-meta">{{ $systemSettings['company_address'] }}</div>
                @endif
            </div>
        </div>
    </div>

    <div class="note-header">
        <div class="note-title-block">
            <div class="note-title">NOTA DE VENTA</div>
            <div class="note-address-line">Calle: {{ $direccionCliente }}</div>
            <div class="note-address-line">Telefono: {{ $telefonoCliente }}</div>
            <div class="note-address-line"><strong>Zona:</strong> {{ $zonaCliente }}</div>
        </div>
        <div class="note-doc-box">
            <div class="note-doc-name">NOTA DE ENTREGA</div>
            <div class="note-doc-number-row">
                <span>NRO.</span>
                <strong>{{ $numeroDocumento }}</strong>
            </div>
        </div>
    </div>

    <div class="note-meta-grid">
        <div class="note-client-box">
            <div class="note-client-label">Cliente:</div>
            <div class="note-client-name">{{ $cliente?->nombre ?? '-' }}</div>
            <div class="note-client-extra">{{ $empresaCliente !== '' ? $empresaCliente : 'Sin empresa' }}</div>
            <div class="note-client-extra">{{ $direccionCliente }}</div>
        </div>

        <table class="note-meta-table">
            <tr>
                <td class="meta-cell-wide">
                    <strong>Lugar y Fecha de expedicion</strong><br>
                    Tarija, {{ $fechaLiteral }}
                </td>
                <td>
                    <strong>Vencimiento</strong><br>
                    {{ $fechaVencimientoLiteral }}
                </td>
            </tr>
            <tr>
                <td>Vendedor: {{ $vendedorNombre }}</td>
                <td><strong>Condiciones:</strong> {{ $venta->tipo === 'credito' ? $diasCredito . ' Dias' : 'Contado' }}</td>
            </tr>
        </table>
    </div>

    <table class="note-items-table">
        <thead>
            <tr>
                <th class="code-col">Codigo</th>
                <th>Descripcion del Producto</th>
                <th class="unit-col">Unid. Med</th>
                <th class="qty-col">Cantidad</th>
                <th class="price-col">Precio</th>
                <th class="amount-col">IMPORTE</th>
            </tr>
        </thead>
        <tbody>
            @foreach($venta->detalles as $detalle)
                <tr>
                    <td>{{ $detalle->producto?->codigo ?: ($detalle->producto?->codigo_barras ?: $detalle->producto_id) }}</td>
                    <td>
                        {{ $detalle->producto?->nombre ?? 'Producto eliminado' }}
                        @if($detalle->es_bonificacion)
                            (BONIFICACION)
                        @endif
                    </td>
                    <td>{{ $detalle->presentacion_nombre ?? $detalle->presentacion?->nombre ?? $detalle->producto?->unidadMedida?->abreviatura ?? 'UND' }}</td>
                    <td class="numeric">{{ number_format((float) ($detalle->cantidad_presentacion ?? $detalle->cantidad), 2) }}</td>
                    <td class="numeric">{{ number_format((float) ($detalle->precio_unitario_presentacion ?? $detalle->precio_unitario), 2) }}</td>
                    <td class="numeric">{{ number_format((float) $detalle->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="note-total-row">
        <div class="note-total-box">
            <span>Total IMPORTE:</span>
            <strong>{{ number_format((float) $venta->total, 2) }}</strong>
        </div>
    </div>

    <div class="note-signatures">
        <div class="note-signature">
            <div>Recibi Conforme</div>
            <div>C.I.: ________________________</div>
        </div>
        <div class="note-signature">
            <div>Entregado Por</div>
        </div>
    </div>
</div>
