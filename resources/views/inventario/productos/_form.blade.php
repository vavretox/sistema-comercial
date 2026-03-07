@php
    $isEdit = isset($producto) && $producto->exists;
    $stockActualInventario = (float) ($stockActualInventario ?? 0);
    $ultimoPrecioCompra = isset($ultimoPrecioCompra) && $ultimoPrecioCompra !== null ? (float) $ultimoPrecioCompra : null;
    $precioCompraFormulario = old('precio_compra', $ultimoPrecioCompra ?? $producto->precio_compra ?? 0);
    $stockPorAlmacen = $stockPorAlmacen ?? collect();
    $margenObjetivoUi = old('margen_objetivo_ui', $producto->margen_porcentaje ?? 0);
    $presentacionesProducto = $producto->relationLoaded('presentaciones') ? $producto->presentaciones : collect();
    $presentacionBolsa = $presentacionesProducto->first(fn ($p) => $p->codigo === 'java' && $p->activo);
    $presentacionCaja = $presentacionesProducto->first(fn ($p) => $p->codigo === 'caja' && $p->activo);
    $usarJava = old('usar_java', $presentacionBolsa ? 1 : 0);
    $usarCaja = old('usar_caja', $presentacionCaja ? 1 : 0);
    $factorJava = old('factor_java', $presentacionBolsa?->factor_unidades);
    $factorCaja = old('factor_caja', $presentacionCaja?->factor_unidades);
    $precioJava = old('precio_venta_java', $presentacionBolsa?->precio_venta_referencia);
    $precioCaja = old('precio_venta_caja', $presentacionCaja?->precio_venta_referencia);
    $stockBadge = 'badge-ok-soft';
    $stockLabel = 'Normal';
    if ($stockActualInventario <= (float) ($producto->stock_minimo ?? 0)) {
        $stockBadge = 'badge-danger';
        $stockLabel = 'Bajo minimo';
    } elseif ((float) ($producto->stock_maximo ?? 0) > 0 && $stockActualInventario >= (float) ($producto->stock_maximo ?? 0)) {
        $stockBadge = 'badge-warn';
        $stockLabel = 'Sobre stock';
    }
@endphp

<div class="stack-14">
    <div class="grid grid-2">
        <div class="field">
            <label for="sku">SKU *</label>
            <input id="sku" name="sku" type="text" value="{{ old('sku', $producto->sku) }}" required>
            <div class="help">Se normaliza en mayusculas y sin espacios.</div>
            @error('sku') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="codigo_barras">Codigo de barras</label>
            <input id="codigo_barras" name="codigo_barras" type="text" value="{{ old('codigo_barras', $producto->codigo_barras) }}">
            @error('codigo_barras') <div class="error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="grid grid-3">
        <label class="check-card">
            <input type="checkbox" name="usar_java" value="1" @checked((bool) $usarJava)>
            <span>Habilitar bolsa</span>
        </label>
        <div class="field">
            <label for="factor_java">Unidades por bolsa</label>
            <input id="factor_java" name="factor_java" type="number" step="0.0001" min="1.0001" value="{{ $factorJava }}">
            @error('factor_java') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="precio_venta_java">Precio venta bolsa</label>
            <input id="precio_venta_java" name="precio_venta_java" type="number" step="0.0001" min="0" value="{{ $precioJava }}">
            @error('precio_venta_java') <div class="error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="grid grid-3">
        <label class="check-card">
            <input type="checkbox" name="usar_caja" value="1" @checked((bool) $usarCaja)>
            <span>Habilitar caja</span>
        </label>
        <div class="field">
            <label for="factor_caja">Unidades por caja</label>
            <input id="factor_caja" name="factor_caja" type="number" step="0.0001" min="1.0001" value="{{ $factorCaja }}">
            @error('factor_caja') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="precio_venta_caja">Precio venta caja</label>
            <input id="precio_venta_caja" name="precio_venta_caja" type="number" step="0.0001" min="0" value="{{ $precioCaja }}">
            @error('precio_venta_caja') <div class="error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="grid grid-2">
        <div class="field">
            <label for="nombre">Nombre *</label>
            <input id="nombre" name="nombre" type="text" value="{{ old('nombre', $producto->nombre) }}" required>
            @error('nombre') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="contenido">Contenido</label>
            <input id="contenido" name="contenido" type="text" value="{{ old('contenido', $producto->contenido) }}" placeholder="500g, 1L">
            @error('contenido') <div class="error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="grid grid-3">
        <div class="field">
            <div class="row-between" style="gap:8px;">
                <label for="categoria_id" style="margin:0;">Categoria *</label>
                <button type="button" class="btn" data-open-mini-modal="modal-categoria">+ Categoria</button>
            </div>
            <select id="categoria_id" name="categoria_id">
                <option value="">Seleccione...</option>
                @foreach($categorias as $categoria)
                    <option value="{{ $categoria->id }}" @selected((string) old('categoria_id', $producto->categoria_id) === (string) $categoria->id)>{{ $categoria->nombre }}</option>
                @endforeach
            </select>
            @error('categoria_id') <div class="error">{{ $message }}</div> @enderror
            <input id="categoria_nombre_nueva" name="categoria_nombre_nueva" type="hidden" value="{{ old('categoria_nombre_nueva') }}">
            <div class="help" id="categoria_nueva_preview">Nueva categoria: {{ old('categoria_nombre_nueva') ?: '-' }}</div>
            @error('categoria_nombre_nueva') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <div class="row-between" style="gap:8px;">
                <label for="marca_id" style="margin:0;">Marca</label>
                <button type="button" class="btn" data-open-mini-modal="modal-marca">+ Marca</button>
            </div>
            <select id="marca_id" name="marca_id">
                <option value="">Sin marca</option>
                @foreach($marcas as $marca)
                    <option value="{{ $marca->id }}" @selected((string) old('marca_id', $producto->marca_id) === (string) $marca->id)>{{ $marca->nombre }}</option>
                @endforeach
            </select>
            @error('marca_id') <div class="error">{{ $message }}</div> @enderror
            <input id="marca_nombre_nueva" name="marca_nombre_nueva" type="hidden" value="{{ old('marca_nombre_nueva') }}">
            <div class="help" id="marca_nueva_preview">Nueva marca: {{ old('marca_nombre_nueva') ?: '-' }}</div>
            @error('marca_nombre_nueva') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <div class="row-between" style="gap:8px;">
                <label for="unidad_medida_id" style="margin:0;">Unidad *</label>
                <button type="button" class="btn" data-open-mini-modal="modal-unidad">+ Unidad</button>
            </div>
            <select id="unidad_medida_id" name="unidad_medida_id">
                <option value="">Seleccione...</option>
                @foreach($unidades as $unidad)
                    <option value="{{ $unidad->id }}" @selected((string) old('unidad_medida_id', $producto->unidad_medida_id) === (string) $unidad->id)>{{ $unidad->nombre }} ({{ $unidad->abreviatura }})</option>
                @endforeach
            </select>
            @error('unidad_medida_id') <div class="error">{{ $message }}</div> @enderror
            <div class="help">Puedes crear una nueva unidad desde el boton + Unidad.</div>
            <input id="unidad_nombre_nueva" name="unidad_nombre_nueva" type="hidden" value="{{ old('unidad_nombre_nueva') }}">
            <input id="unidad_abreviatura_nueva" name="unidad_abreviatura_nueva" type="hidden" value="{{ old('unidad_abreviatura_nueva') }}">
            <div class="help" id="unidad_nueva_preview">Nueva unidad: {{ old('unidad_nombre_nueva') ? old('unidad_nombre_nueva').' ('.old('unidad_abreviatura_nueva').')' : '-' }}</div>
            @error('unidad_nombre_nueva') <div class="error">{{ $message }}</div> @enderror
            @error('unidad_abreviatura_nueva') <div class="error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="grid grid-3">
        <div class="field">
            <label for="precio_compra">Precio compra</label>
            <input id="precio_compra" name="precio_compra" type="number" step="0.0001" min="0" value="{{ $precioCompraFormulario }}" readonly>
            <div class="help">Se actualiza automaticamente con la ultima compra confirmada.</div>
            @error('precio_compra') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="precio_venta_minorista">Precio venta minorista</label>
            <input id="precio_venta_minorista" name="precio_venta_minorista" type="number" step="0.0001" min="0" value="{{ old('precio_venta_minorista', $producto->precio_venta_minorista ?? 0) }}">
            <div class="help" id="margen_minorista_preview">Margen: 0%</div>
            @error('precio_venta_minorista') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="precio_venta_mayorista">Precio venta mayorista</label>
            <input id="precio_venta_mayorista" name="precio_venta_mayorista" type="number" step="0.0001" min="0" value="{{ old('precio_venta_mayorista', $producto->precio_venta_mayorista ?? 0) }}">
            <div class="help" id="margen_mayorista_preview">Margen: 0%</div>
            @error('precio_venta_mayorista') <div class="error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="grid grid-4">
        <div class="field">
            <label for="margen_porcentaje">Margen % (automatico)</label>
            <input id="margen_porcentaje" name="margen_porcentaje" type="number" step="0.01" min="0" value="{{ old('margen_porcentaje', $producto->margen_porcentaje ?? 0) }}" readonly>
            @error('margen_porcentaje') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="margen_objetivo_ui">Margen % objetivo</label>
            <input id="margen_objetivo_ui" type="number" step="0.01" min="0" value="{{ $margenObjetivoUi }}">
            <div class="help">Usado para calcular precio sugerido (no se guarda directamente)</div>
        </div>
        <div class="field">
            <label for="precio_sugerido_minorista">Precio sugerido (minorista)</label>
            <input id="precio_sugerido_minorista" type="text" readonly value="0.00">
            <div class="actions" style="margin-top:6px;">
                <button type="button" class="btn" id="aplicar_sugerido_minorista">Aplicar a minorista</button>
            </div>
        </div>
        <div class="field">
            <label for="precio_sugerido_mayorista">Precio sugerido (mayorista)</label>
            <input id="precio_sugerido_mayorista" type="text" readonly value="0.00">
            <div class="actions" style="margin-top:6px;">
                <button type="button" class="btn" id="aplicar_sugerido_mayorista">Aplicar a mayorista</button>
            </div>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="field">
            <label for="stock_actual_inventario_view">Stock actual (Inventario)</label>
            <input id="stock_actual_inventario_view" type="text" value="{{ number_format($stockActualInventario, 4) }}" readonly>
            <div class="help">Dato calculado desde inventario (solo lectura)</div>
        </div>
        <div class="field">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="activo" @selected(old('estado', $producto->estado ?? 'activo') === 'activo')>Activo</option>
                <option value="inactivo" @selected(old('estado', $producto->estado) === 'inactivo')>Inactivo</option>
                <option value="descontinuado" @selected(old('estado', $producto->estado) === 'descontinuado')>Descontinuado</option>
            </select>
            @error('estado') <div class="error">{{ $message }}</div> @enderror
        </div>
    </div>
    <input type="hidden" name="impuesto_porcentaje" value="0">

    <div class="grid grid-3">
        <div class="field">
            <label for="stock_minimo">Stock minimo</label>
            <input id="stock_minimo" name="stock_minimo" type="number" min="0" value="{{ old('stock_minimo', $producto->stock_minimo ?? 0) }}">
            @error('stock_minimo') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="stock_maximo">Stock maximo</label>
            <input id="stock_maximo" name="stock_maximo" type="number" min="0" value="{{ old('stock_maximo', $producto->stock_maximo ?? 9999) }}">
            @error('stock_maximo') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>Alerta de stock</label>
            <div style="padding-top:10px;">
                <span class="badge {{ $stockBadge }}">{{ $stockLabel }}</span>
            </div>
        </div>
    </div>

    <div class="grid grid-2">
        <label class="check-card">
            <input type="checkbox" name="control_lote" value="1" @checked(old('control_lote', $producto->control_lote))>
            <span>Control por lote</span>
        </label>
        <label class="check-card">
            <input type="checkbox" name="control_vencimiento" value="1" @checked(old('control_vencimiento', $producto->control_vencimiento))>
            <span>Control de vencimiento</span>
        </label>
    </div>

    <div class="grid grid-2">
        <div class="field">
            <label for="imagen_file">Imagen del producto</label>
            <input id="imagen_file" name="imagen_file" type="file" accept="image/*">
            <input id="imagen_base64" name="imagen_base64" type="hidden" value="{{ old('imagen_base64') }}">
            <div class="help">PNG/JPG/WebP, max 2MB. Si no seleccionas una nueva, se conserva la actual.</div>
            @error('imagen_file') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>Vista previa</label>
            <div class="card" style="padding:10px; min-height:110px; display:flex; align-items:center; justify-content:center;">
                @php
                    $imagenActual = old('imagen')
                        ? null
                        : (!empty($producto->imagen) ? asset('storage/' . ltrim($producto->imagen, '/')) : null);
                @endphp
                <img id="imagen_preview" src="{{ $imagenActual ?? '' }}" alt="Vista previa" style="max-width:100%; max-height:180px; display:{{ $imagenActual ? 'block' : 'none' }}; border-radius:10px;">
                <div id="imagen_preview_empty" class="help" style="display:{{ $imagenActual ? 'none' : 'block' }};">Sin imagen</div>
            </div>
        </div>
    </div>

    @if($isEdit)
        <div class="card">
            <div class="row-between" style="margin-bottom:10px;">
                <strong>Stock por almacen (solo lectura)</strong>
                <span class="help">Referencia rapida para editar producto sin salir de la pantalla</span>
            </div>
            @if(($stockPorAlmacen?->count() ?? 0) === 0)
                <div class="help">Sin registros de stock por almacen.</div>
            @else
                <div class="table-wrap producto-form-stock-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Almacen</th>
                                <th>Stock actual</th>
                                <th>Reservado</th>
                                <th>Disponible</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($stockPorAlmacen as $stock)
                                <tr>
                                    <td>{{ $stock->almacen->nombre ?? '-' }}</td>
                                    <td>{{ number_format((float) $stock->stock_actual, 4) }}</td>
                                    <td>{{ number_format((float) $stock->stock_reservado, 4) }}</td>
                                    <td>{{ number_format((float) $stock->stock_actual - (float) $stock->stock_reservado, 4) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    <div class="field">
        <label for="descripcion">Descripcion</label>
        <textarea id="descripcion" name="descripcion">{{ old('descripcion', $producto->descripcion) }}</textarea>
        @error('descripcion') <div class="error">{{ $message }}</div> @enderror
    </div>

    <div class="actions" style="margin-top: 12px;">
        <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Guardar cambios' : 'Guardar producto' }}</button>
        <a href="{{ route('inventario.productos.index') }}" class="btn">Cancelar</a>
    </div>
</div>

<dialog id="modal-categoria" class="mini-modal">
    <div class="mini-modal-box">
        <div class="mini-modal-head">
            <div>
                <h3>Nueva categoria</h3>
                <div class="help">Se guardara para reutilizarla en proximos productos.</div>
            </div>
        </div>
        <div class="field"><label>Nombre</label><input type="text" id="mini_categoria_nombre" value="{{ old('categoria_nombre_nueva') }}" placeholder="Ej. Golosinas premium"></div>
        <div class="actions"><button type="button" class="btn btn-primary" data-save-mini="categoria">Guardar categoria</button><button type="button" class="btn" data-close-mini="modal-categoria">Cancelar</button></div>
    </div>
</dialog>

<dialog id="modal-marca" class="mini-modal">
    <div class="mini-modal-box">
        <div class="mini-modal-head">
            <div>
                <h3>Nueva marca</h3>
                <div class="help">Se guardara y quedara disponible en el selector.</div>
            </div>
        </div>
        <div class="field"><label>Nombre</label><input type="text" id="mini_marca_nombre" value="{{ old('marca_nombre_nueva') }}" placeholder="Ej. Nestle"></div>
        <div class="actions"><button type="button" class="btn btn-primary" data-save-mini="marca">Guardar marca</button><button type="button" class="btn" data-close-mini="modal-marca">Cancelar</button></div>
    </div>
</dialog>

<dialog id="modal-unidad" class="mini-modal">
    <div class="mini-modal-box">
        <div class="mini-modal-head">
            <div>
                <h3>Nueva unidad</h3>
                <div class="help">Define nombre y abreviatura para reutilizarla.</div>
            </div>
        </div>
        <div class="field"><label>Nombre</label><input type="text" id="mini_unidad_nombre" value="{{ old('unidad_nombre_nueva') }}" placeholder="Ej. Unidad"></div>
        <div class="field"><label>Abreviatura</label><input type="text" id="mini_unidad_abreviatura" value="{{ old('unidad_abreviatura_nueva') }}" placeholder="Ej. UND"></div>
        <div class="actions"><button type="button" class="btn btn-primary" data-save-mini="unidad">Guardar unidad</button><button type="button" class="btn" data-close-mini="modal-unidad">Cancelar</button></div>
    </div>
</dialog>

<style>
.mini-modal { border:1px solid var(--line); border-radius:14px; padding:0; background:transparent; }
.mini-modal::backdrop { background: rgba(2, 6, 23, .55); }
.mini-modal-box { min-width:360px; max-width:94vw; padding:16px; background:linear-gradient(180deg, var(--card-1), var(--card-2)); color:var(--text); border:1px solid var(--line); border-radius:14px; display:grid; gap:12px; box-shadow:var(--shadow); }
.mini-modal-box h3 { margin:0 0 4px; }
.mini-modal-head { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; padding-bottom:10px; border-bottom:1px solid var(--line-soft); }
.mini-modal .actions { justify-content:flex-end; padding-top:6px; }
@media (max-width: 768px) {
    .producto-form-stock-table table { min-width: 560px; }
}
</style>
<script>
(() => {
    let lastTrigger = null;
    const qs = (id) => document.getElementById(id);
    const toNum = (v) => { const n = parseFloat(v); return Number.isFinite(n) ? n : 0; };
    const fmt = (n) => (Math.round(n * 100) / 100).toFixed(2);
    const marginPct = (costo, venta) => costo > 0 ? (((venta - costo) / costo) * 100) : 0;

    function refreshMargenes() {
        const costo = toNum(qs('precio_compra')?.value);
        const minorista = toNum(qs('precio_venta_minorista')?.value);
        const mayorista = toNum(qs('precio_venta_mayorista')?.value);
        const margenObjetivo = toNum(qs('margen_objetivo_ui')?.value);
        const sugerido = costo > 0 ? (costo * (1 + (margenObjetivo / 100))) : 0;
        const sugeridoMayor = costo > 0 ? (costo * (1 + (margenObjetivo / 100))) : 0;
        const margenAuto = marginPct(costo, minorista);

        const pm = qs('margen_minorista_preview');
        const pM = qs('margen_mayorista_preview');
        const sug = qs('precio_sugerido_minorista');
        const sugMay = qs('precio_sugerido_mayorista');
        const margenField = qs('margen_porcentaje');
        if (pm) pm.textContent = 'Margen: ' + fmt(marginPct(costo, minorista)) + '%';
        if (pM) pM.textContent = 'Margen: ' + fmt(marginPct(costo, mayorista)) + '%';
        if (sug) sug.value = fmt(sugerido);
        if (sugMay) sugMay.value = fmt(sugeridoMayor);
        if (margenField) margenField.value = fmt(margenAuto);
    }

    ['precio_compra', 'precio_venta_minorista', 'precio_venta_mayorista', 'margen_objetivo_ui'].forEach((id) => {
        qs(id)?.addEventListener('input', refreshMargenes);
    });
    refreshMargenes();

    qs('aplicar_sugerido_minorista')?.addEventListener('click', () => {
        const sug = qs('precio_sugerido_minorista');
        const target = qs('precio_venta_minorista');
        if (sug && target) {
            target.value = sug.value;
            refreshMargenes();
            target.focus();
        }
    });
    qs('aplicar_sugerido_mayorista')?.addEventListener('click', () => {
        const sug = qs('precio_sugerido_mayorista');
        const target = qs('precio_venta_mayorista');
        if (sug && target) {
            target.value = sug.value;
            refreshMargenes();
            target.focus();
        }
    });

    qs('imagen_file')?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        const img = qs('imagen_preview');
        const empty = qs('imagen_preview_empty');
        const b64 = qs('imagen_base64');
        if (!file || !img) return;
        const url = URL.createObjectURL(file);
        img.src = url;
        img.style.display = 'block';
        if (empty) empty.style.display = 'none';

        const reader = new FileReader();
        reader.onload = () => {
            if (b64 && typeof reader.result === 'string') {
                b64.value = reader.result;
            }
        };
        reader.readAsDataURL(file);
    });

    document.querySelectorAll('[data-open-mini-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dlg = qs(btn.dataset.openMiniModal);
            if (dlg?.showModal) {
                lastTrigger = btn;
                dlg.showModal();
                const firstInput = dlg.querySelector('input');
                if (firstInput) setTimeout(() => firstInput.focus(), 0);
            }
        });
    });

    document.querySelectorAll('[data-close-mini]').forEach((btn) => {
        btn.addEventListener('click', () => qs(btn.dataset.closeMini)?.close());
    });
    document.querySelectorAll('.mini-modal').forEach((dlg) => {
        dlg.addEventListener('close', () => lastTrigger?.focus?.());
    });

    function setValue(id, value) { const el = qs(id); if (el) el.value = value; }
    function setPreview(id, text) { const el = qs(id); if (el) el.textContent = text; }

    document.querySelector('[data-save-mini="categoria"]')?.addEventListener('click', () => {
        const nombre = (qs('mini_categoria_nombre')?.value || '').trim();
        setValue('categoria_nombre_nueva', nombre);
        if (nombre) setValue('categoria_id', '');
        setPreview('categoria_nueva_preview', 'Nueva categoria: ' + (nombre || '-'));
        qs('modal-categoria')?.close();
    });
    document.querySelector('[data-save-mini="marca"]')?.addEventListener('click', () => {
        const nombre = (qs('mini_marca_nombre')?.value || '').trim();
        setValue('marca_nombre_nueva', nombre);
        if (nombre) setValue('marca_id', '');
        setPreview('marca_nueva_preview', 'Nueva marca: ' + (nombre || '-'));
        qs('modal-marca')?.close();
    });
    document.querySelector('[data-save-mini="unidad"]')?.addEventListener('click', () => {
        const nombre = (qs('mini_unidad_nombre')?.value || '').trim();
        const abrev = (qs('mini_unidad_abreviatura')?.value || '').trim();
        setValue('unidad_nombre_nueva', nombre);
        setValue('unidad_abreviatura_nueva', abrev);
        if (nombre) setValue('unidad_medida_id', '');
        setPreview('unidad_nueva_preview', 'Nueva unidad: ' + (nombre ? (nombre + (abrev ? ' (' + abrev + ')' : '')) : '-'));
        qs('modal-unidad')?.close();
    });
})();
</script>
