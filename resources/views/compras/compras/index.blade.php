@extends('layouts.app')
@section('content')
<style>
@media (max-width: 768px) {
  .compras-index-table table { min-width: 760px; }
}
</style>
<div class="card"><div class="page-header"><h1>Compras</h1><a class="btn btn-primary" href="{{ route('compras.compras.create') }}">+ Nueva compra</a></div>
<form method="GET" class="searchbar" style="margin:12px 0;">
  <div class="field" style="margin:0; min-width:260px;">
    <label>Buscar</label>
    <input name="q" value="{{ $q }}" placeholder="Nro o proveedor">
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
  </div>
</form>
<div class="table-wrap compras-index-table"><table><thead><tr><th>Numero</th><th>Fecha</th><th>Proveedor</th><th>Almacen</th><th>Total</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>@forelse($compras as $compra)<tr><td>{{ $compra->numero }}</td><td>{{ optional($compra->fecha)->format('Y-m-d') }}</td><td>{{ $compra->proveedor->nombre ?? '-' }}</td><td>{{ $compra->almacen->nombre ?? '-' }}</td><td>{{ number_format((float)$compra->total,2) }}</td><td>{{ ucfirst($compra->estado) }}</td><td><div class="actions"><a class='btn' href='{{ route('compras.compras.show', $compra) }}'>Ver</a><a class='btn' href='{{ route('compras.compras.edit', $compra) }}'>Editar</a>@if($compra->estado === 'borrador')<form method="POST" action="{{ route('compras.compras.destroy', $compra) }}" onsubmit="return confirm('¿Eliminar compra borrador?');" style="display:inline;">@csrf @method('DELETE')<button type="submit" class="btn btn-danger">Borrar</button></form>@elseif($compra->estado === 'confirmada')<form method="POST" action="{{ route('compras.compras.anular', $compra) }}" onsubmit="return confirm('¿Anular compra confirmada? Esto revertira stock y contabilidad.');" style="display:inline;">@csrf<button type="submit" class="btn btn-danger">Anular</button></form>@endif</div></td></tr>@empty<tr><td colspan='7'>Sin compras</td></tr>@endforelse</tbody></table></div>
<div style="margin-top:12px">{{ $compras->links() }}</div></div>
@endsection
