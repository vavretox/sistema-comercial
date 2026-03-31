@extends('layouts.app')

@section('content')
<style>
@media (max-width: 768px) {
  .compras-index-table table { min-width: 820px; }
  .compras-alert-card strong { font-size: 24px !important; }
}
.compras-index-alerts {
  display:grid;
  grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));
  gap:12px;
  margin:0 0 14px;
}
.compras-alert-card {
  padding:16px;
  border:1px solid var(--line);
  border-radius:16px;
  background:linear-gradient(180deg, var(--card-1), var(--card-2));
}
.compras-alert-card strong {
  display:block;
  font-size:28px;
  font-weight:800;
  margin-top:6px;
}
.compras-estado {
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:6px 10px;
  border-radius:999px;
  font-weight:700;
}
.compras-estado-dot {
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
      <h1>Compras</h1>
      <div class="page-subtitle">Controla borradores, confirmaciones y anulaciones sin perder el hilo operativo.</div>
    </div>
    <a class="btn btn-primary" href="{{ route('compras.compras.create') }}">+ Nueva compra</a>
  </div>

  <div class="quick-filters">
    <a class="btn" href="{{ route('compras.compras.index') }}">Activas</a>
    <a class="btn" href="{{ route('compras.compras.index', ['estado' => 'borrador']) }}">Borradores</a>
    <a class="btn" href="{{ route('compras.compras.index', ['estado' => 'confirmada']) }}">Confirmadas</a>
    <a class="btn" href="{{ route('compras.compras.index', ['estado' => 'anulada', 'ver_anuladas' => 1]) }}">Anuladas</a>
  </div>

  <form method="GET" class="searchbar" style="margin:12px 0;">
    <div class="field" style="margin:0; min-width:260px;">
      <label>Buscar</label>
      <input name="q" value="{{ $q }}" placeholder="Nro o proveedor">
    </div>
    <div class="field" style="min-width:190px;">
      <label>Estado puntual</label>
      <select name="estado">
        <option value="">Todos</option>
        <option value="borrador" @selected(($estado ?? '') === 'borrador')>Borrador</option>
        <option value="confirmada" @selected(($estado ?? '') === 'confirmada')>Confirmada</option>
        <option value="anulada" @selected(($estado ?? '') === 'anulada')>Anulada</option>
      </select>
    </div>
    <div class="field" style="min-width:190px;">
      <label>Estado</label>
      <label class="filter-check">
        <input type="checkbox" name="ver_anuladas" value="1" @checked($verAnuladas ?? false)>
        <span>Ver anuladas</span>
      </label>
    </div>
    <div class="filter-actions">
      <button class="btn" type="submit">Buscar</button>
      <a class="btn" href="{{ route('compras.compras.index') }}">Limpiar</a>
    </div>
  </form>

  <div class="compras-index-alerts">
    <div class="compras-alert-card">
      <div class="help">Compras visibles</div>
      <strong>{{ number_format((int) ($resumen['total'] ?? 0), 0, ',', '.') }}</strong>
      <div class="help">Segun tu filtro actual</div>
    </div>
    <div class="compras-alert-card">
      <div class="help">En borrador</div>
      <strong>{{ number_format((int) ($resumen['borrador_cantidad'] ?? 0), 0, ',', '.') }}</strong>
      <div class="help">Todavia editables y eliminables</div>
    </div>
    <div class="compras-alert-card">
      <div class="help">Confirmadas</div>
      <strong>{{ number_format((int) ($resumen['confirmada_cantidad'] ?? 0), 0, ',', '.') }}</strong>
      <div class="help">Ya impactaron stock y contabilidad</div>
    </div>
    <div class="compras-alert-card">
      <div class="help">Monto activo</div>
      <strong>Bs {{ number_format((float) ($resumen['total_monto'] ?? 0), 2, ',', '.') }}</strong>
      <div class="help">Sin contar anuladas</div>
    </div>
  </div>

  <div class="table-wrap compras-index-table">
    <table>
      <thead>
        <tr>
          <th>Numero</th>
          <th>Fecha</th>
          <th>Proveedor</th>
          <th>Almacen</th>
          <th>Total</th>
          <th>Estado</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        @forelse($compras as $compra)
          @php
            $estadoUi = match ($compra->estado) {
              'confirmada' => ['class' => 'badge-ok', 'text' => 'Confirmada', 'note' => 'Stock ingresado'],
              'anulada' => ['class' => 'badge-danger', 'text' => 'Anulada', 'note' => 'Fuera del flujo'],
              default => ['class' => 'badge-warn', 'text' => 'Borrador', 'note' => 'Pendiente por confirmar'],
            };
          @endphp
          <tr>
            <td>{{ $compra->numero }}</td>
            <td>{{ optional($compra->fecha)->format('Y-m-d') }}</td>
            <td>{{ $compra->proveedor->nombre ?? '-' }}</td>
            <td>{{ $compra->almacen->nombre ?? '-' }}</td>
            <td>{{ number_format((float) $compra->total, 2) }}</td>
            <td>
              <div class="compras-estado badge {{ $estadoUi['class'] }}">
                <span class="compras-estado-dot"></span>
                <span>{{ $estadoUi['text'] }}</span>
              </div>
              <div class="help" style="margin-top:4px;">{{ $estadoUi['note'] }}</div>
            </td>
            <td>
              <div class="actions">
                <a class="btn" href="{{ route('compras.compras.show', $compra) }}">Ver</a>
                <a class="btn" href="{{ route('compras.compras.edit', $compra) }}">Editar</a>
                @if($compra->estado === 'borrador')
                  <form method="POST" action="{{ route('compras.compras.destroy', $compra) }}" onsubmit="return confirm('¿Eliminar compra borrador?');" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Borrar</button>
                  </form>
                @elseif($compra->estado === 'confirmada')
                  <form method="POST" action="{{ route('compras.compras.anular', $compra) }}" onsubmit="return confirm('¿Anular compra confirmada? Esto revertira stock y contabilidad.');" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-danger">Anular</button>
                  </form>
                @endif
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7">Sin compras</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div style="margin-top:12px">{{ $compras->links() }}</div>
</div>
@endsection
