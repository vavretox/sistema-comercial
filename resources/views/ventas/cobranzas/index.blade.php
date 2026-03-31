@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Cobranzas</h1>
            <div class="page-subtitle">Seguimiento de ventas a credito, historial de pagos y saldos pendientes por cliente.</div>
        </div>
        <div class="page-actions-toolbar">
            <div class="page-actions-main">
                <button type="button" class="btn" id="btn-open-cuenta-cobro">+ Cuenta</button>
                <button type="button" class="btn" id="btn-open-reporte-cartera">Reporte deuda</button>
            </div>
            <details class="page-actions-more">
                <summary class="btn">Mas acciones</summary>
                <div class="page-actions-panel">
                    <a class="btn" target="_blank" href="{{ route('ventas.cobranzas.reporte.pagos-deuda', array_filter(['q' => $q ?: null, 'estado' => $estado ?: null, 'tipo' => $tipo ?: null, 'situacion' => $situacion ?: null, 'fecha_venta_desde' => $fechaVentaDesde ?: null, 'fecha_venta_hasta' => $fechaVentaHasta ?: null, 'fecha_pago_desde' => $fechaPagoDesde ?: null, 'fecha_pago_hasta' => $fechaPagoHasta ?: null, 'vendedor_id' => $vendedorId ?: null, 'ruta_id' => $rutaId ?: null])) }}">Reporte pagos deuda</a>
                    <button type="button" class="btn" id="btn-open-export-xlsx">Exportar Excel</button>
                    <button type="button" class="btn" id="btn-open-export-pdf">Exportar PDF</button>
                </div>
            </details>
        </div>
    </div>

    <div class="grid grid-6 cobranza-summary-grid" style="margin-bottom:14px;">
        <div class="card summary-card">
            <span class="help">Clientes filtrados</span>
            <strong>{{ number_format((int) ($resumen['clientes'] ?? 0)) }}</strong>
        </div>
        <div class="card summary-card">
            <span class="help">Ventas a credito</span>
            <strong>{{ number_format((int) ($resumen['ventas_credito'] ?? 0)) }}</strong>
        </div>
        <div class="card summary-card">
            <span class="help">Total credito</span>
            <strong>Bs {{ number_format((float) ($resumen['monto_total'] ?? 0), 2) }}</strong>
        </div>
        <div class="card summary-card">
            <span class="help">Ventas pendientes</span>
            <strong>{{ number_format((int) ($resumen['ventas_pendientes'] ?? 0)) }}</strong>
            <div class="help">Todavia con saldo</div>
        </div>
        <div class="card summary-card">
            <span class="help">Ventas pagadas</span>
            <strong>{{ number_format((int) ($resumen['ventas_pagadas'] ?? 0)) }}</strong>
            <div class="help">Saldo en cero</div>
        </div>
        <div class="card summary-card">
            <span class="help">Total que deben</span>
            <strong>Bs {{ number_format((float) ($resumen['pendiente_total'] ?? 0), 2) }}</strong>
            <div class="help">Ventas: Bs {{ number_format((float) ($resumen['saldo_total'] ?? 0), 2) }}</div>
        </div>
        <div class="card summary-card">
            <span class="help">Deuda manual</span>
            <strong>Bs {{ number_format((float) ($resumen['deuda_manual_total'] ?? 0), 2) }}</strong>
            <div class="help">Cobrado: Bs {{ number_format((float) ($resumen['cobrado_total'] ?? 0), 2) }}</div>
        </div>
    </div>

    <div class="quick-filters">
        <a class="btn" href="{{ route('ventas.cobranzas.index', ['situacion' => 'por_cobrar']) }}">Por cobrar</a>
        <a class="btn" href="{{ route('ventas.cobranzas.index', ['situacion' => 'pagadas']) }}">Pagadas</a>
        <a class="btn" href="{{ route('ventas.cobranzas.index', ['fecha_pago_desde' => now()->toDateString(), 'fecha_pago_hasta' => now()->toDateString()]) }}">Cobros de hoy</a>
        <a class="btn" href="{{ route('ventas.cobranzas.index', ['fecha_venta_desde' => now()->startOfMonth()->toDateString(), 'fecha_venta_hasta' => now()->toDateString(), 'situacion' => 'por_cobrar']) }}">Pendientes del mes</a>
    </div>

    <form method="GET" class="searchbar cobranza-searchbar" id="cobranza-search-form" style="margin-bottom:12px;" autocomplete="off">
        <div class="cobranza-search-box">
            <input name="q" id="cobranza-search-input" value="{{ $q }}" placeholder="Buscar cliente, empresa o telefono">
            <div class="cobranza-search-suggestions" id="cobranza-search-suggestions"></div>
        </div>
        <select name="estado">
            <option value="">Todos los estados</option>
            <option value="borrador" @selected($estado === 'borrador')>Borrador</option>
            <option value="confirmada" @selected($estado === 'confirmada')>Confirmada</option>
            <option value="anulada" @selected($estado === 'anulada')>Anulada</option>
        </select>
        <label class="field">
            <span>Venta desde</span>
            <input type="date" name="fecha_venta_desde" value="{{ $fechaVentaDesde }}">
        </label>
        <label class="field">
            <span>Venta hasta</span>
            <input type="date" name="fecha_venta_hasta" value="{{ $fechaVentaHasta }}">
        </label>
        <label class="field">
            <span>Pago desde</span>
            <input type="date" name="fecha_pago_desde" value="{{ $fechaPagoDesde }}">
        </label>
        <label class="field">
            <span>Pago hasta</span>
            <input type="date" name="fecha_pago_hasta" value="{{ $fechaPagoHasta }}">
        </label>
        <select name="vendedor_id">
            <option value="">Todos los vendedores</option>
            @foreach($vendedores as $vendedor)
                <option value="{{ $vendedor->id }}" @selected($vendedorId === (int) $vendedor->id)>{{ $vendedor->display_name }}</option>
            @endforeach
        </select>
        <select name="ruta_id">
            <option value="">Todas las rutas</option>
            @foreach($rutas as $ruta)
                <option value="{{ $ruta->id }}" @selected($rutaId === (int) $ruta->id)>{{ $ruta->nombre }}</option>
            @endforeach
        </select>
        <select name="situacion">
            <option value="">Todas las situaciones</option>
            <option value="por_cobrar" @selected($situacion === 'por_cobrar')>Por cobrar</option>
            <option value="pagadas" @selected($situacion === 'pagadas')>Pagadas</option>
            <option value="anuladas" @selected($situacion === 'anuladas')>Anuladas</option>
        </select>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn" href="{{ route('ventas.cobranzas.index') }}">Limpiar</a>
    </form>

    <div class="card cobranza-guide" style="margin:0 0 12px;">
        <div class="cobranza-guide-grid">
            <div>
                <strong>Guia rapida</strong>
                <div class="help" style="margin-top:6px;">
                    Trabaja primero por cliente. Filtra, registra un cobro unico y abre el detalle por venta solo cuando necesites revisar pagos o aplicar un cobro puntual.
                </div>
            </div>
            <div class="cobranza-guide-steps">
                <div><span>1</span><strong>Filtra</strong><small>Cliente, fechas, vendedor o ruta.</small></div>
                <div><span>2</span><strong>Cobra</strong><small>Usa el cobro unico como opcion principal.</small></div>
                <div><span>3</span><strong>Revisa</strong><small>Abre historial o ventas solo si hace falta.</small></div>
            </div>
        </div>
    </div>

    @if(! $mostrarDetalleClientes)
        <div class="card cobranza-empty-state">
            <strong>Filtra un cliente o selecciona un rango de fechas para ver ventas a credito.</strong>
            <div class="help" style="margin-top:6px;">Puedes buscar por nombre, empresa o telefono, o dejar la busqueda vacia y usar fechas de venta o pago para ver todos los clientes del periodo.</div>
        </div>
    @else
        <div class="stack-14">
            @forelse($clientesCobranza as $clienteCobranza)
                <div class="card cobranza-card">
                    <div class="row-between" style="gap:14px;">
                        <div>
                            <div class="cobranza-headline">
                                <strong>{{ $clienteCobranza['cliente_nombre'] }}</strong>
                                <span class="badge {{ $clienteCobranza['pendiente_total'] > 0 ? 'badge-warn' : 'badge-ok' }}">
                                    {{ $clienteCobranza['pendiente_total'] > 0 ? 'Con saldo pendiente' : 'Solvente' }}
                                </span>
                            </div>
                            <div class="help">
                                @if($clienteCobranza['cliente_empresa'])
                                    Empresa: {{ $clienteCobranza['cliente_empresa'] }} |
                                @endif
                                Telefono: {{ $clienteCobranza['cliente_telefono'] ?: '-' }}
                                | Ruta: {{ $clienteCobranza['ruta_nombre'] ?: '-' }}
                            </div>
                        </div>
                        <div class="cobranza-totals">
                            <div><span>Ventas credito</span><strong>{{ number_format((int) $clienteCobranza['ventas_count']) }}</strong></div>
                            <div><span>Total credito</span><strong>Bs {{ number_format((float) $clienteCobranza['total_credito'], 2) }}</strong></div>
                            <div><span>Cobrado</span><strong>Bs {{ number_format((float) $clienteCobranza['total_cobrado'], 2) }}</strong></div>
                            <div><span>Debe ventas</span><strong>Bs {{ number_format((float) $clienteCobranza['total_debe'], 2) }}</strong></div>
                            <div><span>Deuda manual</span><strong>Bs {{ number_format((float) ($clienteCobranza['deuda_manual'] ?? 0), 2) }}</strong></div>
                            <div><span>Pendiente total</span><strong>Bs {{ number_format((float) ($clienteCobranza['pendiente_total'] ?? 0), 2) }}</strong></div>
                        </div>
                    </div>

                    <div class="cobranza-panel cobranza-panel-primary" style="margin-top:12px;">
                        <div class="row-between" style="gap:10px;">
                            <div>
                                <div class="panel-title">Cobro unico por cliente</div>
                                <div class="help">Esta es la opcion principal. Marca las ventas que entran en el cobro y el sistema distribuye el monto entre las seleccionadas.</div>
                            </div>
                            <span class="badge {{ $clienteCobranza['total_debe'] > 0 ? 'badge-warn' : 'badge-ok' }}">
                                {{ number_format((int) $clienteCobranza['ventas_count']) }} {{ \Illuminate\Support\Str::plural('venta', (int) $clienteCobranza['ventas_count']) }}
                            </span>
                        </div>
                        @if((float) $clienteCobranza['total_debe'] <= 0)
                            <div class="flash flash-success" style="margin:0;">Este cliente no tiene saldo pendiente en las ventas mostradas.</div>
                        @else
                            <form method="POST" action="{{ route('ventas.cobranzas.store-cliente', $clienteCobranza['cliente_id']) }}" class="stack-12">
                                @csrf
                                <details class="cobranza-fold" open>
                                    <summary>
                                        <div>
                                            <strong>Seleccionar ventas a cobrar</strong>
                                            <small>Abre este bloque para elegir y repartir el cobro.</small>
                                        </div>
                                        <span>Bs {{ number_format((float) $clienteCobranza['total_debe'], 2) }}</span>
                                    </summary>
                                    <div class="field">
                                        <div class="table-wrap" style="margin-top:8px;">
                                            <table>
                                                <thead>
                                                    <tr>
                                                        <th style="width:44px;"></th>
                                                        <th>Venta</th>
                                                        <th>Fecha</th>
                                                        <th>Total</th>
                                                        <th>Cobrado</th>
                                                        <th>Saldo</th>
                                                        <th>Monto a cobrar</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($clienteCobranza['ventas'] as $venta)
                                                        @php
                                                            $saldoVentaSeleccion = (float) ($venta->saldo ?? 0);
                                                        @endphp
                                                        <tr>
                                                            <td>
                                                                <input
                                                                    type="checkbox"
                                                                    name="venta_ids[]"
                                                                    value="{{ $venta->id }}"
                                                                    data-role="venta-select"
                                                                    data-saldo="{{ number_format($saldoVentaSeleccion, 2, '.', '') }}"
                                                                    @checked($saldoVentaSeleccion > 0)
                                                                >
                                                            </td>
                                                            <td>{{ $venta->numero }}</td>
                                                            <td>{{ optional($venta->fecha)->format('d/m/Y') }}</td>
                                                            <td>Bs {{ number_format((float) $venta->total, 2) }}</td>
                                                            <td>Bs {{ number_format((float) $venta->monto_pagado, 2) }}</td>
                                                            <td>Bs {{ number_format($saldoVentaSeleccion, 2) }}</td>
                                                            <td>
                                                                <input
                                                                    type="number"
                                                                    name="montos[{{ $venta->id }}]"
                                                                    min="0"
                                                                    step="0.01"
                                                                    value="{{ number_format($saldoVentaSeleccion, 2, '.', '') }}"
                                                                    max="{{ number_format($saldoVentaSeleccion, 2, '.', '') }}"
                                                                    data-role="venta-monto"
                                                                    data-saldo="{{ number_format($saldoVentaSeleccion, 2, '.', '') }}"
                                                                    style="min-width:120px;"
                                                                >
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="help" data-role="cliente-saldo-seleccionado">Saldo seleccionado: Bs {{ number_format((float) $clienteCobranza['total_debe'], 2) }}</div>
                                    </div>
                                </details>
                                <div class="grid grid-2">
                                    <label class="field">
                                        <span>Fecha *</span>
                                        <input type="date" name="fecha" value="{{ now()->toDateString() }}" required>
                                    </label>
                                    <label class="field">
                                        <span>Monto total a cobrar *</span>
                                        <input type="number" name="monto" min="0.01" step="0.01" value="{{ number_format((float) $clienteCobranza['total_debe'], 2, '.', '') }}" data-role="cliente-monto-cobro" readonly required>
                                    </label>
                                </div>
                                <div class="grid grid-2">
                                    <label class="field">
                                        <span>Metodo</span>
                                        <select name="metodo" data-role="metodo-cobro">
                                            <option value="">Seleccione</option>
                                            <option value="EFECTIVO">EFECTIVO</option>
                                            <option value="TRANSFERENCIA">TRANSFERENCIA</option>
                                            <option value="QR">QR</option>
                                            <option value="DEPOSITO">DEPOSITO</option>
                                        </select>
                                    </label>
                                    <label class="field" data-role="cuenta-cobro-wrap" style="display:none;">
                                        <span>Cuenta destino *</span>
                                        <div class="actions" style="align-items:center;">
                                            <select name="cuenta_cobro_id" data-role="cuenta-cobro-select">
                                                <option value="">Seleccione cuenta</option>
                                                @foreach($cuentasCobro as $cuentaCobro)
                                                    <option value="{{ $cuentaCobro->id }}">{{ $cuentaCobro->nombre }}{{ $cuentaCobro->detalle ? ' | ' . $cuentaCobro->detalle : '' }}</option>
                                                @endforeach
                                            </select>
                                            <button type="button" class="btn btn-open-cuenta-inline">+ Cuenta</button>
                                        </div>
                                    </label>
                                </div>
                                <div class="grid grid-2">
                                    <label class="field">
                                        <span>Accion rapida</span>
                                        <div class="actions">
                                            <button type="button" class="btn" data-role="cliente-fill-total">Llenar saldos</button>
                                            <button type="button" class="btn" data-role="cliente-fill-half">Mitad</button>
                                            <button type="button" class="btn" data-role="cliente-clear-montos">Limpiar</button>
                                        </div>
                                    </label>
                                </div>
                                <label class="field">
                                    <span>Observacion</span>
                                    <input type="text" name="observacion" placeholder="Ej. abono general del cliente">
                                </label>
                                <div class="actions">
                                    <button class="btn btn-primary" type="submit">Registrar cobro del cliente</button>
                                </div>
                            </form>
                        @endif
                    </div>

                    @php
                        $deudaManualCliente = (float) ($clienteCobranza['deuda_manual'] ?? 0);
                    @endphp
                    @if($deudaManualCliente > 0)
                        <div class="cobranza-panel cobranza-panel-soft" style="margin-top:12px;">
                            <div class="row-between" style="gap:10px;">
                                <div>
                                    <div class="panel-title">Cobrar deuda manual</div>
                                    <div class="help">Usa este bloque para registrar pagos que no vienen de una venta a credito.</div>
                                </div>
                                <span class="badge badge-danger">Bs {{ number_format($deudaManualCliente, 2) }}</span>
                            </div>
                            <form method="POST" action="{{ route('ventas.cobranzas.store-manual', $clienteCobranza['cliente_id']) }}" class="stack-12">
                                @csrf
                                <div class="grid grid-2">
                                    <label class="field">
                                        <span>Fecha *</span>
                                        <input type="date" name="fecha" value="{{ now()->toDateString() }}" required>
                                    </label>
                                    <label class="field">
                                        <span>Monto manual *</span>
                                        <input type="number" name="monto_manual" min="0.01" step="0.01" value="{{ number_format($deudaManualCliente, 2, '.', '') }}" max="{{ number_format($deudaManualCliente, 2, '.', '') }}" required>
                                    </label>
                                </div>
                                <div class="grid grid-2">
                                    <label class="field">
                                        <span>Metodo</span>
                                        <select name="metodo_manual" data-role="metodo-cobro">
                                            <option value="">Seleccione</option>
                                            <option value="EFECTIVO">EFECTIVO</option>
                                            <option value="TRANSFERENCIA">TRANSFERENCIA</option>
                                            <option value="QR">QR</option>
                                            <option value="DEPOSITO">DEPOSITO</option>
                                        </select>
                                    </label>
                                    <label class="field" data-role="cuenta-cobro-wrap" style="display:none;">
                                        <span>Cuenta destino *</span>
                                        <div class="actions" style="align-items:center;">
                                            <select name="cuenta_cobro_id_manual" data-role="cuenta-cobro-select">
                                                <option value="">Seleccione cuenta</option>
                                                @foreach($cuentasCobro as $cuentaCobro)
                                                    <option value="{{ $cuentaCobro->id }}">{{ $cuentaCobro->nombre }}{{ $cuentaCobro->detalle ? ' | ' . $cuentaCobro->detalle : '' }}</option>
                                                @endforeach
                                            </select>
                                            <button type="button" class="btn btn-open-cuenta-inline">+ Cuenta</button>
                                        </div>
                                    </label>
                                </div>
                                <label class="field">
                                    <span>Observacion</span>
                                    <input type="text" name="observacion_manual" placeholder="Ej. abono a deuda manual acumulada">
                                </label>
                                <div class="actions">
                                    <button class="btn btn-primary" type="submit">Registrar cobro manual</button>
                                </div>
                            </form>
                        </div>
                    @endif

                    <div class="stack-12 cobranza-body">
                        <details class="cobranza-fold">
                            <summary>
                                <div>
                                    <strong>Historial de pagos</strong>
                                    <small>{{ count($clienteCobranza['historial_pagos']) }} registros</small>
                                </div>
                                <span>Ver historial</span>
                            </summary>
                            <div class="cobranza-panel cobranza-panel-soft">
                                <div class="table-wrap">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Fecha</th>
                                                <th>Tipo</th>
                                                <th>Venta</th>
                                                <th>Monto</th>
                                                <th>Metodo</th>
                                                <th>Cuenta</th>
                                                <th>Observacion</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($clienteCobranza['historial_pagos'] as $pago)
                                                <tr>
                                                    <td>{{ $pago['fecha_label'] }}</td>
                                                    <td>{{ $pago['tipo'] ?? 'Venta' }}</td>
                                                    <td>{{ $pago['venta_numero'] ?: '-' }}</td>
                                                    <td>Bs {{ number_format((float) $pago['monto'], 2) }}</td>
                                                    <td>{{ $pago['metodo'] ?: '-' }}</td>
                                                    <td>{{ $pago['cuenta'] ?: '-' }}</td>
                                                    <td>{{ $pago['observacion'] ?: '-' }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="7">Sin pagos registrados para este cliente.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </details>

                        <details class="cobranza-fold">
                            <summary>
                                <div>
                                    <strong>Ventas a credito del cliente</strong>
                                    <small>{{ count($clienteCobranza['ventas']) }} ventas visibles</small>
                                </div>
                                <span>Ver detalle</span>
                            </summary>
                            <div class="stack-12">
                                @foreach($clienteCobranza['ventas'] as $venta)
                                    @php
                                        $saldo = (float) ($venta->saldo ?? 0);
                                        $cobrado = (float) ($venta->monto_pagado ?? 0);
                                        $estadoBadge = $venta->estado === 'confirmada'
                                            ? ($saldo > 0 ? 'badge-warn' : 'badge-ok')
                                            : ($venta->estado === 'anulada' ? 'badge-danger' : 'badge-off');
                                        $estadoTexto = $venta->estado === 'confirmada'
                                            ? ($saldo > 0 ? 'Pendiente' : 'Pagada')
                                            : ucfirst((string) $venta->estado);
                                    @endphp

                                    <details class="cobranza-sale-details">
                                        <summary>
                                            <div class="cobranza-sale-summary">
                                                <div>
                                                    <div class="cobranza-headline">
                                                        <strong>{{ $venta->numero }}</strong>
                                                        <span class="badge {{ $estadoBadge }}">{{ $estadoTexto }}</span>
                                                    </div>
                                                    <div class="help">
                                                        Fecha: {{ optional($venta->fecha)->format('d/m/Y') }}
                                                        | Vendedor: {{ $venta->vendedor?->display_name ?? $venta->vendedor?->name ?? '-' }}
                                                    </div>
                                                </div>
                                                <div class="cobranza-totals cobranza-totals-inline">
                                                    <div><span>Total</span><strong>Bs {{ number_format((float) $venta->total, 2) }}</strong></div>
                                                    <div><span>Cobrado</span><strong>Bs {{ number_format($cobrado, 2) }}</strong></div>
                                                    <div><span>Saldo</span><strong>Bs {{ number_format($saldo, 2) }}</strong></div>
                                                </div>
                                            </div>
                                        </summary>
                                        <div class="cobranza-sale-block">
                                            <div class="table-wrap">
                                                <table>
                                                    <thead>
                                                        <tr>
                                                            <th>Fecha</th>
                                                            <th>Monto</th>
                                                            <th>Metodo</th>
                                                            <th>Cuenta</th>
                                                            <th>Observacion</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse($venta->cobranzas as $cobranza)
                                                            <tr>
                                                                <td>{{ optional($cobranza->fecha)->format('d/m/Y') }}</td>
                                                                <td>Bs {{ number_format((float) $cobranza->monto, 2) }}</td>
                                                                <td>{{ $cobranza->metodo ?: '-' }}</td>
                                                                <td>{{ $cobranza->cuentaCobro?->nombre ?? '-' }}</td>
                                                                <td>{{ $cobranza->observacion ?: '-' }}</td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="5">Sin cobranzas registradas.</td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>

                                            <div class="cobranza-panel cobranza-panel-soft" style="margin-top:10px;">
                                                <div class="panel-title">Cobro puntual de esta venta</div>
                                                <div class="help">Usa este bloque solo cuando no quieras cobrar varias ventas del cliente al mismo tiempo.</div>
                                                @if($venta->estado !== 'confirmada')
                                                    <div class="flash flash-warning" style="margin:0;">La venta debe estar confirmada para registrar un cobro.</div>
                                                @elseif($saldo <= 0)
                                                    <div class="flash flash-success" style="margin:0;">Esta venta ya esta totalmente cobrada.</div>
                                                @else
                                                    <form method="POST" action="{{ route('ventas.cobranzas.store', $venta) }}" class="stack-12">
                                                        @csrf
                                                        <div class="grid grid-2">
                                                            <label class="field">
                                                                <span>Fecha *</span>
                                                                <input type="date" name="fecha" value="{{ now()->toDateString() }}" required>
                                                            </label>
                                                            <label class="field">
                                                                <span>Monto pagado por cliente *</span>
                                                                <input type="number" name="monto" min="0.01" step="0.01" value="{{ number_format($saldo, 2, '.', '') }}" required>
                                                            </label>
                                                        </div>
                                                        <div class="grid grid-2">
                                                            <label class="field">
                                                                <span>Metodo</span>
                                                                <select name="metodo" data-role="metodo-cobro">
                                                                    <option value="">Seleccione</option>
                                                                    <option value="EFECTIVO">EFECTIVO</option>
                                                                    <option value="TRANSFERENCIA">TRANSFERENCIA</option>
                                                                    <option value="QR">QR</option>
                                                                    <option value="DEPOSITO">DEPOSITO</option>
                                                                </select>
                                                            </label>
                                                            <label class="field" data-role="cuenta-cobro-wrap" style="display:none;">
                                                                <span>Cuenta destino *</span>
                                                                <div class="actions" style="align-items:center;">
                                                                    <select name="cuenta_cobro_id" data-role="cuenta-cobro-select">
                                                                        <option value="">Seleccione cuenta</option>
                                                                        @foreach($cuentasCobro as $cuentaCobro)
                                                                            <option value="{{ $cuentaCobro->id }}">{{ $cuentaCobro->nombre }}{{ $cuentaCobro->detalle ? ' | ' . $cuentaCobro->detalle : '' }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                    <button type="button" class="btn btn-open-cuenta-inline">+ Cuenta</button>
                                                                </div>
                                                                <div class="help">Usa cuenta destino solo para QR, transferencia o deposito.</div>
                                                            </label>
                                                        </div>
                                                        <div class="grid grid-2">
                                                            <label class="field">
                                                                <span>Accion rapida</span>
                                                                <div class="actions">
                                                                    <button type="button" class="btn btn-fill-saldo" data-saldo="{{ number_format($saldo, 2, '.', '') }}">Cobro total</button>
                                                                    <button type="button" class="btn btn-fill-half" data-saldo="{{ number_format($saldo, 2, '.', '') }}">50%</button>
                                                                </div>
                                                            </label>
                                                        </div>
                                                        <label class="field">
                                                            <span>Observacion</span>
                                                            <input type="text" name="observacion" placeholder="Ej. pago parcial, cliente cancelo saldo">
                                                        </label>
                                                        <div class="actions">
                                                            <button class="btn btn-primary" type="submit">Registrar cobranza puntual</button>
                                                            <a class="btn" href="{{ route('ventas.ventas.show', $venta) }}">Ver venta</a>
                                                        </div>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </details>
                                @endforeach
                            </div>
                        </details>
                    </div>
                </div>
            @empty
                <div class="help">No hay ventas a credito para el cliente filtrado.</div>
            @endforelse
        </div>
    @endif
</div>

<dialog id="modal-cuenta-cobro" class="mini-modal">
    <div class="mini-modal-box">
        <div class="mini-modal-head">
            <div>
                <h3>Nueva cuenta de cobro</h3>
                <div class="help">Agrega una cuenta cerrada para pagos por QR, transferencia o deposito.</div>
            </div>
        </div>
        <form method="POST" action="{{ route('ventas.cobranzas.cuentas.store') }}" class="stack-14">
            @csrf
            <div class="field">
                <label for="cuenta_cobro_nombre">Nombre *</label>
                <input id="cuenta_cobro_nombre" name="nombre" required placeholder="Ej. Banco Union - Cuenta Recaudadora">
            </div>
            <div class="field">
                <label for="cuenta_cobro_detalle">Detalle</label>
                <input id="cuenta_cobro_detalle" name="detalle" placeholder="Ej. 789654123 | Cuenta principal">
            </div>
            <div class="actions" style="justify-content:flex-end;">
                <button type="button" class="btn" id="btn-close-cuenta-cobro">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar cuenta</button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="modal-reporte-cartera" class="mini-modal">
    <div class="mini-modal-box">
        <div class="mini-modal-head">
            <div>
                <h3>Reporte de clientes con deuda</h3>
                <div class="help">Selecciona vendedor, ruta y los clientes que deseas imprimir.</div>
            </div>
        </div>
        <form method="GET" action="{{ route('ventas.cobranzas.reporte.cartera') }}" target="_blank" class="stack-14">
            <input type="hidden" name="q" value="{{ $q }}">
            <div class="grid grid-2">
                <div class="field">
                    <label>Vendedor</label>
                    <select name="vendedor_id" id="reporte-cartera-vendedor">
                        <option value="">Todos</option>
                        @foreach($vendedores as $vendedor)
                            <option value="{{ $vendedor->id }}" @selected($vendedorId === (int) $vendedor->id)>{{ $vendedor->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Ruta</label>
                    <select name="ruta_id" id="reporte-cartera-ruta">
                        <option value="">Todas</option>
                        @foreach($rutas as $ruta)
                            <option value="{{ $ruta->id }}" data-vendedor-id="{{ (int) ($ruta->vendedor_id ?? 0) }}" @selected($rutaId === (int) $ruta->id)>{{ $ruta->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="field">
                <label>Clientes con deuda</label>
                <div class="actions" style="margin-bottom:8px;">
                    <button type="button" class="btn" id="btn-select-all-cartera">Marcar todos</button>
                    <button type="button" class="btn" id="btn-clear-all-cartera">Limpiar</button>
                </div>
                <div class="table-wrap cartera-picker">
                    <table>
                        <thead>
                            <tr>
                                <th></th>
                                <th>Cliente</th>
                                <th>Ruta</th>
                                <th>Vendedor</th>
                                <th>Saldo</th>
                                <th>Fecha credito</th>
                            </tr>
                        </thead>
                        <tbody id="cartera-clientes-body">
                            @forelse($clientesReporte as $clienteReporte)
                                @php
                                    $vendedorNombre = trim((string) ($clienteReporte->vendedor_nombre_compuesto ?: $clienteReporte->vendedor_nombre_base ?: 'Sin vendedor'));
                                @endphp
                                <tr>
                                    <td>
                                        <input
                                            type="checkbox"
                                            name="cliente_ids[]"
                                            value="{{ (int) $clienteReporte->cliente_id }}"
                                            data-vendedor-id="{{ (int) ($clienteReporte->vendedor_id ?? 0) }}"
                                            data-ruta-id="{{ (int) ($clienteReporte->ruta_id ?? 0) }}"
                                        >
                                    </td>
                                    <td>
                                        {{ $clienteReporte->cliente_nombre }}
                                        <div class="help">{{ $clienteReporte->cliente_empresa ?: '-' }}</div>
                                    </td>
                                    <td>{{ $clienteReporte->ruta_nombre ?: 'Sin ruta' }}</td>
                                    <td>{{ $vendedorNombre }}</td>
                                    <td>Bs {{ number_format((float) $clienteReporte->saldo_total, 2) }}</td>
                                    <td>{{ $clienteReporte->fecha_credito ? \Illuminate\Support\Carbon::parse($clienteReporte->fecha_credito)->format('d/m/Y') : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">No hay clientes con deuda para imprimir.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="help">La fecha de credito corresponde al credito pendiente mas antiguo del cliente.</div>
            </div>
            <div class="actions" style="justify-content:flex-end;">
                <button type="button" class="btn" id="btn-close-reporte-cartera">Cancelar</button>
                <button type="submit" class="btn btn-primary">Abrir para imprimir</button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="modal-export-xlsx" class="mini-modal">
    <div class="mini-modal-box">
        <div class="mini-modal-head">
            <div>
                <h3>Exportar Excel</h3>
                <div class="help">Selecciona los datos de cobranzas que deseas exportar.</div>
            </div>
        </div>
        <form method="GET" action="{{ route('ventas.cobranzas.exportar.xlsx') }}" class="stack-14">
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="estado" value="{{ $estado }}">
            <input type="hidden" name="tipo" value="credito">
            <input type="hidden" name="situacion" value="{{ $situacion }}">
            <input type="hidden" name="fecha_venta_desde" value="{{ $fechaVentaDesde }}">
            <input type="hidden" name="fecha_venta_hasta" value="{{ $fechaVentaHasta }}">
            <input type="hidden" name="fecha_pago_desde" value="{{ $fechaPagoDesde }}">
            <input type="hidden" name="fecha_pago_hasta" value="{{ $fechaPagoHasta }}">
            <input type="hidden" name="vendedor_id" value="{{ $vendedorId }}">
            <input type="hidden" name="ruta_id" value="{{ $rutaId }}">
            <div class="grid grid-3">
                <label class="check-card"><input type="checkbox" name="columns[]" value="numero" checked><span>Numero</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="fecha" checked><span>Fecha</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="cliente" checked><span>Cliente</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="empresa" checked><span>Empresa</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="telefono"><span>Telefono</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="vendedor"><span>Vendedor</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="tipo" checked><span>Tipo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="estado" checked><span>Estado</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="total" checked><span>Total</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="monto_pagado" checked><span>Cobrado</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="saldo" checked><span>Saldo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="ultima_cobranza_fecha"><span>Ult. fecha cobro</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="ultima_cobranza_monto"><span>Ult. monto cobro</span></label>
            </div>
            <div class="actions" style="justify-content:flex-end;">
                <button type="button" class="btn" id="btn-close-export-xlsx">Cancelar</button>
                <button type="submit" class="btn btn-primary">Generar Excel</button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="modal-export-pdf" class="mini-modal">
    <div class="mini-modal-box">
        <div class="mini-modal-head">
            <div>
                <h3>Exportar PDF</h3>
                <div class="help">Selecciona los datos de cobranzas que deseas imprimir.</div>
            </div>
        </div>
        <form method="POST" action="{{ route('ventas.cobranzas.exportar.pdf') }}" target="_blank" class="stack-14">
            @csrf
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="estado" value="{{ $estado }}">
            <input type="hidden" name="tipo" value="credito">
            <input type="hidden" name="situacion" value="{{ $situacion }}">
            <input type="hidden" name="fecha_venta_desde" value="{{ $fechaVentaDesde }}">
            <input type="hidden" name="fecha_venta_hasta" value="{{ $fechaVentaHasta }}">
            <input type="hidden" name="fecha_pago_desde" value="{{ $fechaPagoDesde }}">
            <input type="hidden" name="fecha_pago_hasta" value="{{ $fechaPagoHasta }}">
            <input type="hidden" name="vendedor_id" value="{{ $vendedorId }}">
            <input type="hidden" name="ruta_id" value="{{ $rutaId }}">
            <div class="grid grid-3">
                <label class="check-card"><input type="checkbox" name="columns[]" value="numero" checked><span>Numero</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="fecha" checked><span>Fecha</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="cliente" checked><span>Cliente</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="empresa" checked><span>Empresa</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="telefono"><span>Telefono</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="vendedor"><span>Vendedor</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="tipo" checked><span>Tipo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="estado" checked><span>Estado</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="total" checked><span>Total</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="monto_pagado" checked><span>Cobrado</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="saldo" checked><span>Saldo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="ultima_cobranza_fecha"><span>Ult. fecha cobro</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="ultima_cobranza_monto"><span>Ult. monto cobro</span></label>
            </div>
            <div class="actions" style="justify-content:flex-end;">
                <button type="button" class="btn" id="btn-close-export-pdf">Cancelar</button>
                <button type="submit" class="btn btn-primary">Generar PDF</button>
            </div>
        </form>
    </div>
</dialog>

<style>
    .summary-card { padding: 14px; }
    .summary-card strong { display:block; margin-top:6px; font-size: 24px; }
    .page-actions-toolbar {
        display:flex;
        justify-content:space-between;
        align-items:flex-start;
        gap:16px;
        flex-wrap:wrap;
    }
    .page-actions-main {
        display:flex;
        gap:10px;
        flex-wrap:wrap;
        align-items:center;
    }
    .page-actions-more {
        position:relative;
    }
    .page-actions-more summary {
        list-style:none;
        cursor:pointer;
    }
    .page-actions-more summary::-webkit-details-marker {
        display:none;
    }
    .page-actions-panel {
        position:absolute;
        right:0;
        top:calc(100% + 8px);
        min-width:240px;
        padding:12px;
        border:1px solid var(--line);
        border-radius:14px;
        background:linear-gradient(180deg, var(--card-1), var(--card-2));
        box-shadow:var(--shadow);
        display:grid;
        gap:8px;
        z-index:20;
    }
    .cobranza-summary-grid {
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    }
    .cobranza-guide {
        padding: 14px 16px;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: linear-gradient(180deg, var(--card-1), var(--card-2));
    }
    .cobranza-guide-grid {
        display:grid;
        grid-template-columns: 1.4fr 1fr;
        gap:14px;
        align-items:start;
    }
    .cobranza-guide-steps {
        display:grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap:10px;
    }
    .cobranza-guide-steps > div,
    .cobranza-fold summary,
    .cobranza-sale-summary {
        border:1px solid var(--line);
        border-radius:12px;
        background: rgba(255,255,255,.03);
    }
    .cobranza-guide-steps > div {
        padding:10px 12px;
        display:grid;
        gap:4px;
    }
    .cobranza-guide-steps span {
        width:24px;
        height:24px;
        border-radius:999px;
        display:inline-grid;
        place-items:center;
        font-weight:800;
        background: rgba(255,255,255,.08);
    }
    .cobranza-guide-steps small {
        color: var(--muted);
        font-size: 12px;
    }
    .quick-filters {
        display:flex;
        gap:8px;
        flex-wrap:wrap;
        margin:0 0 12px;
    }
    .cobranza-card { padding: 14px; }
    .cobranza-empty-state {
        padding: 18px;
        border: 1px dashed var(--line);
    }
    .cobranza-headline { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
    .cobranza-totals {
        display:grid;
        grid-template-columns: repeat(2, minmax(130px, 1fr));
        gap:10px;
        min-width: 360px;
    }
    .cobranza-totals > div {
        border:1px solid var(--line);
        border-radius:12px;
        padding:10px 12px;
        background: rgba(255,255,255,.02);
        display:grid;
        gap:4px;
    }
    .cobranza-totals span { color: var(--muted); font-size: 12px; }
    .cobranza-totals strong { font-size: 18px; }
    .cobranza-totals-inline {
        min-width: 0;
        grid-template-columns: repeat(3, minmax(110px, 1fr));
    }
    .cobranza-body { margin-top: 12px; }
    .cobranza-panel {
        border:1px solid var(--line);
        border-radius:14px;
        padding:12px;
        background: rgba(255,255,255,.015);
        display:grid;
        gap:12px;
    }
    .cobranza-panel-primary {
        background: linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.015));
    }
    .cobranza-panel-soft {
        background: rgba(255,255,255,.02);
    }
    .cobranza-fold {
        border:1px solid var(--line);
        border-radius:14px;
        overflow:hidden;
        background: rgba(255,255,255,.015);
    }
    .cobranza-fold summary {
        list-style:none;
        cursor:pointer;
        padding:12px 14px;
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
        border:none;
        border-radius:0;
    }
    .cobranza-fold summary::-webkit-details-marker {
        display:none;
    }
    .cobranza-fold summary small {
        display:block;
        color: var(--muted);
        font-size:12px;
        margin-top:3px;
    }
    .cobranza-fold > :not(summary) {
        padding:12px;
    }
    .cobranza-sale-block {
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 12px;
        background: rgba(255,255,255,.02);
    }
    .cobranza-sale-details {
        border: 1px solid var(--line);
        border-radius: 14px;
        background: rgba(255,255,255,.015);
        overflow: hidden;
    }
    .cobranza-sale-details summary {
        list-style:none;
        cursor:pointer;
    }
    .cobranza-sale-details summary::-webkit-details-marker {
        display:none;
    }
    .cobranza-sale-summary {
        padding:12px;
        display:grid;
        gap:12px;
    }
    .cobranza-searchbar {
        align-items: start;
    }
    .cobranza-search-box {
        position: relative;
        min-width: 280px;
        flex: 1 1 320px;
    }
    .cobranza-search-box > input {
        width: 100%;
    }
    .cobranza-search-suggestions {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        z-index: 30;
        display: none;
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: 12px;
        box-shadow: 0 14px 32px rgba(0,0,0,.18);
        overflow: hidden;
    }
    .cobranza-search-suggestions button {
        width: 100%;
        border: 0;
        background: transparent;
        color: inherit;
        text-align: left;
        padding: 10px 12px;
        display: grid;
        gap: 4px;
        cursor: pointer;
    }
    .cobranza-search-suggestions button + button {
        border-top: 1px solid var(--line);
    }
    .cobranza-search-suggestions button:hover {
        background: rgba(255,255,255,.04);
    }
    .cobranza-search-suggestions strong {
        font-size: 13px;
    }
    .cobranza-search-suggestions span {
        font-size: 12px;
        color: var(--muted);
    }
    .cartera-picker {
        max-height: 320px;
        overflow: auto;
    }
    .panel-title { font-weight: 800; }
    @media (max-width: 960px) {
        .cobranza-summary-grid {
            grid-template-columns: 1fr;
        }
        .cobranza-guide-grid,
        .cobranza-guide-steps {
            grid-template-columns: 1fr;
        }
        .cobranza-totals {
            grid-template-columns: 1fr;
            min-width: 100%;
        }
        .cobranza-totals-inline {
            grid-template-columns: 1fr;
        }
    }
</style>

<script>
(() => {
    const modalPdf = document.getElementById('modal-export-pdf');
    const openPdf = document.getElementById('btn-open-export-pdf');
    const closePdf = document.getElementById('btn-close-export-pdf');
    openPdf?.addEventListener('click', () => modalPdf?.showModal?.());
    closePdf?.addEventListener('click', () => modalPdf?.close?.());

    const modalXlsx = document.getElementById('modal-export-xlsx');
    const openXlsx = document.getElementById('btn-open-export-xlsx');
    const closeXlsx = document.getElementById('btn-close-export-xlsx');
    openXlsx?.addEventListener('click', () => modalXlsx?.showModal?.());
    closeXlsx?.addEventListener('click', () => modalXlsx?.close?.());

    const modalCuenta = document.getElementById('modal-cuenta-cobro');
    const openCuenta = document.getElementById('btn-open-cuenta-cobro');
    const closeCuenta = document.getElementById('btn-close-cuenta-cobro');
    openCuenta?.addEventListener('click', () => modalCuenta?.showModal?.());
    closeCuenta?.addEventListener('click', () => modalCuenta?.close?.());
    document.querySelectorAll('.btn-open-cuenta-inline').forEach((btn) => {
        btn.addEventListener('click', () => modalCuenta?.showModal?.());
    });

    const modalReporte = document.getElementById('modal-reporte-cartera');
    const openReporte = document.getElementById('btn-open-reporte-cartera');
    const closeReporte = document.getElementById('btn-close-reporte-cartera');
    const reporteVendedor = document.getElementById('reporte-cartera-vendedor');
    const reporteRuta = document.getElementById('reporte-cartera-ruta');
    const carteraBody = document.getElementById('cartera-clientes-body');
    const btnSelectAllCartera = document.getElementById('btn-select-all-cartera');
    const btnClearAllCartera = document.getElementById('btn-clear-all-cartera');

    function syncCarteraRows() {
        if (!carteraBody) return;
        const vendedorId = Number(reporteVendedor?.value || 0);
        const rutaId = Number(reporteRuta?.value || 0);

        carteraBody.querySelectorAll('tr').forEach((row) => {
            const checkbox = row.querySelector('input[type="checkbox"]');
            if (!checkbox) return;
            const rowVendedorId = Number(checkbox.dataset.vendedorId || 0);
            const rowRutaId = Number(checkbox.dataset.rutaId || 0);
            const visible = (!vendedorId || vendedorId === rowVendedorId) && (!rutaId || rutaId === rowRutaId);
            row.style.display = visible ? '' : 'none';
            if (!visible) {
                checkbox.checked = false;
            }
        });
    }

    openReporte?.addEventListener('click', () => {
        modalReporte?.showModal?.();
        syncCarteraRows();
    });
    closeReporte?.addEventListener('click', () => modalReporte?.close?.());
    reporteVendedor?.addEventListener('change', syncCarteraRows);
    reporteRuta?.addEventListener('change', syncCarteraRows);
    btnSelectAllCartera?.addEventListener('click', () => {
        carteraBody?.querySelectorAll('tr').forEach((row) => {
            if (row.style.display === 'none') return;
            const checkbox = row.querySelector('input[type="checkbox"]');
            if (checkbox) checkbox.checked = true;
        });
    });
    btnClearAllCartera?.addEventListener('click', () => {
        carteraBody?.querySelectorAll('input[type="checkbox"]').forEach((checkbox) => {
            checkbox.checked = false;
        });
    });

    document.querySelectorAll('.btn-fill-saldo').forEach((btn) => {
        btn.addEventListener('click', () => {
            const form = btn.closest('form');
            const input = form?.querySelector('input[name="monto"]');
            if (input) input.value = btn.dataset.saldo || '0.00';
        });
    });

    document.querySelectorAll('.btn-fill-half').forEach((btn) => {
        btn.addEventListener('click', () => {
            const form = btn.closest('form');
            const input = form?.querySelector('input[name="monto"]');
            const saldo = Number(btn.dataset.saldo || 0);
            if (input) input.value = (saldo / 2).toFixed(2);
        });
    });

    function obtenerFilasCobroCliente(form) {
        return Array.from(form?.querySelectorAll('[data-role="venta-select"]') || []).map((checkbox) => ({
            checkbox,
            montoInput: form.querySelector(`input[name="montos[${checkbox.value}]"]`),
        }));
    }

    function calcularTotalCobroCliente(form) {
        let total = 0;
        obtenerFilasCobroCliente(form).forEach(({ checkbox, montoInput }) => {
            if (!checkbox.checked || !montoInput) return;
            total += Number(montoInput.value || 0);
        });
        return total;
    }

    function syncCobroCliente(form) {
        if (!form) return;
        const total = calcularTotalCobroCliente(form);
        const help = form.querySelector('[data-role="cliente-saldo-seleccionado"]');
        const input = form.querySelector('[data-role="cliente-monto-cobro"]');

        if (help) {
            help.textContent = `Saldo seleccionado: Bs ${total.toFixed(2)}`;
        }

        if (input) {
            input.value = total > 0 ? total.toFixed(2) : '';
        }
    }

    document.querySelectorAll('form').forEach((form) => {
        if (!form.querySelector('[data-role="venta-select"]')) return;

        obtenerFilasCobroCliente(form).forEach(({ checkbox, montoInput }) => {
            const syncFila = () => {
                if (!montoInput) return;
                montoInput.disabled = !checkbox.checked;
                if (!checkbox.checked) {
                    montoInput.value = '0.00';
                } else if (Number(montoInput.value || 0) <= 0) {
                    montoInput.value = Number(montoInput.dataset.saldo || 0).toFixed(2);
                }
                syncCobroCliente(form);
            };

            checkbox.addEventListener('change', syncFila);

            montoInput?.addEventListener('input', () => {
                const max = Number(montoInput.dataset.saldo || 0);
                const value = Number(montoInput.value || 0);
                if (value < 0) {
                    montoInput.value = '0.00';
                } else if (value > max) {
                    montoInput.value = max.toFixed(2);
                }
                if (Number(montoInput.value || 0) > 0 && !checkbox.checked) {
                    checkbox.checked = true;
                }
                syncCobroCliente(form);
            });

            syncFila();
        });

        form.querySelector('[data-role="cliente-fill-total"]')?.addEventListener('click', () => {
            obtenerFilasCobroCliente(form).forEach(({ checkbox, montoInput }) => {
                if (!montoInput) return;
                checkbox.checked = true;
                montoInput.disabled = false;
                montoInput.value = Number(montoInput.dataset.saldo || 0).toFixed(2);
            });
            syncCobroCliente(form);
        });

        form.querySelector('[data-role="cliente-fill-half"]')?.addEventListener('click', () => {
            obtenerFilasCobroCliente(form).forEach(({ checkbox, montoInput }) => {
                if (!montoInput) return;
                checkbox.checked = true;
                montoInput.disabled = false;
                montoInput.value = (Number(montoInput.dataset.saldo || 0) / 2).toFixed(2);
            });
            syncCobroCliente(form);
        });

        form.querySelector('[data-role="cliente-clear-montos"]')?.addEventListener('click', () => {
            obtenerFilasCobroCliente(form).forEach(({ checkbox, montoInput }) => {
                checkbox.checked = false;
                if (!montoInput) return;
                montoInput.disabled = true;
                montoInput.value = '0.00';
            });
            syncCobroCliente(form);
        });

        syncCobroCliente(form);
    });

    document.querySelectorAll('form').forEach((form) => {
        const metodo = form.querySelector('[data-role="metodo-cobro"]');
        const cuentaWrap = form.querySelector('[data-role="cuenta-cobro-wrap"]');
        const cuentaSelect = form.querySelector('[data-role="cuenta-cobro-select"]');
        if (!metodo || !cuentaWrap || !cuentaSelect) return;

        const syncCuenta = () => {
            const metodoValue = (metodo.value || '').toUpperCase();
            const requiereCuenta = ['QR', 'TRANSFERENCIA', 'DEPOSITO'].includes(metodoValue);
            cuentaWrap.style.display = requiereCuenta ? '' : 'none';
            cuentaSelect.required = requiereCuenta;
            if (!requiereCuenta) {
                cuentaSelect.value = '';
            }
        };

        metodo.addEventListener('change', syncCuenta);
        syncCuenta();
    });

    const searchInput = document.getElementById('cobranza-search-input');
    const searchBox = document.getElementById('cobranza-search-suggestions');
    const searchForm = document.getElementById('cobranza-search-form');
    let searchTimer = null;

    async function loadSearchSuggestions(query) {
        if (!query || !searchBox) {
            if (searchBox) {
                searchBox.style.display = 'none';
                searchBox.innerHTML = '';
            }
            return;
        }

        const url = `{{ route('ventas.cobranzas.sugerencias') }}?q=${encodeURIComponent(query)}`;
        const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await response.json();

        if (!Array.isArray(data) || data.length === 0) {
            searchBox.style.display = 'none';
            searchBox.innerHTML = '';
            return;
        }

        searchBox.innerHTML = data.map((item) => {
            const parts = [
                item.empresa || '',
                item.telefono || '',
            ].filter(Boolean);

            return `<button type="button" data-value="${item.cliente || ''}">
                <strong>${item.cliente || '-'}</strong>
                <span>${parts.join(' | ')}</span>
            </button>`;
        }).join('');
        searchBox.style.display = 'block';

        searchBox.querySelectorAll('button').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (searchInput) {
                    searchInput.value = btn.dataset.value || '';
                }
                searchBox.style.display = 'none';
                searchForm?.submit();
            });
        });
    }

    searchInput?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        const value = searchInput.value.trim();
        searchTimer = setTimeout(() => loadSearchSuggestions(value), 180);
    });

    document.addEventListener('click', (e) => {
        if (searchBox && !searchBox.contains(e.target) && e.target !== searchInput) {
            searchBox.style.display = 'none';
        }
    });
})();
</script>
@endsection
