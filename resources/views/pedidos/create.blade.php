@extends('layouts.app')

@section('content')
<div class="card">
  <div class="page-header">
    <div>
      <h1 style="margin:0;">Preparacion de Pedidos</h1>
      <div class="page-subtitle">Este modulo ya sirve para seguimiento y control. La creacion operativa sigue centralizada en ventas y ruta movil.</div>
    </div>
    <a class="btn" href="{{ route('pedidos.pedidos.index') }}">Volver a pedidos</a>
  </div>

  <div class="grid grid-3" style="margin-bottom:14px;">
    <div class="card panel-soft">
      <div class="panel-title">1. Registrar venta</div>
      <div class="help">El pedido nace desde ventas o ruta movil, donde ya se captura cliente, productos y total.</div>
    </div>
    <div class="card panel-soft">
      <div class="panel-title">2. Dar seguimiento</div>
      <div class="help">Luego el pedido se controla aqui: pendiente, asignado, en ruta, entregado o cobrado.</div>
    </div>
    <div class="card panel-soft">
      <div class="panel-title">3. Ver ruta</div>
      <div class="help">Si ya tiene distribuidor, puedes entrar a la vista por ruta y ver la carga operativa real.</div>
    </div>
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
