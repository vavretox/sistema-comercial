@extends('layouts.app')

@section('content')
<style>
    @media (max-width: 768px) {
        .ventas-index-summary .card,
        .ventas-alert-card {
            padding: 14px !important;
        }
        .ventas-index-summary .card > div:last-child,
        .ventas-alert-card strong {
            font-size: 24px !important;
        }
        .ventas-index-table table {
            min-width: 860px;
        }
    }
    .ventas-index-alerts {
        display:grid;
        grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));
        gap:12px;
        margin:0 0 14px;
    }
    .ventas-alert-card {
        padding:16px;
        border:1px solid var(--line);
        border-radius:16px;
        background:linear-gradient(180deg, var(--card-1), var(--card-2));
    }
    .ventas-alert-card strong {
        display:block;
        font-size:28px;
        font-weight:800;
        margin-top:6px;
    }
    .ventas-estado {
        display:inline-flex;
        align-items:center;
        gap:8px;
        padding:6px 10px;
        border-radius:999px;
        font-weight:700;
    }
    .ventas-estado-dot {
        width:9px;
        height:9px;
        border-radius:999px;
        background:currentColor;
        opacity:.85;
    }
    .quick-filters {
        display:flex;
        gap:8px;
        flex-wrap:wrap;
        margin:0 0 12px;
    }
</style>
<div class="card">
    <div class="page-header">
        <div>
            <h1>Ventas</h1>
            <div class="page-subtitle">Filtra por rango de fechas y vendedor</div>
        </div>
        <div class="actions">
            <a
                class="btn{{ $rangoCompleto ? '' : ' btn-disabled' }}"
                target="_blank"
                href="{{ $rangoCompleto ? route('ventas.ventas.notas.masivas', array_filter(['q' => $q ?: null, 'fecha_desde' => $fechaDesde ?: null, 'fecha_hasta' => $fechaHasta ?: null, 'vendedor_id' => $vendedorId ?: null])) : '#' }}"
                @if(! $rangoCompleto) style="pointer-events:none; opacity:.6;" title="Selecciona fecha desde y hasta para imprimir notas." @endif
            >Imprimir notas del filtro</a>
            <a class="btn btn-primary" href="{{ route('ventas.ventas.create') }}">+ Nueva venta</a>
        </div>
    </div>

    <div class="quick-filters">
        <a class="btn" href="{{ route('ventas.ventas.index', ['fecha_desde' => now()->toDateString(), 'fecha_hasta' => now()->toDateString(), 'vendedor_id' => $vendedorId ?: null]) }}">Hoy</a>
        <a class="btn" href="{{ route('ventas.ventas.index', ['fecha_desde' => now()->subDay()->toDateString(), 'fecha_hasta' => now()->subDay()->toDateString(), 'vendedor_id' => $vendedorId ?: null]) }}">Ayer</a>
        <a class="btn" href="{{ route('ventas.ventas.index', ['fecha_desde' => now()->subDays(6)->toDateString(), 'fecha_hasta' => now()->toDateString(), 'vendedor_id' => $vendedorId ?: null]) }}">Ultimos 7 dias</a>
        <a class="btn" href="{{ route('ventas.ventas.index', ['fecha_desde' => now()->startOfMonth()->toDateString(), 'fecha_hasta' => now()->toDateString(), 'vendedor_id' => $vendedorId ?: null]) }}">Mes actual</a>
    </div>

    <form method="GET" class="searchbar" style="margin:12px 0">
        <input name="q" value="{{ $q }}" placeholder="Nro o cliente">

        <div class="field">
            <label for="fecha_desde">Desde</label>
            <input id="fecha_desde" type="date" name="fecha_desde" value="{{ $fechaDesde }}">
        </div>

        <div class="field">
            <label for="fecha_hasta">Hasta</label>
            <input id="fecha_hasta" type="date" name="fecha_hasta" value="{{ $fechaHasta }}">
        </div>

        <select name="vendedor_id">
            <option value="">Todos los vendedores</option>
            @foreach($vendedores as $vendedor)
                <option value="{{ $vendedor->id }}" @selected($vendedorId === (int) $vendedor->id)>{{ $vendedor->display_name ?? $vendedor->name }}</option>
            @endforeach
        </select>

        <button class="btn" type="submit">Filtrar</button>
        <a class="btn" href="{{ route('ventas.ventas.index') }}">Limpiar</a>
    </form>

    @if(! $rangoCompleto)
        <div class="card" style="margin-bottom:14px; border:1px dashed #c7d2fe;">
            <div class="help">Selecciona <strong>fecha desde</strong> y <strong>fecha hasta</strong>, luego presiona <strong>Filtrar</strong> para mostrar la informacion.</div>
        </div>
    @endif

    <div class="grid grid-4 ventas-index-summary" style="margin:0 0 14px;">
        <div class="card" style="padding:16px;">
            <div class="page-subtitle">Total de ventas</div>
            <div style="font-size:28px; font-weight:800; margin-top:6px;">{{ number_format((int) ($resumen['ventas_total'] ?? 0), 0, ',', '.') }}</div>
        </div>
        <div class="card" style="padding:16px;">
            <div class="page-subtitle">Total ventas al contado</div>
            <div style="font-size:28px; font-weight:800; margin-top:6px;">Bs {{ number_format((float) ($resumen['contado_total'] ?? 0), 2, ',', '.') }}</div>
            <div class="help" style="margin-top:6px;">{{ number_format((int) ($resumen['contado_cantidad'] ?? 0), 0, ',', '.') }} ventas</div>
        </div>
        <div class="card" style="padding:16px;">
            <div class="page-subtitle">Total ventas al credito</div>
            <div style="font-size:28px; font-weight:800; margin-top:6px;">Bs {{ number_format((float) ($resumen['credito_total'] ?? 0), 2, ',', '.') }}</div>
            <div class="help" style="margin-top:6px;">{{ number_format((int) ($resumen['credito_cantidad'] ?? 0), 0, ',', '.') }} ventas</div>
        </div>
        <div class="card" style="padding:16px;">
            <div class="page-subtitle">Total general</div>
            <div style="font-size:28px; font-weight:800; margin-top:6px;">Bs {{ number_format((float) ($resumen['total_general'] ?? 0), 2, ',', '.') }}</div>
        </div>
    </div>

    <div class="ventas-index-alerts">
        <div class="ventas-alert-card">
            <div class="help">Ventas en borrador</div>
            <strong>{{ number_format((int) ($resumen['borrador_cantidad'] ?? 0), 0, ',', '.') }}</strong>
            <div class="help">Todavia editables y eliminables</div>
        </div>
        <div class="ventas-alert-card">
            <div class="help">Ventas confirmadas</div>
            <strong>{{ number_format((int) ($resumen['confirmada_cantidad'] ?? 0), 0, ',', '.') }}</strong>
            <div class="help">Ya impactaron stock y contabilidad</div>
        </div>
        <div class="ventas-alert-card">
            <div class="help">Ventas anuladas</div>
            <strong>{{ number_format((int) ($resumen['anulada_cantidad'] ?? 0), 0, ',', '.') }}</strong>
            <div class="help">Fuera del flujo operativo</div>
        </div>
    </div>

    <div class="table-wrap ventas-index-table">
        <table>
            <thead>
                <tr>
                    <th>Numero</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Vendedor</th>
                    <th>Ruta</th>
                    <th>Almacen</th>
                    <th>Tipo</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ventas as $venta)
                    @php
                        $estadoUi = match ($venta->estado) {
                            'confirmada' => ['class' => 'badge-ok', 'text' => 'Confirmada', 'note' => 'Impacto aplicado'],
                            'anulada' => ['class' => 'badge-danger', 'text' => 'Anulada', 'note' => 'Venta cerrada'],
                            default => ['class' => 'badge-warn', 'text' => 'Borrador', 'note' => 'Pendiente por confirmar'],
                        };
                    @endphp
                    <tr>
                        <td>{{ $venta->numero }}</td>
                        <td>{{ optional($venta->fecha)->format('Y-m-d') }}</td>
                        <td>{{ $venta->cliente->nombre ?? '-' }}</td>
                        <td>{{ $venta->vendedor?->display_name ?? $venta->vendedor?->name ?? '-' }}</td>
                        <td>{{ $venta->cliente?->rutaVenta?->nombre ?? $venta->cliente?->ruta_codigo ?? '-' }}</td>
                        <td>{{ $venta->almacen->nombre ?? '-' }}</td>
                        <td>{{ ucfirst($venta->tipo) }}</td>
                        <td>{{ number_format((float) $venta->total, 2) }}</td>
                        <td>
                            <div class="ventas-estado badge {{ $estadoUi['class'] }}">
                                <span class="ventas-estado-dot"></span>
                                <span>{{ $estadoUi['text'] }}</span>
                            </div>
                            <div class="help" style="margin-top:4px;">{{ $estadoUi['note'] }}</div>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="btn" href="{{ route('ventas.ventas.show', $venta) }}">Ver</a>
                                @if($venta->estado !== 'anulada')
                                    <a class="btn" target="_blank" href="{{ route('ventas.ventas.nota', $venta) }}">Nota</a>
                                    <a class="btn" href="{{ route('ventas.ventas.edit', $venta) }}">Editar</a>
                                @endif
                                @if($venta->estado === 'borrador')
                                    <form method="POST" action="{{ route('ventas.ventas.destroy', $venta) }}" onsubmit="return confirm('¿Eliminar venta borrador?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger" type="submit">Eliminar</button>
                                    </form>
                                @elseif($venta->estado === 'confirmada')
                                    <form method="POST" action="{{ route('ventas.ventas.anular', $venta) }}" onsubmit="return confirm('¿Anular venta confirmada? Esto revertira stock y contabilidad.');">
                                        @csrf
                                        <button class="btn btn-danger" type="submit">Anular</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10">Sin ventas</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:12px">{{ $ventas->links() }}</div>
</div>
@endsection
