@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1>Nueva transferencia</h1>
            <div class="page-subtitle">Mover stock entre almacenes con descripcion obligatoria</div>
        </div>
        <a class="btn" href="{{ route('inventario.transferencias.index') }}">Volver</a>
    </div>

    <form method="POST" action="{{ route('inventario.transferencias.store') }}" class="grid grid-2">
        @csrf
        <div class="field">
            <label>Fecha</label>
            <input type="date" name="fecha" value="{{ old('fecha', now()->toDateString()) }}" required>
            @error('fecha')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
            <label>Producto</label>
            <select name="producto_id" id="producto_id" required>
                <option value="">Seleccione</option>
                @foreach($productos as $p)
                    <option value="{{ $p->id }}" @selected((string) old('producto_id') === (string) $p->id)>{{ $p->sku }} - {{ $p->nombre }}</option>
                @endforeach
            </select>
            @error('producto_id')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
            <label>Almacen origen</label>
            <select name="almacen_origen_id" id="almacen_origen_id" required>
                <option value="">Seleccione</option>
                @foreach($almacenes as $a)
                    <option value="{{ $a->id }}" @selected((string) old('almacen_origen_id') === (string) $a->id)>{{ $a->nombre }}</option>
                @endforeach
            </select>
            @error('almacen_origen_id')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
            <label>Almacen destino</label>
            <select name="almacen_destino_id" required>
                <option value="">Seleccione</option>
                @foreach($almacenes as $a)
                    <option value="{{ $a->id }}" @selected((string) old('almacen_destino_id') === (string) $a->id)>{{ $a->nombre }}</option>
                @endforeach
            </select>
            @error('almacen_destino_id')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
            <label>Cantidad</label>
            <input type="number" name="cantidad" step="0.0001" min="0.0001" value="{{ old('cantidad') }}" required>
            <div class="help" id="stock-ayuda">Seleccione producto y almacen origen para ver stock disponible.</div>
            @error('cantidad')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field" style="grid-column: 1 / -1;">
            <label>Descripcion de transferencia</label>
            <textarea name="observacion" rows="3" required>{{ old('observacion') }}</textarea>
            <div class="help">Obligatorio. Este texto quedara en el movimiento de salida/entrada.</div>
            @error('observacion')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="actions" style="grid-column: 1 / -1; justify-content:flex-end;">
            <button class="btn btn-primary" type="submit">Guardar transferencia</button>
        </div>
    </form>
</div>

<script>
(() => {
    const stockMap = @json($stocks);
    const producto = document.getElementById('producto_id');
    const origen = document.getElementById('almacen_origen_id');
    const help = document.getElementById('stock-ayuda');

    const refresh = () => {
        const p = producto?.value || '';
        const a = origen?.value || '';
        if (!p || !a) {
            help.textContent = 'Seleccione producto y almacen origen para ver stock disponible.';
            return;
        }
        const key = p + '-' + a;
        const stock = Number(stockMap[key] || 0);
        help.textContent = 'Stock disponible en origen: ' + stock.toFixed(4);
    };

    producto?.addEventListener('change', refresh);
    origen?.addEventListener('change', refresh);
    refresh();
})();
</script>
@endsection
