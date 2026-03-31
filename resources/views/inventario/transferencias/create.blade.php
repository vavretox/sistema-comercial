@extends('layouts.app')

@section('content')
<style>
.transfer-hero {
    border:1px solid #dbe5f0;
    background:linear-gradient(135deg, #f8fbff 0%, #eef5ff 100%);
    border-radius:16px;
    padding:18px 20px;
}
.transfer-hero h2 {
    margin:0 0 6px;
    font-size:1.05rem;
}
.transfer-hero p {
    margin:0;
    color:#58708f;
    line-height:1.5;
}
.transfer-section {
    border:1px solid #e5edf5;
    border-radius:16px;
    padding:18px;
    background:#fff;
}
.transfer-section h3 {
    margin:0 0 6px;
}
.transfer-section p {
    margin:0 0 14px;
    color:#6b7f95;
    font-size:.92rem;
}
</style>
<div class="stack-14">
<div class="card">
    <div class="page-header">
        <div>
            <h1>Nueva transferencia</h1>
            <div class="page-subtitle">Registra un traslado de stock sin perderte en campos tecnicos.</div>
        </div>
        <a class="btn" href="{{ route('inventario.transferencias.index') }}">Volver</a>
    </div>

    <div class="transfer-hero" style="margin-top:14px;">
        <h2>Flujo rapido</h2>
        <p>1. Elige fecha y producto. 2. Define almacen origen y destino. 3. Revisa el stock disponible y guarda la transferencia con una descripcion clara.</p>
    </div>
</div>

    <form method="POST" action="{{ route('inventario.transferencias.store') }}" class="stack-14">
        @csrf
        <div class="transfer-section">
            <h3>Datos principales</h3>
            <p>Primero define que producto quieres mover y en que fecha.</p>
            <div class="grid grid-2">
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
                            <option value="{{ $p->id }}" @selected((string) old('producto_id') === (string) $p->id)>{{ $p->codigo }} - {{ $p->nombre }}</option>
                        @endforeach
                    </select>
                    @error('producto_id')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <div class="transfer-section">
            <h3>Movimiento</h3>
            <p>Escoge origen, destino y cantidad. El sistema te mostrara el stock disponible en origen.</p>
            <div class="grid grid-2">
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
            </div>
        </div>

        <div class="transfer-section">
            <h3>Descripcion</h3>
            <p>Explica brevemente por que se hace el movimiento. Este texto quedara como respaldo del traslado.</p>
            <div class="field">
                <label>Descripcion de transferencia</label>
                <textarea name="observacion" rows="3" required>{{ old('observacion') }}</textarea>
                <div class="help">Obligatorio. Este texto quedara en el movimiento de salida y entrada.</div>
                @error('observacion')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="actions" style="justify-content:flex-end;">
            <button class="btn btn-primary" type="submit">Guardar transferencia</button>
        </div>
    </form>
</div>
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

