@extends('layouts.app')

@section('content')
<div class="route-mobile-page">
    <div class="card route-mobile-card">
        <div class="route-mobile-hero">
            <div>
                <div class="route-mobile-kicker">Modo vendedor</div>
                <h1 style="margin:0;">Clientes en Ruta</h1>
                <div class="route-mobile-subtitle">Primero busca si el cliente ya existe en tu ruta. Si no aparece, desde aqui mismo lo registras.</div>
                @if(!$isAdmin)
                    <div class="route-route-chip">
                        Ruta: {{ $rutaVendedor?->codigo ? ($rutaVendedor->codigo . ' - ' . $rutaVendedor->nombre) : 'SIN RUTA ASIGNADA' }}
                    </div>
                @endif
            </div>
        </div>

        <section class="route-mobile-panel">
            <div class="route-mobile-panel-title">Buscar cliente existente</div>
            <form method="GET" class="searchbar route-client-search" id="route-client-search-form" autocomplete="off">
                <div class="route-search-box">
                    <input name="q" id="route-client-search-input" value="{{ $q ?? '' }}" placeholder="Nombre, empresa, CI, NIT o telefono">
                    <div class="route-search-suggestions" id="route-client-suggestions"></div>
                </div>
                <button class="btn route-soft-btn" type="submit">Buscar</button>
                <a class="btn route-soft-btn" href="{{ route('ventas.ruta-clientes.create') }}">Limpiar</a>
            </form>
            <div class="help">Busca antes de crear para evitar clientes duplicados en ruta.</div>
        </section>

        @if(($q ?? '') !== '')
            <section class="route-mobile-panel">
                <div class="route-mobile-panel-title">Resultados</div>
                @if($clientesEncontrados->isNotEmpty())
                    <div class="stack-12">
                        @foreach($clientesEncontrados as $clienteEncontrado)
                            <article class="card route-client-item" style="padding:12px;">
                                <div class="row-between route-client-row">
                                    <div>
                                        <strong class="route-client-name">{{ $clienteEncontrado->nombre }}</strong>
                                        <div class="help">
                                            Ruta: {{ $clienteEncontrado->ruta_codigo ?: ($clienteEncontrado->rutaVenta?->codigo ?? '-') }}
                                            @if($clienteEncontrado->company_name)
                                                | Empresa: {{ $clienteEncontrado->company_name }}
                                            @endif
                                            | Tel: {{ $clienteEncontrado->telefono ?: '-' }}
                                        </div>
                                    </div>
                                    <span class="badge badge-ok-soft">EXISTE</span>
                                </div>
                                <div class="actions route-mobile-actions" style="margin-top:10px;">
                                    <a class="btn route-soft-btn" href="{{ route('ventas.ruta-clientes.show', $clienteEncontrado) }}">Ver cliente</a>
                                    <a class="btn btn-primary" href="{{ route('ventas.ruta.create', $clienteEncontrado) }}">Abrir venta</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <div class="actions route-mobile-actions" style="margin-top:12px;">
                        <a class="btn route-soft-btn" href="{{ route('ventas.ruta-clientes.create', ['q' => $q, 'nuevo' => 1]) }}">No es este cliente, registrar nuevo</a>
                    </div>
                @else
                    <div class="help">No se encontraron coincidencias para esta busqueda. Puedes registrar el cliente nuevo debajo.</div>
                    <div class="actions route-mobile-actions" style="margin-top:12px;">
                        <a class="btn btn-primary" href="{{ route('ventas.ruta-clientes.create', ['q' => $q, 'nuevo' => 1]) }}">Nuevo cliente</a>
                    </div>
                @endif
            </section>
        @endif

        @if($mostrarFormulario)
            <section class="route-mobile-panel">
                <div class="route-mobile-panel-title">Registrar cliente nuevo</div>
                <form method="POST" action="{{ route('ventas.ruta-clientes.store') }}" class="stack-14">
                    @csrf
                    @include('ventas.ruta_movil._cliente_form', [
                        'submitLabel' => 'Guardar cliente',
                        'cancelRoute' => route('ventas.ruta.index'),
                        'mostrarIndicadores' => false,
                        'showSaveAndSell' => true,
                    ])
                </form>
            </section>
        @elseif(($q ?? '') === '')
            <section class="route-mobile-panel">
                <div class="help">Busca un cliente existente para continuar. Si no aparece, se habilitara el boton para crear uno nuevo.</div>
            </section>
        @endif
    </div>
</div>
@include('ventas.ruta_movil._mobile_theme')
<script>
(() => {
    const input = document.getElementById('route-client-search-input');
    const box = document.getElementById('route-client-suggestions');
    const form = document.getElementById('route-client-search-form');
    let timer = null;

    async function loadSuggestions(query) {
        if (!query || !box) {
            if (box) {
                box.style.display = 'none';
                box.innerHTML = '';
            }
            return;
        }

        const url = `{{ route('ventas.ruta.sugerencias.clientes') }}?q=${encodeURIComponent(query)}`;
        const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await response.json();

        if (!Array.isArray(data) || data.length === 0) {
            box.style.display = 'none';
            box.innerHTML = '';
            return;
        }

        box.innerHTML = data.map((item) => `<button type="button" data-name="${item.nombre}">${item.nombre}</button>`).join('');
        box.style.display = 'block';

        box.querySelectorAll('button').forEach((btn) => {
            btn.addEventListener('click', () => {
                input.value = btn.dataset.name || '';
                box.style.display = 'none';
                form.submit();
            });
        });
    }

    input?.addEventListener('input', () => {
        clearTimeout(timer);
        const value = input.value.trim();
        timer = setTimeout(() => loadSuggestions(value), 180);
    });

    document.addEventListener('click', (e) => {
        if (box && !box.contains(e.target) && e.target !== input) {
            box.style.display = 'none';
        }
    });
})();
</script>
@endsection
