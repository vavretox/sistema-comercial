@extends('layouts.app')

@section('content')
@php
    $estadoBadgeClass = match($producto->estado) {
        'activo' => 'badge-ok',
        'descontinuado' => 'badge-warn',
        default => 'badge-off',
    };
@endphp
<div class="card">
    <div class="page-header">
        <div>
            <h1>{{ $producto->nombre }}</h1>
            <div class="help">Codigo: {{ $producto->codigo }} @if($producto->codigo_barras) | Cod. barras: {{ $producto->codigo_barras }} @endif</div>
        </div>
        <div class="actions">
            <a href="{{ route('inventario.productos.edit', $producto) }}" class="btn">Editar</a>
            <a href="{{ route('inventario.productos.index') }}" class="btn">Volver</a>
        </div>
    </div>

    <div class="grid grid-4">
        <div class="card">
            <div class="help">Estado</div>
            <div><span class="badge {{ $estadoBadgeClass }}">{{ ucfirst($producto->estado) }}</span></div>
        </div>
        <div class="card">
            <div class="help">Stock actual total</div>
            <div>{{ number_format((float) $stockActualInventario, 4) }}</div>
            <div style="margin-top:6px;"><span class="badge {{ $estadoStock['class'] ?? 'badge-ok-soft' }}">{{ $estadoStock['label'] ?? 'Normal' }}</span></div>
        </div>
        <div class="card">
            <div class="help">Stock minimo / maximo</div>
            <div>{{ number_format((float)$producto->stock_minimo, 0) }} / {{ number_format((float)$producto->stock_maximo, 0) }}</div>
        </div>
        <div class="card">
            <div class="help">Margen configurado</div>
            <div>{{ number_format((float)$producto->margen_porcentaje, 2) }}%</div>
        </div>
    </div>

    <div class="grid grid-4" style="margin-top:14px;">
        <div class="card">
            <div class="help">Categoria</div>
            <div>{{ $producto->categoria->nombre ?? '-' }}</div>
        </div>
        <div class="card">
            <div class="help">Marca</div>
            <div>{{ $producto->marca->nombre ?? 'Sin marca' }}</div>
        </div>
        <div class="card">
            <div class="help">Unidad</div>
            <div>{{ $producto->unidadMedida->nombre ?? '-' }}</div>
        </div>
        <div class="card">
            <div class="help">Contenido</div>
            <div>{{ $producto->contenido ?: '-' }}</div>
        </div>
    </div>

    <div class="grid grid-4" style="margin-top:14px;">
        <div class="card"><div class="help">Precio compra</div><div>{{ number_format((float)$producto->precio_compra, 4) }}</div></div>
        <div class="card"><div class="help">Venta minorista</div><div>{{ number_format((float)$producto->precio_venta_minorista, 4) }}</div></div>
        <div class="card"><div class="help">Venta mayorista</div><div>{{ number_format((float)$producto->precio_venta_mayorista, 4) }}</div></div>
        <div class="card"><div class="help">Impuesto</div><div>0%</div></div>
    </div>

    <div class="grid grid-2" style="margin-top:14px;">
        <div class="card">
            <div class="help">Imagen</div>
            <div style="margin-top:8px; min-height:140px; display:flex; align-items:center; justify-content:center;">
                @if($producto->imagen)
                    <img src="{{ asset('storage/' . ltrim($producto->imagen, '/')) }}" alt="{{ $producto->nombre }}" style="max-width:100%; max-height:240px; border-radius:12px;">
                @else
                    <div class="help">Sin imagen registrada</div>
                @endif
            </div>
        </div>
        <div class="card">
            <div class="help">Descripcion</div>
            <div style="margin-top:8px;">{{ $producto->descripcion ?: 'Sin descripcion' }}</div>
            <div class="grid grid-2" style="margin-top:14px;">
                <div class="check-card"><span>{{ $producto->control_lote ? 'Si' : 'No' }}</span><span class="help">Control por lote</span></div>
                <div class="check-card"><span>{{ $producto->control_vencimiento ? 'Si' : 'No' }}</span><span class="help">Control de vencimiento</span></div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top: 14px;">
        <div class="row-between" style="margin-bottom: 10px;">
            <strong>Stock por almacen</strong>
            <span class="help">Base para operacion multi-almacen</span>
        </div>
        @if(($producto->stockAlmacenes?->count() ?? 0) === 0)
            <div class="help">Sin registros de stock aun.</div>
        @else
            <div class="table-wrap"><table>
                <thead>
                    <tr>
                        <th>Almacen</th>
                        <th>Stock actual</th>
                        <th>Reservado</th>
                        <th>Disponible</th>
                        <th>Costo promedio</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($producto->stockAlmacenes as $stock)
                        <tr>
                            <td>{{ $stock->almacen->nombre ?? '-' }}</td>
                            <td>{{ number_format((float) $stock->stock_actual, 4) }}</td>
                            <td>{{ number_format((float) $stock->stock_reservado, 4) }}</td>
                            <td>{{ number_format((float) $stock->stock_actual - (float) $stock->stock_reservado, 4) }}</td>
                            <td>{{ number_format((float) $stock->costo_promedio, 4) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </div>

    <div class="card" style="margin-top: 14px;">
        <div class="row-between" style="margin-bottom: 10px;">
            <strong>Lotes y vencimientos</strong>
            <span class="help">Proximos 60 dias</span>
        </div>
        @if(! $producto->control_lote && ! $producto->control_vencimiento)
            <div class="help">Este producto no tiene control por lote ni vencimiento activo.</div>
        @elseif(($lotesProximos->count() ?? 0) === 0)
            <div class="help">No hay lotes proximos a vencer en los siguientes 60 dias.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Almacen</th>
                            <th>Lote</th>
                            <th>Vencimiento</th>
                            <th>Stock</th>
                            <th>Costo</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lotesProximos as $lote)
                            @php
                                $dias = now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($lote->fecha_vencimiento)->startOfDay(), false);
                                $badge = $dias <= 7 ? 'badge-danger' : ($dias <= 30 ? 'badge-warn' : 'badge-ok-soft');
                            @endphp
                            <tr>
                                <td>{{ $lote->almacen->nombre ?? '-' }}</td>
                                <td>{{ $lote->numero_lote }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($lote->fecha_vencimiento)->format('Y-m-d') }}</td>
                                <td>{{ number_format((float) $lote->stock_disponible, 4) }}</td>
                                <td>{{ number_format((float) $lote->costo_unitario, 4) }}</td>
                                <td><span class="badge {{ $badge }}">{{ $dias }} dias</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="grid grid-2" style="margin-top:14px;">
        <div class="card">
            <div class="row-between" style="margin-bottom: 10px;">
                <strong>Ultimas compras</strong>
                <span class="help">Ultimas 10 compras confirmadas</span>
            </div>
            @if(($ultimasCompras->count() ?? 0) === 0)
                <div class="help">Sin compras confirmadas para este producto.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Fecha</th><th>Compra</th><th>Proveedor</th><th>Cant.</th><th>Costo</th></tr></thead>
                        <tbody>
                        @foreach($ultimasCompras as $det)
                            <tr>
                                <td>{{ optional($det->compra?->fecha)->format('Y-m-d') ?? '-' }}</td>
                                <td>{{ $det->compra->numero ?? '-' }}</td>
                                <td>{{ $det->compra->proveedor->nombre ?? '-' }}</td>
                                <td>{{ number_format((float) $det->cantidad, 4) }}</td>
                                <td>{{ number_format((float) $det->costo_unitario, 4) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="row-between" style="margin-bottom: 10px;">
                <strong>Ultimas ventas</strong>
                <span class="help">Ultimas 10 ventas confirmadas</span>
            </div>
            @if(($ultimasVentas->count() ?? 0) === 0)
                <div class="help">Sin ventas confirmadas para este producto.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Fecha</th><th>Venta</th><th>Cliente</th><th>Cant.</th><th>Precio</th></tr></thead>
                        <tbody>
                        @foreach($ultimasVentas as $det)
                            <tr>
                                <td>{{ optional($det->venta?->fecha)->format('Y-m-d') ?? '-' }}</td>
                                <td>{{ $det->venta->numero ?? '-' }}</td>
                                <td>{{ $det->venta->cliente->nombre ?? '-' }}</td>
                                <td>{{ number_format((float) $det->cantidad, 4) }}</td>
                                <td>{{ number_format((float) $det->precio_unitario, 4) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="grid grid-2" style="margin-top:14px;">
        <div class="card">
            <div class="row-between" style="margin-bottom: 10px;">
                <strong>Productos relacionados</strong>
                <span class="help">Misma categoria</span>
            </div>
            @if(($sugeridos->count() ?? 0) === 0)
                <div class="help">Sin sugerencias.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Codigo</th><th>Producto</th><th>Marca</th><th></th></tr></thead>
                        <tbody>
                        @foreach($sugeridos as $p)
                            <tr>
                                <td>{{ $p->codigo }}</td>
                                <td>{{ $p->nombre }}</td>
                                <td>{{ $p->marca->nombre ?? '-' }}</td>
                                <td><a class="btn" href="{{ route('inventario.productos.show', $p) }}">Ver</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="row-between" style="margin-bottom: 10px;">
                <strong>Posibles sustitutos</strong>
                <span class="help">Misma categoria / contenido</span>
            </div>
            @if(($sustitutos->count() ?? 0) === 0)
                <div class="help">Sin sustitutos sugeridos.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Codigo</th><th>Producto</th><th>Precio venta</th><th></th></tr></thead>
                        <tbody>
                        @foreach($sustitutos as $p)
                            <tr>
                                <td>{{ $p->codigo }}</td>
                                <td>{{ $p->nombre }}</td>
                                <td>{{ number_format((float) $p->precio_venta_minorista, 2) }}</td>
                                <td><a class="btn" href="{{ route('inventario.productos.show', $p) }}">Ver</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card" style="margin-top:14px;">
        <div class="row-between" style="margin-bottom: 10px;">
            <strong>Auditoria del producto</strong>
            <span class="help">Creacion, cambios y acciones recientes</span>
        </div>
        <div class="grid grid-3" style="margin-bottom:12px;">
            <div class="card"><div class="help">Creado por</div><div>{{ $producto->creador->name ?? '-' }}</div></div>
            <div class="card"><div class="help">Creado en</div><div>{{ optional($producto->created_at)->format('Y-m-d H:i') ?? '-' }}</div></div>
            <div class="card"><div class="help">Actualizado en</div><div>{{ optional($producto->updated_at)->format('Y-m-d H:i') ?? '-' }}</div></div>
        </div>
        @if(($bitacoraProducto->count() ?? 0) === 0)
            <div class="help">Sin registros de bitacora para este producto.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Usuario</th>
                            <th>Accion</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bitacoraProducto as $log)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($log->created_at)->format('Y-m-d H:i') }}</td>
                                <td>{{ $log->usuario_nombre ?? '-' }}</td>
                                <td>{{ $log->accion }}</td>
                                <td>{{ $log->ip ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

