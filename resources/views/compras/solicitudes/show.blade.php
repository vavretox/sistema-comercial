@extends('layouts.app')
@section('content')
<div class="card">
  <div class="page-header">
    <div>
      <h1>Solicitud {{ $solicitud->numero }}</h1>
      <div class="page-subtitle">Estado: {{ ucfirst($solicitud->estado) }}</div>
    </div>
    <div class="actions">
      <a class="btn" href="{{ route('compras.solicitudes.index') }}">Volver</a>
      @if($solicitud->estado === 'pendiente')
        <form method="POST" action="{{ route('compras.solicitudes.aprobar', $solicitud) }}">
          @csrf
          <button class="btn">Aprobar</button>
        </form>
        <form method="POST" action="{{ route('compras.solicitudes.rechazar', $solicitud) }}" onsubmit="return confirm('Rechazar solicitud?');">
          @csrf
          <button class="btn btn-danger">Rechazar</button>
        </form>
      @endif
    </div>
  </div>

  <div class="grid grid-3" style="margin-top:12px;">
    <div class="field"><label>Almacen</label><input value="{{ $solicitud->almacen->nombre ?? 'Todos' }}" readonly></div>
    <div class="field"><label>Creado por</label><input value="{{ $solicitud->creador->name ?? 'Usuario' }}" readonly></div>
    <div class="field"><label>Fecha</label><input value="{{ optional($solicitud->created_at)->format('Y-m-d H:i') }}" readonly></div>
  </div>
  <div class="field" style="margin-top:8px;">
    <label>Observacion</label>
    <textarea readonly>{{ $solicitud->observacion }}</textarea>
  </div>

  <div class="table-wrap" style="margin-top:12px;">
    <table>
      <thead>
        <tr>
          <th>Producto</th>
          <th>Stock actual</th>
          <th>Stock minimo</th>
          <th>Cantidad sugerida</th>
          <th>Observacion</th>
        </tr>
      </thead>
      <tbody>
        @forelse($solicitud->detalles as $det)
          <tr>
            <td>{{ $det->producto->nombre ?? '-' }}</td>
            <td>{{ number_format((float) $det->stock_actual, 4) }}</td>
            <td>{{ number_format((float) $det->stock_minimo, 4) }}</td>
            <td>{{ number_format((float) $det->cantidad_sugerida, 4) }}</td>
            <td>{{ $det->observacion }}</td>
          </tr>
        @empty
          <tr><td colspan="5">Sin items.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
