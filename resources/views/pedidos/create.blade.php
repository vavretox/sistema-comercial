@extends('layouts.app')

@section('content')
<div class="card">
  <div class="page-header">
    <div>
      <h1 style="margin:0;">Preparacion de Pedidos</h1>
      <div class="page-subtitle">El seguimiento ya esta habilitado. La carga operativa de nuevos pedidos aun se canaliza desde ventas y ruta.</div>
    </div>
    <a class="btn" href="{{ route('pedidos.pedidos.index') }}">Volver a pedidos</a>
  </div>

  <div class="grid grid-2">
    <div class="card panel-soft">
      <div class="panel-title">Disponible ahora</div>
      <div class="stack-12">
        <div class="help">Consulta de pedidos, detalle por cliente, control de estados y vista por distribuidor.</div>
        <a class="btn" href="{{ route('pedidos.pedidos.index') }}">Ver listado</a>
      </div>
    </div>
    <div class="card panel-soft">
      <div class="panel-title">Operacion vigente</div>
      <div class="stack-12">
        <div class="help">Mientras se completa este modulo, el flujo comercial sigue operando desde ventas y ruta movil.</div>
        <div class="actions">
          <a class="btn" href="{{ route('ventas.ventas.index') }}">Ir a ventas</a>
          <a class="btn" href="{{ route('ventas.ruta.index') }}">Ir a ruta movil</a>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
  .panel-soft { padding:16px; display:grid; gap:14px; }
  .panel-title { font-size:15px; font-weight:800; }
</style>
@endsection
