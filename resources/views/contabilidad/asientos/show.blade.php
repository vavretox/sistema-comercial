@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .asiento-show-table table { min-width: 900px; }
}
</style>

<div class="stack-14">
  <div class="card">
    <div class="page-header">
      <div>
        <h1 style="margin:0;">Asiento {{ $asiento->numero }}</h1>
        <div class="page-subtitle">{{ $asiento->descripcion ?: 'Sin descripcion' }}</div>
      </div>
      <div class="actions">
        <a class="btn" href="{{ route('contabilidad.asientos.index') }}">Volver</a>
        @if($asiento->estado === 'confirmado')
          <a class="btn" href="{{ route('contabilidad.libro-diario', ['q' => $asiento->numero]) }}">Ver en libro diario</a>
        @endif
      </div>
    </div>
  </div>

  <div class="grid grid-4">
    <div class="card summary-card"><span class="help">Fecha</span><strong>{{ optional($asiento->fecha)->format('d/m/Y') ?: '-' }}</strong></div>
    <div class="card summary-card"><span class="help">Tipo</span><strong>{{ $asiento->tipo }}</strong></div>
    <div class="card summary-card"><span class="help">Debe</span><strong>Bs {{ number_format($totalDebe, 2) }}</strong></div>
    <div class="card summary-card"><span class="help">Haber</span><strong>Bs {{ number_format($totalHaber, 2) }}</strong></div>
  </div>

  <div class="grid grid-2">
    <div class="card panel-soft">
      <div class="panel-title">Datos generales</div>
      <div class="stack-12">
        <div class="detail-line"><span>Estado</span><strong>{{ ucfirst((string) $asiento->estado) }}</strong></div>
        <div class="detail-line"><span>Referencia</span><strong>{{ $asiento->referencia_tipo && $asiento->referencia_id ? $asiento->referencia_tipo . ' #' . $asiento->referencia_id : '-' }}</strong></div>
        <div class="detail-line"><span>Registrado por</span><strong>{{ $asiento->creador?->display_name ?? $asiento->creador?->name ?? '-' }}</strong></div>
      </div>
    </div>

    <div class="card panel-soft">
      <div class="panel-title">Balance</div>
      <div class="help">
        @if(abs($totalDebe - $totalHaber) < 0.01)
          El asiento esta balanceado.
        @else
          El asiento tiene una diferencia de Bs {{ number_format(abs($totalDebe - $totalHaber), 2) }}.
        @endif
      </div>
    </div>
  </div>

  <div class="card">
    <div class="page-header">
      <div>
        <h2 style="margin:0;">Detalle contable</h2>
        <div class="page-subtitle">Cuentas afectadas en debe y haber.</div>
      </div>
    </div>

    <div class="table-wrap asiento-show-table">
      <table>
        <thead>
          <tr>
            <th>Cuenta</th>
            <th>Codigo</th>
            <th>Descripcion</th>
            <th>Debe</th>
            <th>Haber</th>
          </tr>
        </thead>
        <tbody>
          @forelse($asiento->detalles as $detalle)
            <tr>
              <td>{{ $detalle->cuenta?->nombre ?? '-' }}</td>
              <td>{{ $detalle->cuenta?->codigo ?? '-' }}</td>
              <td>{{ $detalle->descripcion ?: '-' }}</td>
              <td>Bs {{ number_format((float) $detalle->debe, 2) }}</td>
              <td>Bs {{ number_format((float) $detalle->haber, 2) }}</td>
            </tr>
          @empty
            <tr><td colspan="5">Este asiento no tiene detalles contables.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

<style>
  .summary-card { padding: 14px; }
  .summary-card strong { display:block; margin-top:6px; font-size:22px; }
  .panel-soft { padding: 16px; display:grid; gap:14px; }
  .panel-title { font-size: 15px; font-weight: 800; }
  .detail-line {
    display:flex;
    justify-content:space-between;
    gap:12px;
    border-bottom:1px solid var(--line);
    padding-bottom:10px;
  }
  .detail-line:last-child { border-bottom:0; padding-bottom:0; }
</style>
@endsection
