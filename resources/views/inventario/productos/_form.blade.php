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
    $stockLabel = 'En rango';
    if ($stockActualInventario <= (float) ($producto->stock_minimo ?? 0)) {
        $stockBadge = 'badge-danger';
        $stockLabel = 'Bajo minimo';
    } elseif ((float) ($producto->stock_maximo ?? 0) > 0 && $stockActualInventario >= (float) ($producto->stock_maximo ?? 0)) {
        $stockBadge = 'badge-warn';
        $stockLabel = 'Sobre stock';
    }
@endphp

<style>
.producto-form-shell {
    display:grid;
    gap:14px;
}
.producto-form-hero {
    padding:16px 18px;
    border:1px solid var(--line);
    border-radius:16px;
    background:linear-gradient(180deg, var(--card-1), var(--card-2));
}
.producto-form-hero strong {
    display:block;
    font-size:1.1rem;
    margin-bottom:6px;
}
.producto-form-card {
    border:1px solid var(--line);
    border-radius:16px;
    padding:16px;
    background:linear-gradient(180deg, rgba(255,255,255,.02), rgba(15,23,42,.02));
}
.producto-form-card h3 {
    margin:0 0 6px;
    font-size:1rem;
    font-weight:800;
}
.producto-form-card .page-subtitle {
    margin-bottom:12px;
}
.producto-form-section {
    border:1px solid var(--line);
    border-radius:16px;
    background:linear-gradient(180deg, var(--card-1), var(--card-2));
    overflow:hidden;
}
.producto-form-section summary {
    list-style:none;
    cursor:pointer;
    padding:16px 18px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:14px;
}
.producto-form-section summary::-webkit-details-marker {
    display:none;
}
.producto-form-section[open] summary {
    border-bottom:1px solid var(--line);
}
.producto-form-section-body {
    padding:16px 18px 18px;
}
.producto-form-inline-actions {
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    align-items:center;
}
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

<div class="producto-form-shell">
    <div class="producto-form-hero">
        <strong>{{ $isEdit ? 'Actualiza solo lo necesario' : 'Carga primero lo esencial del producto' }}</strong>
        <div class="help">
            {{ $isEdit
                ? 'Deja arriba codigo, nombre, categoria, unidad y precios. Abre las secciones inferiores solo si necesitas empaques, control de inventario, imagen o descripcion.'
                : 'Empieza con codigo, nombre, categoria, unidad y precio. Las secciones inferiores guardan funciones avanzadas como empaques, control de inventario e imagen.' }}
        </div>
    </div>

    <div class="producto-form-card">
        <h3>Datos principales</h3>
        <div class="page-subtitle">Lo minimo para crear o actualizar el producto sin perder tiempo.</div>

        <div class="grid grid-2">
            <div class="field">
                <label for="codigo">Codigo *</label>
                <div class="producto-form-inline-actions">
                    <input id="codigo" name="codigo" type="text" value="{{ old('codigo', $producto->codigo) }}" required>
                    <button type="button" class="btn" id="generar_codigo_btn">Generar</button>
                </div>
                <div class="help">Se normaliza en mayusculas y sin espacios.</div>
                @error('codigo') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="nombre">Nombre *</label>
                <input id="nombre" name="nombre" type="text" value="{{ old('nombre', $producto->nombre) }}" required>
                @error('nombre') <div class="error">{{ $message }}</div> @enderror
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
                <input id="unidad_nombre_nueva" name="unidad_nombre_nueva" type="hidden" value="{{ old('unidad_nombre_nueva') }}">
                <input id="unidad_abreviatura_nueva" name="unidad_abreviatura_nueva" type="hidden" value="{{ old('unidad_abreviatura_nueva') }}">
                <div class="help" id="unidad_nueva_preview">Nueva unidad: {{ old('unidad_nombre_nueva') ? old('unidad_nombre_nueva').' ('.old('unidad_abreviatura_nueva').')' : '-' }}</div>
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
            </div>
        </div>

        <div class="grid grid-3">
            <div class="field">
                <label for="precio_compra">Precio compra</label>
                <input id="precio_compra" name="precio_compra" type="number" step="0.0001" min="0" value="{{ $precioCompraFormulario }}" readonly>
                <div class="help">Se actualiza automaticamente con la ultima compra confirmada.</div>
            </div>
            <div class="field">
                <label for="precio_venta_minorista">Precio venta minorista</label>
                <input id="precio_venta_minorista" name="precio_venta_minorista" type="number" step="0.0001" min="0" value="{{ old('precio_venta_minorista', $producto->precio_venta_minorista ?? 0) }}">
                <div class="help" id="margen_minorista_preview">Margen: 0%</div>
            </div>
            <div class="field">
                <label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="activo" @selected(old('estado', $producto->estado ?? 'activo') === 'activo')>Activo</option>
                    <option value="inactivo" @selected(old('estado', $producto->estado) === 'inactivo')>Inactivo</option>
                    <option value="descontinuado" @selected(old('estado', $producto->estado) === 'descontinuado')>Descontinuado</option>
                </select>
            </div>
        </div>
    </div>

    <details class="producto-form-section">
        <summary>
            <div>
                <strong>Ventas y empaques</strong>
                <div class="help">Codigo de barras, contenido, mayorista, margen objetivo y presentaciones de bolsa o caja.</div>
            </div>
            <span class="badge badge-ok-soft">Opcional</span>
        </summary>
        <div class="producto-form-section-body">
            <div class="grid grid-2">
                <div class="field">
                    <label for="codigo_barras">Codigo de barras</label>
                    <input id="codigo_barras" name="codigo_barras" type="text" value="{{ old('codigo_barras', $producto->codigo_barras) }}">
                </div>
                <div class="field">
                    <label for="contenido">Contenido</label>
                    <input id="contenido" name="contenido" type="text" value="{{ old('contenido', $producto->contenido) }}" placeholder="500 g, 1 L">
                </div>
            </div>

            <div class="grid grid-4">
                <div class="field">
                    <label for="precio_venta_mayorista">Precio venta mayorista</label>
                    <input id="precio_venta_mayorista" name="precio_venta_mayorista" type="number" step="0.0001" min="0" value="{{ old('precio_venta_mayorista', $producto->precio_venta_mayorista ?? 0) }}">
                    <div class="help" id="margen_mayorista_preview">Margen: 0%</div>
                </div>
                <div class="field">
                    <label for="margen_porcentaje">Margen % (automatico)</label>
                    <input id="margen_porcentaje" name="margen_porcentaje" type="number" step="0.01" min="0" value="{{ old('margen_porcentaje', $producto->margen_porcentaje ?? 0) }}" readonly>
                </div>
                <div class="field">
                    <label for="margen_objetivo_ui">Margen % objetivo</label>
                    <input id="margen_objetivo_ui" type="number" step="0.01" min="0" value="{{ $margenObjetivoUi }}">
                    <div class="help">Solo para sugerir precios.</div>
                </div>
                <div class="field">
                    <label for="precio_sugerido_minorista">Precio sugerido</label>
                    <input id="precio_sugerido_minorista" type="text" readonly value="0.00">
                    <div class="producto-form-inline-actions" style="margin-top:6px;">
                        <button type="button" class="btn" id="aplicar_sugerido_minorista">Aplicar minorista</button>
                    </div>
                </div>
            </div>

            <div class="grid grid-2">
                <div class="producto-form-card">
                    <h3>Presentacion bolsa</h3>
                    <div class="grid grid-3">
                        <label class="check-card"><input type="checkbox" name="usar_java" value="1" @checked((bool) $usarJava)><span>Habilitar bolsa</span></label>
                        <div class="field"><label for="factor_java">Unidades por bolsa</label><input id="factor_java" name="factor_java" type="number" step="0.0001" min="1.0001" value="{{ $factorJava }}"></div>
                        <div class="field"><label for="precio_venta_java">Precio venta bolsa</label><input id="precio_venta_java" name="precio_venta_java" type="number" step="0.0001" min="0" value="{{ $precioJava }}"></div>
                    </div>
                </div>
                <div class="producto-form-card">
                    <h3>Presentacion caja</h3>
                    <div class="grid grid-3">
                        <label class="check-card"><input type="checkbox" name="usar_caja" value="1" @checked((bool) $usarCaja)><span>Habilitar caja</span></label>
                        <div class="field"><label for="factor_caja">Unidades por caja</label><input id="factor_caja" name="factor_caja" type="number" step="0.0001" min="1.0001" value="{{ $factorCaja }}"></div>
                        <div class="field"><label for="precio_venta_caja">Precio venta caja</label><input id="precio_venta_caja" name="precio_venta_caja" type="number" step="0.0001" min="0" value="{{ $precioCaja }}"></div>
                    </div>
                </div>
            </div>

            <div class="grid grid-2">
                <div class="field">
                    <label for="precio_sugerido_mayorista">Precio sugerido mayorista</label>
                    <input id="precio_sugerido_mayorista" type="text" readonly value="0.00">
                </div>
                <div class="producto-form-inline-actions" style="align-self:end; padding-bottom:4px;">
                    <button type="button" class="btn" id="aplicar_sugerido_mayorista">Aplicar mayorista</button>
                </div>
            </div>
        </div>
    </details>

    <details class="producto-form-section" open>
        <summary>
            <div>
                <strong>Inventario y control</strong>
                <div class="help">Stock, limites, alertas y controles de lote o vencimiento.</div>
            </div>
            <span class="badge {{ $stockBadge }}">{{ $stockLabel }}</span>
        </summary>
        <div class="producto-form-section-body">
            <div class="grid grid-3">
                <div class="field">
                    <label for="stock_actual_inventario_view">Stock actual</label>
                    <input id="stock_actual_inventario_view" type="text" value="{{ number_format($stockActualInventario, 4) }}" readonly>
                    <div class="help">Dato calculado desde inventario.</div>
                </div>
                <div class="field"><label for="stock_minimo">Stock minimo</label><input id="stock_minimo" name="stock_minimo" type="number" min="0" value="{{ old('stock_minimo', $producto->stock_minimo ?? 0) }}"></div>
                <div class="field"><label for="stock_maximo">Stock maximo</label><input id="stock_maximo" name="stock_maximo" type="number" min="0" value="{{ old('stock_maximo', $producto->stock_maximo ?? 9999) }}"></div>
            </div>

            <div class="grid grid-2">
                <label class="check-card"><input type="checkbox" name="control_lote" value="1" @checked(old('control_lote', $producto->control_lote))><span>Control por lote</span></label>
                <label class="check-card"><input type="checkbox" name="control_vencimiento" value="1" @checked(old('control_vencimiento', $producto->control_vencimiento))><span>Control de vencimiento</span></label>
            </div>

            @if($isEdit)
                <div class="producto-form-card">
                    <div class="row-between" style="margin-bottom:10px;">
                        <strong>Stock por almacen</strong>
                        <span class="help">Referencia rapida mientras editas</span>
                    </div>
                    @if(($stockPorAlmacen?->count() ?? 0) === 0)
                        <div class="help">Sin registros de stock por almacen.</div>
                    @else
                        <div class="table-wrap producto-form-stock-table">
                            <table>
                                <thead><tr><th>Almacen</th><th>Stock actual</th><th>Reservado</th><th>Disponible</th></tr></thead>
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
        </div>
    </details>

    <details class="producto-form-section">
        <summary>
            <div>
                <strong>Imagen y descripcion</strong>
                <div class="help">Adjunta una imagen del producto y agrega una descripcion si hace falta.</div>
            </div>
            <span class="badge badge-ok-soft">Opcional</span>
        </summary>
        <div class="producto-form-section-body">
            <div class="grid grid-2">
                <div class="field">
                    <label for="imagen_file">Imagen del producto</label>
                    <input id="imagen_file" name="imagen_file" type="file" accept="image/*">
                    <input id="imagen_base64" name="imagen_base64" type="hidden" value="{{ old('imagen_base64') }}">
                    <div class="help">PNG, JPG o WebP. Si no seleccionas una nueva, se conserva la actual.</div>
                </div>
                <div class="field">
                    <label>Vista previa</label>
                    <div class="card" style="padding:10px; min-height:110px; display:flex; align-items:center; justify-content:center;">
                        @php
                            $imagenActual = old('imagen') ? null : (!empty($producto->imagen) ? asset('storage/' . ltrim($producto->imagen, '/')) : null);
                        @endphp
                        <img id="imagen_preview" src="{{ $imagenActual ?? '' }}" alt="Vista previa" style="max-width:100%; max-height:180px; display:{{ $imagenActual ? 'block' : 'none' }}; border-radius:10px;">
                        <div id="imagen_preview_empty" class="help" style="display:{{ $imagenActual ? 'none' : 'block' }};">Sin imagen</div>
                    </div>
                </div>
            </div>

            <div class="field">
                <label for="descripcion">Descripcion</label>
                <textarea id="descripcion" name="descripcion">{{ old('descripcion', $producto->descripcion) }}</textarea>
            </div>
        </div>
    </details>

    <input type="hidden" name="impuesto_porcentaje" value="0">

    <div class="actions" style="margin-top: 12px;">
        <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Guardar cambios' : 'Guardar producto' }}</button>
        @unless($isEdit)
            <button type="submit" class="btn" name="create_another" value="1">Guardar y crear otro</button>
        @endunless
        <a href="{{ route('inventario.productos.index') }}" class="btn">Cancelar</a>
    </div>
</div>

<dialog id="modal-categoria" class="mini-modal"><div class="mini-modal-box"><div class="mini-modal-head"><div><h3>Nueva categoria</h3><div class="help">Se guardara para reutilizarla en proximos productos.</div></div></div><div class="field"><label>Nombre</label><input type="text" id="mini_categoria_nombre" value="{{ old('categoria_nombre_nueva') }}" placeholder="Ej. Golosinas premium"></div><div class="actions"><button type="button" class="btn btn-primary" data-save-mini="categoria">Guardar categoria</button><button type="button" class="btn" data-close-mini="modal-categoria">Cancelar</button></div></div></dialog>
<dialog id="modal-marca" class="mini-modal"><div class="mini-modal-box"><div class="mini-modal-head"><div><h3>Nueva marca</h3><div class="help">Se guardara y quedara disponible en el selector.</div></div></div><div class="field"><label>Nombre</label><input type="text" id="mini_marca_nombre" value="{{ old('marca_nombre_nueva') }}" placeholder="Ej. Nestle"></div><div class="actions"><button type="button" class="btn btn-primary" data-save-mini="marca">Guardar marca</button><button type="button" class="btn" data-close-mini="modal-marca">Cancelar</button></div></div></dialog>
<dialog id="modal-unidad" class="mini-modal"><div class="mini-modal-box"><div class="mini-modal-head"><div><h3>Nueva unidad</h3><div class="help">Define nombre y abreviatura para reutilizarla.</div></div></div><div class="field"><label>Nombre</label><input type="text" id="mini_unidad_nombre" value="{{ old('unidad_nombre_nueva') }}" placeholder="Ej. Unidad"></div><div class="field"><label>Abreviatura</label><input type="text" id="mini_unidad_abreviatura" value="{{ old('unidad_abreviatura_nueva') }}" placeholder="Ej. UND"></div><div class="actions"><button type="button" class="btn btn-primary" data-save-mini="unidad">Guardar unidad</button><button type="button" class="btn" data-close-mini="modal-unidad">Cancelar</button></div></div></dialog>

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
        const margenAuto = marginPct(costo, minorista);
        if (qs('margen_minorista_preview')) qs('margen_minorista_preview').textContent = 'Margen: ' + fmt(marginPct(costo, minorista)) + '%';
        if (qs('margen_mayorista_preview')) qs('margen_mayorista_preview').textContent = 'Margen: ' + fmt(marginPct(costo, mayorista)) + '%';
        if (qs('precio_sugerido_minorista')) qs('precio_sugerido_minorista').value = fmt(sugerido);
        if (qs('precio_sugerido_mayorista')) qs('precio_sugerido_mayorista').value = fmt(sugerido);
        if (qs('margen_porcentaje')) qs('margen_porcentaje').value = fmt(margenAuto);
    }
    ['precio_compra', 'precio_venta_minorista', 'precio_venta_mayorista', 'margen_objetivo_ui'].forEach((id) => qs(id)?.addEventListener('input', refreshMargenes));
    refreshMargenes();
    qs('generar_codigo_btn')?.addEventListener('click', () => {
        const nombre = (qs('nombre')?.value || '').trim().toUpperCase();
        const contenido = (qs('contenido')?.value || '').trim().toUpperCase();
        const base = (nombre + ' ' + contenido)
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^A-Z0-9]+/g, '')
            .slice(0, 10) || 'PROD';
        const sufijo = String(Date.now()).slice(-4);
        if (qs('codigo')) {
            qs('codigo').value = `${base}-${sufijo}`;
            qs('codigo').focus();
        }
    });
    qs('aplicar_sugerido_minorista')?.addEventListener('click', () => { if (qs('precio_sugerido_minorista') && qs('precio_venta_minorista')) { qs('precio_venta_minorista').value = qs('precio_sugerido_minorista').value; refreshMargenes(); } });
    qs('aplicar_sugerido_mayorista')?.addEventListener('click', () => { if (qs('precio_sugerido_mayorista') && qs('precio_venta_mayorista')) { qs('precio_venta_mayorista').value = qs('precio_sugerido_mayorista').value; refreshMargenes(); } });
    qs('imagen_file')?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file || !qs('imagen_preview')) return;
        qs('imagen_preview').src = URL.createObjectURL(file);
        qs('imagen_preview').style.display = 'block';
        if (qs('imagen_preview_empty')) qs('imagen_preview_empty').style.display = 'none';
        const reader = new FileReader();
        reader.onload = () => { if (qs('imagen_base64') && typeof reader.result === 'string') qs('imagen_base64').value = reader.result; };
        reader.readAsDataURL(file);
    });
    document.querySelectorAll('[data-open-mini-modal]').forEach((btn) => btn.addEventListener('click', () => { const dlg = qs(btn.dataset.openMiniModal); if (dlg?.showModal) { lastTrigger = btn; dlg.showModal(); dlg.querySelector('input')?.focus(); } }));
    document.querySelectorAll('[data-close-mini]').forEach((btn) => btn.addEventListener('click', () => qs(btn.dataset.closeMini)?.close()));
    document.querySelectorAll('.mini-modal').forEach((dlg) => dlg.addEventListener('close', () => lastTrigger?.focus?.()));
    function setValue(id, value) { if (qs(id)) qs(id).value = value; }
    function setPreview(id, text) { if (qs(id)) qs(id).textContent = text; }
    document.querySelector('[data-save-mini="categoria"]')?.addEventListener('click', () => { const nombre = (qs('mini_categoria_nombre')?.value || '').trim(); setValue('categoria_nombre_nueva', nombre); if (nombre) setValue('categoria_id', ''); setPreview('categoria_nueva_preview', 'Nueva categoria: ' + (nombre || '-')); qs('modal-categoria')?.close(); });
    document.querySelector('[data-save-mini="marca"]')?.addEventListener('click', () => { const nombre = (qs('mini_marca_nombre')?.value || '').trim(); setValue('marca_nombre_nueva', nombre); if (nombre) setValue('marca_id', ''); setPreview('marca_nueva_preview', 'Nueva marca: ' + (nombre || '-')); qs('modal-marca')?.close(); });
    document.querySelector('[data-save-mini="unidad"]')?.addEventListener('click', () => { const nombre = (qs('mini_unidad_nombre')?.value || '').trim(); const abrev = (qs('mini_unidad_abreviatura')?.value || '').trim(); setValue('unidad_nombre_nueva', nombre); setValue('unidad_abreviatura_nueva', abrev); if (nombre) setValue('unidad_medida_id', ''); setPreview('unidad_nueva_preview', 'Nueva unidad: ' + (nombre ? (nombre + (abrev ? ' (' + abrev + ')' : '')) : '-')); qs('modal-unidad')?.close(); });
})();
</script>
