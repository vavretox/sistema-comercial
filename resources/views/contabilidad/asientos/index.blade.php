@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .asientos-index-table table { min-width: 1100px; }
}
</style>

<div class="stack-14">
  <div class="card">
    <div class="page-header">
      <div>
        <h1 style="margin:0;">{{ $esLibroDiario ? 'Libro Diario' : 'Asientos Contables' }}</h1>
        <div class="page-subtitle">Movimientos contables generados por la operacion del sistema.</div>
      </div>
      @if(!$esLibroDiario)
        <a class="btn" href="{{ route('contabilidad.libro-diario') }}">Ver libro diario</a>
      @else
        <a class="btn" href="{{ route('contabilidad.asientos.index') }}">Ver listado general</a>
      @endif
    </div>

    <form method="GET" class="searchbar" style="margin-top:12px;">
      <input name="q" value="{{ $filtros['q'] }}" placeholder="Buscar por numero, descripcion o referencia">
      <input name="tipo" value="{{ $filtros['tipo'] }}" placeholder="Tipo">
      <select name="estado">
        <option value="">Todos los estados</option>
        @foreach(['borrador', 'confirmado', 'anulado'] as $estado)
          <option value="{{ $estado }}" @selected($filtros['estado'] === $estado)>{{ ucfirst($estado) }}</option>
        @endforeach
      </select>
      <div class="field"><label>Desde</label><input type="date" name="fecha_desde" value="{{ $filtros['fecha_desde'] }}"></div>
      <div class="field"><label>Hasta</label><input type="date" name="fecha_hasta" value="{{ $filtros['fecha_hasta'] }}"></div>
      <div class="filter-actions">
        <button class="btn btn-primary">Filtrar</button>
        <a class="btn" href="{{ $esLibroDiario ? route('contabilidad.libro-diario') : route('contabilidad.asientos.index') }}">Limpiar</a>
      </div>
    </form>
  </div>

  <div class="grid grid-3">
    <div class="card summary-card"><span class="help">Total asientos</span><strong>{{ number_format($resumen['total_asientos']) }}</strong></div>
    <div class="card summary-card"><span class="help">Debe acumulado</span><strong>Bs {{ number_format($resumen['total_debe'], 2) }}</strong></div>
    <div class="card summary-card"><span class="help">Haber acumulado</span><strong>Bs {{ number_format($resumen['total_haber'], 2) }}</strong></div>
  </div>

  <div class="card">
    <div class="table-wrap asientos-index-table">
      <table>
        <thead>
          <tr>
            <th>Numero</th>
            <th>Fecha</th>
            <th>Tipo</th>
            <th>Referencia</th>
            <th>Descripcion</th>
            <th>Estado</th>
            <th>Debe</th>
            <th>Haber</th>
            <th>Creado por</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          @forelse($asientos as $asiento)
            <tr>
              <td>{{ $asiento->numero }}</td>
              <td>{{ optional($asiento->fecha)->format('Y-m-d') }}</td>
              <td>{{ $asiento->tipo }}</td>
              <td>{{ $asiento->referencia_tipo && $asiento->referencia_id ? $asiento->referencia_tipo . ' #' . $asiento->referencia_id : '-' }}</td>
              <td>{{ $asiento->descripcion ?: '-' }}</td>
              <td><span class="badge">{{ ucfirst((string) $asiento->estado) }}</span></td>
              <td>Bs {{ number_format((float) $asiento->total_debe, 2) }}</td>
              <td>Bs {{ number_format((float) $asiento->total_haber, 2) }}</td>
              <td>{{ $asiento->creador?->display_name ?? $asiento->creador?->name ?? '-' }}</td>
              <td><a class="btn" href="{{ route('contabilidad.asientos.show', $asiento) }}">Ver detalle</a></td>
            </tr>
          @empty
            <tr><td colspan="10">No hay asientos contables con esos filtros.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top:12px;">{{ $asientos->links() }}</div>
  </div>
</div>

<style>
  .summary-card { padding: 14px; }
  .summary-card strong { display:block; margin-top:6px; font-size:22px; }
</style>
@endsection
