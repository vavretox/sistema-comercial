@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Planificacion de Ruta</h1>
            <div class="page-subtitle">Asignacion centralizada de visitas por ruta y vendedor.</div>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('ventas.rutas.index') }}">Ver rutas</a>
        </div>
    </div>

    <form method="GET" class="searchbar" style="margin-bottom:12px;">
        <input type="date" name="fecha" value="{{ $fecha }}">
        <select name="ruta_id" id="filter-ruta-id">
            <option value="">Todas las rutas</option>
            @foreach($rutas as $ruta)
                <option value="{{ $ruta->id }}" @selected($rutaId === (int) $ruta->id)>{{ $ruta->codigo }} - {{ $ruta->nombre }}</option>
            @endforeach
        </select>
        <select name="vendedor_id">
            <option value="">Todos los vendedores</option>
            @foreach($vendedores as $vendedor)
                <option value="{{ $vendedor->id }}" @selected($vendedorId === (int) $vendedor->id)>{{ $vendedor->display_name ?? $vendedor->name }}</option>
            @endforeach
        </select>
        <select name="estado">
            <option value="">Todos los estados</option>
            @foreach($estadosDisponibles as $estadoItem)
                <option value="{{ $estadoItem }}" @selected($estado === $estadoItem)>{{ $labelsEstados[$estadoItem] ?? strtoupper($estadoItem) }}</option>
            @endforeach
        </select>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn" href="{{ route('ventas.ruta-planificacion.index') }}">Limpiar</a>
    </form>

    <div class="grid" style="margin-bottom:12px; grid-template-columns:repeat(6, minmax(0, 1fr));">
        <div class="field"><label>Total</label><input value="{{ $resumen['total'] }}" readonly></div>
        <div class="field"><label>Pendientes</label><input value="{{ $resumen['pendiente'] }}" readonly></div>
        <div class="field"><label>En progreso</label><input value="{{ $resumen['en_progreso'] }}" readonly></div>
        <div class="field"><label>Realizadas</label><input value="{{ $resumen['realizada'] }}" readonly></div>
        <div class="field"><label>No realizadas</label><input value="{{ $resumen['no_realizada'] }}" readonly></div>
        <div class="field"><label>Omitidas</label><input value="{{ $resumen['omitida'] }}" readonly></div>
    </div>

    <div class="card" style="margin-bottom:12px;">
        <div class="page-header">
            <div>
                <h2 style="margin:0;">Vista semanal</h2>
                <div class="page-subtitle">Semana del {{ $weekStart->format('d/m/Y') }} al {{ $weekEnd->format('d/m/Y') }}.</div>
            </div>
        </div>

        <div class="grid grid-4">
            @foreach($weekDays as $day)
                @php($dayKey = $day->format('Y-m-d'))
                @php($items = $programacionesSemana->get($dayKey, collect()))
                <div class="card" style="padding:12px;">
                    <div style="font-weight:800;">{{ ucfirst($day->locale('es')->translatedFormat('l')) }}</div>
                    <div class="help">{{ $day->format('d/m/Y') }}</div>
                    <div style="margin:8px 0 10px;"><span class="badge badge-off">{{ $items->count() }} visita(s)</span></div>
                    <div class="stack-12">
                        @forelse($items->take(6) as $item)
                            <div style="border:1px solid var(--line); border-radius:12px; padding:10px;">
                                <div style="font-weight:700;">{{ $item->cliente?->nombre ?? '-' }}</div>
                                <div class="help">{{ $item->rutaVenta?->codigo ?? '-' }} | {{ $item->hora_estimada ?: 'Sin hora' }} | Orden {{ (int) $item->orden }}</div>
                                <div class="help">{{ $labelsEstados[$item->estado] ?? strtoupper((string) $item->estado) }}</div>
                            </div>
                        @empty
                            <div class="help">Sin visitas</div>
                        @endforelse
                        @if($items->count() > 6)
                            <div class="help">+ {{ $items->count() - 6 }} mas</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card" style="margin-bottom:12px;">
        <div class="page-header">
            <div>
                <h2 style="margin:0;">Nueva asignacion</h2>
                <div class="page-subtitle">Programa clientes de una ruta y el vendedor quedara asociado automaticamente.</div>
            </div>
        </div>

        <form method="POST" action="{{ route('ventas.ruta-planificacion.store') }}" class="stack-14">
            @csrf
            <input type="hidden" name="redirect_fecha" value="{{ $fecha }}">
            <input type="hidden" name="redirect_ruta_id" value="{{ $rutaId }}">
            <input type="hidden" name="redirect_vendedor_id" value="{{ $vendedorId }}">
            <input type="hidden" name="redirect_estado" value="{{ $estado }}">
            <div class="grid grid-3">
                <div class="field">
                    <label>Ruta *</label>
                    <select name="ruta_venta_id" id="planner-ruta-id" required>
                        <option value="">Seleccione</option>
                        @foreach($rutas as $ruta)
                            <option value="{{ $ruta->id }}" data-vendedor="{{ $ruta->vendedor?->display_name ?? $ruta->vendedor?->name ?? 'Sin vendedor' }}" @selected($rutaId === (int) $ruta->id)>
                                {{ $ruta->codigo }} - {{ $ruta->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Vendedor</label>
                    <input id="planner-vendedor" value="{{ optional($rutas->firstWhere('id', $rutaId))->vendedor?->display_name ?? optional($rutas->firstWhere('id', $rutaId))->vendedor?->name ?? 'Seleccione una ruta' }}" readonly>
                </div>
                <div class="field">
                    <label>Cliente *</label>
                    <select name="cliente_id" id="planner-cliente-id" required>
                        <option value="">Seleccione</option>
                        @foreach($clientes as $cliente)
                            <option value="{{ $cliente->id }}" data-ruta-id="{{ $cliente->ruta_venta_id }}">
                                {{ $cliente->nombre }} @if($cliente->company_name)| {{ $cliente->company_name }} @endif
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-3">
                <div class="field">
                    <label>Fecha *</label>
                    <input type="date" name="programado_para" value="{{ $fecha }}" required>
                </div>
                <div class="field">
                    <label>Hora estimada</label>
                    <input type="time" name="hora_estimada">
                </div>
                <div class="field">
                    <label>Orden</label>
                    <input type="number" name="orden" min="0" value="0">
                </div>
            </div>
            <div class="field">
                <label>Notas</label>
                <input name="notas" placeholder="Ej. cliente prioritario, visitar antes del mediodia">
            </div>
            <div class="actions">
                <button class="btn btn-primary" type="submit">Asignar visita</button>
            </div>
        </form>
    </div>

    <div class="card" style="margin-bottom:12px;">
        <div class="page-header">
            <div>
                <h2 style="margin:0;">Copiar planificacion</h2>
                <div class="page-subtitle">Duplica un dia completo o una semana completa hacia otra fecha.</div>
            </div>
        </div>

        <form method="POST" action="{{ route('ventas.ruta-planificacion.copy') }}" class="stack-14">
            @csrf
            <input type="hidden" name="redirect_fecha" value="{{ $fecha }}">
            <input type="hidden" name="redirect_estado" value="{{ $estado }}">
            <div class="grid grid-3">
                <div class="field">
                    <label>Modo *</label>
                    <select name="modo" required>
                        <option value="dia">Copiar dia</option>
                        <option value="semana">Copiar semana</option>
                    </select>
                </div>
                <div class="field">
                    <label>Origen *</label>
                    <input type="date" name="origen_fecha" value="{{ $fecha }}" required>
                </div>
                <div class="field">
                    <label>Destino *</label>
                    <input type="date" name="destino_fecha" value="{{ $fecha }}" required>
                </div>
            </div>
            <div class="grid grid-2">
                <div class="field">
                    <label>Ruta</label>
                    <select name="ruta_id">
                        <option value="">Todas las rutas filtradas</option>
                        @foreach($rutas as $ruta)
                            <option value="{{ $ruta->id }}" @selected($rutaId === (int) $ruta->id)>{{ $ruta->codigo }} - {{ $ruta->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Vendedor</label>
                    <select name="vendedor_id">
                        <option value="">Todos los vendedores filtrados</option>
                        @foreach($vendedores as $vendedor)
                            <option value="{{ $vendedor->id }}" @selected($vendedorId === (int) $vendedor->id)>{{ $vendedor->display_name ?? $vendedor->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="actions">
                <button class="btn btn-primary" type="submit">Copiar planificacion</button>
            </div>
        </form>
    </div>

    <div class="card" style="margin-bottom:12px;">
        <div class="page-header">
            <div>
                <h2 style="margin:0;">Asignacion masiva</h2>
                <div class="page-subtitle">Programa varios clientes de una misma ruta en una sola accion.</div>
            </div>
        </div>

        <form method="POST" action="{{ route('ventas.ruta-planificacion.store-bulk') }}" class="stack-14">
            @csrf
            <input type="hidden" name="redirect_fecha" value="{{ $fecha }}">
            <input type="hidden" name="redirect_ruta_id" value="{{ $rutaId }}">
            <input type="hidden" name="redirect_vendedor_id" value="{{ $vendedorId }}">
            <input type="hidden" name="redirect_estado" value="{{ $estado }}">
            <div class="grid grid-3">
                <div class="field">
                    <label>Ruta *</label>
                    <select name="ruta_venta_id" id="bulk-ruta-id" required>
                        <option value="">Seleccione</option>
                        @foreach($rutas as $ruta)
                            <option value="{{ $ruta->id }}" data-vendedor="{{ $ruta->vendedor?->display_name ?? $ruta->vendedor?->name ?? 'Sin vendedor' }}" @selected($rutaId === (int) $ruta->id)>
                                {{ $ruta->codigo }} - {{ $ruta->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Vendedor</label>
                    <input id="bulk-vendedor" value="{{ optional($rutas->firstWhere('id', $rutaId))->vendedor?->display_name ?? optional($rutas->firstWhere('id', $rutaId))->vendedor?->name ?? 'Seleccione una ruta' }}" readonly>
                </div>
                <div class="field">
                    <label>Fecha *</label>
                    <input type="date" name="programado_para" value="{{ $fecha }}" required>
                </div>
            </div>
            <div class="grid grid-3">
                <div class="field">
                    <label>Hora base</label>
                    <input type="time" name="hora_estimada">
                </div>
                <div class="field">
                    <label>Orden inicial</label>
                    <input type="number" name="orden_inicial" min="0" value="10">
                </div>
                <div class="field">
                    <label>Incremento de orden</label>
                    <input type="number" name="incremento_orden" min="1" value="10">
                </div>
            </div>
            <div class="field">
                <label>Clientes *</label>
                <select name="cliente_ids[]" id="bulk-cliente-ids" multiple size="10" required>
                    @foreach($clientes as $cliente)
                        <option value="{{ $cliente->id }}" data-ruta-id="{{ $cliente->ruta_venta_id }}">
                            {{ $cliente->nombre }} @if($cliente->company_name)| {{ $cliente->company_name }} @endif
                        </option>
                    @endforeach
                </select>
                <div class="help">Selecciona multiples clientes de la misma ruta.</div>
            </div>
            <div class="field">
                <label>Notas</label>
                <input name="notas" placeholder="Ej. recorrido de la manana">
            </div>
            <div class="actions">
                <button class="btn btn-primary" type="submit">Asignar varios clientes</button>
            </div>
        </form>
    </div>

    <div class="card" style="margin-bottom:12px;">
        <div class="page-header">
            <div>
                <h2 style="margin:0;">Reordenar dia</h2>
                <div class="page-subtitle">Arrastra las visitas del dia filtrado y guarda el nuevo orden.</div>
            </div>
        </div>

        @php($reordenables = $programaciones->values())
        @if($reordenables->isNotEmpty())
            <form method="POST" action="{{ route('ventas.ruta-planificacion.reorder') }}" id="day-reorder-form" class="stack-14">
                @csrf
                <input type="hidden" name="fecha" value="{{ $fecha }}">
                <input type="hidden" name="ruta_id" value="{{ $rutaId }}">
                <input type="hidden" name="vendedor_id" value="{{ $vendedorId }}">
                <input type="hidden" name="redirect_estado" value="{{ $estado }}">
                <div id="day-reorder-list" class="stack-12">
                    @foreach($reordenables as $item)
                        <div class="card reorder-card" draggable="true" data-id="{{ $item->id }}" style="padding:12px; cursor:move;">
                            <input type="hidden" name="programacion_ids[]" value="{{ $item->id }}">
                            <div class="row-between">
                                <div>
                                    <strong>{{ $item->cliente?->nombre ?? '-' }}</strong>
                                    <div class="help">{{ $item->rutaVenta?->codigo ?? '-' }} | {{ $item->hora_estimada ?: 'Sin hora' }} | Orden actual {{ (int) $item->orden }}</div>
                                </div>
                                <span class="badge badge-off">Arrastrar</span>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="actions">
                    <button class="btn btn-primary" type="submit">Guardar nuevo orden</button>
                </div>
            </form>
        @else
            <div class="help">No hay visitas en el dia filtrado para reordenar.</div>
        @endif
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Ruta</th>
                    <th>Vendedor</th>
                    <th>Hora</th>
                    <th>Orden</th>
                    <th>Cliente</th>
                    <th>Estado</th>
                    <th>Notas</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($programaciones as $programacion)
                    @php($formId = 'plan-form-' . $programacion->id)
                    <tr>
                        <td><input form="{{ $formId }}" type="date" name="programado_para" value="{{ optional($programacion->programado_para)->format('Y-m-d') }}"></td>
                        <td>{{ $programacion->rutaVenta?->codigo ?: '-' }}</td>
                        <td>{{ $programacion->vendedor?->display_name ?? $programacion->vendedor?->name ?? '-' }}</td>
                        <td><input form="{{ $formId }}" type="time" name="hora_estimada" value="{{ $programacion->hora_estimada ?: '' }}"></td>
                        <td><input form="{{ $formId }}" type="number" name="orden" min="0" value="{{ (int) $programacion->orden }}" style="max-width:90px;"></td>
                        <td>{{ $programacion->cliente?->nombre ?? '-' }}</td>
                        <td>
                            <span class="badge {{
                                $programacion->estado === 'realizada' ? 'badge-ok' :
                                ($programacion->estado === 'en_progreso' ? 'badge-warn' :
                                ($programacion->estado === 'no_realizada' || $programacion->estado === 'omitida' ? 'badge-danger' : 'badge-off'))
                            }}">{{ $labelsEstados[$programacion->estado] ?? strtoupper((string) $programacion->estado) }}</span>
                        </td>
                        <td><input form="{{ $formId }}" name="notas" value="{{ $programacion->notas ?: '' }}" placeholder="Notas"></td>
                        <td>
                            <div class="actions">
                                <form id="{{ $formId }}" method="POST" action="{{ route('ventas.ruta-planificacion.update', $programacion) }}" style="display:inline;">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="redirect_fecha" value="{{ $fecha }}">
                                    <input type="hidden" name="redirect_ruta_id" value="{{ $rutaId }}">
                                    <input type="hidden" name="redirect_vendedor_id" value="{{ $vendedorId }}">
                                    <input type="hidden" name="redirect_estado" value="{{ $estado }}">
                                    <button class="btn" type="submit">Reprogramar</button>
                                </form>
                                <form method="POST" action="{{ route('ventas.ruta-planificacion.update', $programacion) }}" style="display:inline;">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="redirect_fecha" value="{{ $fecha }}">
                                    <input type="hidden" name="redirect_ruta_id" value="{{ $rutaId }}">
                                    <input type="hidden" name="redirect_vendedor_id" value="{{ $vendedorId }}">
                                    <input type="hidden" name="redirect_estado" value="{{ $estado }}">
                                    <input type="hidden" name="estado" value="{{ $programacion->estado === 'omitida' ? 'pendiente' : 'omitida' }}">
                                    <button class="btn {{ $programacion->estado === 'omitida' ? '' : 'btn-danger' }}" type="submit">
                                        {{ $programacion->estado === 'omitida' ? 'Reactivar' : 'Omitir' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('ventas.ruta-planificacion.destroy', $programacion) }}" onsubmit="return confirm('Eliminar esta asignacion?');" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="redirect_fecha" value="{{ $fecha }}">
                                    <input type="hidden" name="redirect_ruta_id" value="{{ $rutaId }}">
                                    <input type="hidden" name="redirect_vendedor_id" value="{{ $vendedorId }}">
                                    <input type="hidden" name="redirect_estado" value="{{ $estado }}">
                                    <button class="btn btn-danger" type="submit">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9">Sin visitas programadas para esos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(() => {
    const rutaSelect = document.getElementById('planner-ruta-id');
    const clienteSelect = document.getElementById('planner-cliente-id');
    const vendedorInput = document.getElementById('planner-vendedor');
    const bulkRutaSelect = document.getElementById('bulk-ruta-id');
    const bulkClienteSelect = document.getElementById('bulk-cliente-ids');
    const bulkVendedorInput = document.getElementById('bulk-vendedor');
    const reorderList = document.getElementById('day-reorder-list');
    let draggingCard = null;

    function syncRouteFields(sourceSelect, targetClienteSelect, targetVendedorInput) {
        const selected = sourceSelect?.options[sourceSelect.selectedIndex];
        const rutaId = selected?.value || '';
        const vendedor = selected?.getAttribute('data-vendedor') || 'Seleccione una ruta';

        if (targetVendedorInput) {
            targetVendedorInput.value = vendedor;
        }

        if (!targetClienteSelect) {
            return;
        }

        Array.from(targetClienteSelect.options).forEach((option, index) => {
            if (index === 0) {
                option.hidden = false;
                return;
            }

            option.hidden = rutaId !== '' && option.getAttribute('data-ruta-id') !== rutaId;
            if (option.hidden) {
                option.selected = false;
            }
        });

        if (!targetClienteSelect.multiple && targetClienteSelect.selectedOptions[0]?.hidden) {
            targetClienteSelect.value = '';
        }
    }

    rutaSelect?.addEventListener('change', () => syncRouteFields(rutaSelect, clienteSelect, vendedorInput));
    bulkRutaSelect?.addEventListener('change', () => syncRouteFields(bulkRutaSelect, bulkClienteSelect, bulkVendedorInput));
    syncRouteFields(rutaSelect, clienteSelect, vendedorInput);
    syncRouteFields(bulkRutaSelect, bulkClienteSelect, bulkVendedorInput);

    reorderList?.querySelectorAll('.reorder-card').forEach((card) => {
        card.addEventListener('dragstart', () => {
            draggingCard = card;
            card.classList.add('is-dragging');
        });

        card.addEventListener('dragend', () => {
            card.classList.remove('is-dragging');
            draggingCard = null;
        });

        card.addEventListener('dragover', (event) => {
            event.preventDefault();
            if (!draggingCard || draggingCard === card) {
                return;
            }

            const rect = card.getBoundingClientRect();
            const shouldInsertAfter = (event.clientY - rect.top) > (rect.height / 2);
            if (shouldInsertAfter) {
                card.after(draggingCard);
            } else {
                card.before(draggingCard);
            }
        });
    });
})();
</script>

<style>
    .reorder-card.is-dragging {
        opacity: .55;
        border-color: var(--brand-2);
    }
</style>
@endsection
