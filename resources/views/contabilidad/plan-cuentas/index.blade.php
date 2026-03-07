@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .plan-cuentas-table table { min-width: 920px; }
}
</style>

<div class="stack-14">
  <div class="card">
    <div class="page-header">
      <div>
        <h1 style="margin:0;">Plan de Cuentas</h1>
        <div class="page-subtitle">Base contable usada por los asientos automaticos del sistema.</div>
      </div>
    </div>

    <form method="GET" class="searchbar" style="margin-top:12px;">
      <input name="q" value="{{ $q }}" placeholder="Buscar por codigo o nombre">
      <select name="tipo">
        <option value="">Todos los tipos</option>
        <option value="grupo" @selected($tipo === 'grupo')>Grupo</option>
        <option value="cuenta" @selected($tipo === 'cuenta')>Cuenta</option>
      </select>
      <select name="activo">
        <option value="">Todos</option>
        <option value="1" @selected((string) $activo === '1')>Activas</option>
        <option value="0" @selected((string) $activo === '0')>Inactivas</option>
      </select>
      <div class="filter-actions">
        <button class="btn btn-primary">Filtrar</button>
        <a class="btn" href="{{ route('contabilidad.plan-cuentas.index') }}">Limpiar</a>
      </div>
    </form>
  </div>

  <div class="grid grid-4">
    <div class="card summary-card"><span class="help">Total</span><strong>{{ number_format($resumen['total']) }}</strong></div>
    <div class="card summary-card"><span class="help">Grupos</span><strong>{{ number_format($resumen['grupos']) }}</strong></div>
    <div class="card summary-card"><span class="help">Cuentas movimiento</span><strong>{{ number_format($resumen['movimiento']) }}</strong></div>
    <div class="card summary-card"><span class="help">Activas</span><strong>{{ number_format($resumen['activas']) }}</strong></div>
  </div>

  <div class="card">
    <div class="table-wrap plan-cuentas-table">
      <table>
        <thead>
          <tr>
            <th>Codigo</th>
            <th>Nombre</th>
            <th>Tipo</th>
            <th>Naturaleza</th>
            <th>Estado</th>
            <th>Movimientos</th>
          </tr>
        </thead>
        <tbody>
          @forelse($cuentas as $cuenta)
            <tr>
              <td>{{ $cuenta->codigo }}</td>
              <td>{{ $cuenta->nombre }}</td>
              <td>{{ ucfirst((string) $cuenta->tipo) }}</td>
              <td>{{ $cuenta->naturaleza ?: '-' }}</td>
              <td><span class="badge {{ $cuenta->activo ? 'badge-ok' : 'badge-off' }}">{{ $cuenta->activo ? 'Activa' : 'Inactiva' }}</span></td>
              <td>{{ number_format((int) $cuenta->detalles_count) }}</td>
            </tr>
          @empty
            <tr><td colspan="6">No hay cuentas registradas con esos filtros.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top:12px;">{{ $cuentas->links() }}</div>
  </div>
</div>

<style>
  .summary-card { padding: 14px; }
  .summary-card strong { display:block; margin-top:6px; font-size:22px; }
</style>
@endsection
