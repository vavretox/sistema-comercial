<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Sistema Comercial') }}</title>
    <script>
        (function () {
            var saved = localStorage.getItem('tema_sistema');
            document.documentElement.setAttribute('data-theme', saved === 'claro' ? 'light' : 'dark');
        })();
    </script>
    <style>
        :root {
            --bg: #050a16;
            --panel: #0b1220;
            --card: #101a2e;
            --line: #1c2b4a;
            --line-soft: rgba(255,255,255,.06);
            --text: #e6edf8;
            --muted: #8ea0c5;
            --brand: #22c55e;
            --brand-2: #3b82f6;
            --danger: #ef4444;
            --warn: #f59e0b;
            --shadow: 0 18px 40px rgba(0,0,0,.35);
            --overlay-a: #122242;
            --overlay-b: #0a2333;
            --sidebar-bg: linear-gradient(180deg, rgba(15,23,42,.98), rgba(9,14,28,.98));
            --topbar-bg: rgba(7,11,21,.75);
            --menu-title: #6478a5;
            --menu-link: #b5c4e3;
            --topnav-link: #a9badc;
            --input-bg: rgba(255,255,255,.02);
            --btn-bg: rgba(255,255,255,.03);
            --btn-hover: rgba(59,130,246,.08);
            --card-1: rgba(16,26,46,.96);
            --card-2: rgba(12,19,34,.96);
        }
        html[data-theme="light"] {
            --bg: #eef3fb;
            --panel: #ffffff;
            --card: #ffffff;
            --line: #d8e2f0;
            --line-soft: rgba(15,23,42,.08);
            --text: #0f172a;
            --muted: #5f6f8e;
            --shadow: 0 12px 28px rgba(15,23,42,.08);
            --overlay-a: #dbeafe;
            --overlay-b: #dcfce7;
            --sidebar-bg: linear-gradient(180deg, rgba(248,250,252,.98), rgba(241,245,249,.98));
            --topbar-bg: rgba(255,255,255,.82);
            --menu-title: #64748b;
            --menu-link: #334155;
            --topnav-link: #42526b;
            --input-bg: #ffffff;
            --btn-bg: #ffffff;
            --btn-hover: rgba(59,130,246,.06);
            --card-1: rgba(255,255,255,.98);
            --card-2: rgba(248,250,252,.98);
        }

        * { box-sizing: border-box; }
        html, body { min-height: 100%; }
        body {
            margin: 0;
            font-family: Segoe UI, Arial, sans-serif;
            background:
                radial-gradient(circle at 10% -10%, var(--overlay-a), transparent 45%),
                radial-gradient(circle at 100% 0%, var(--overlay-b), transparent 35%),
                var(--bg);
            color: var(--text);
            overflow-x: hidden;
        }
        body.sidebar-open-mobile { overflow: hidden; }
        a { color: inherit; text-decoration: none; }

        .app-shell {
            display: grid;
            grid-template-columns: var(--sidebar-width, 280px) minmax(0, 1fr);
            min-height: 100vh;
            transition: grid-template-columns .22s ease;
        }
        .app-shell.sidebar-collapsed {
            --sidebar-width: 0px;
        }
        .sidebar {
            background: var(--sidebar-bg);
            border-right: 1px solid var(--line);
            width: var(--sidebar-width, 280px);
            max-width: var(--sidebar-width, 280px);
            overflow-y: auto;
            overflow-x: hidden;
            min-width: 0;
            min-height: 0;
            transition: width .22s ease, max-width .22s ease, opacity .18s ease, transform .22s ease, border-color .18s ease;
        }
        .sidebar-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, .58);
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s ease;
            z-index: 25;
            border: 0;
            padding: 0;
        }
        .app-shell.sidebar-collapsed .sidebar {
            opacity: 0;
            transform: translateX(-12px);
            pointer-events: none;
            border-right-color: transparent;
        }
        .brand { display:flex; align-items:center; gap:10px; padding:16px; border-bottom:1px solid var(--line); font-weight:700; }
        .brand .logo { width:28px; height:28px; border-radius:8px; display:grid; place-items:center; background:linear-gradient(135deg, var(--brand-2), var(--brand)); color:#fff; font-weight:800; }
        .brand span strong { color: var(--brand); }

        .user-panel { padding:16px; border-bottom:1px solid var(--line); }
        .avatar { width:40px; height:40px; border-radius:999px; background:linear-gradient(135deg,#38bdf8,#22c55e); display:grid; place-items:center; font-weight:700; margin-bottom:10px; color:#fff; }
        .user-name { font-weight:600; line-height:1.2; }
        .user-role { color: var(--muted); font-size:13px; }

        .menu-section { padding:10px 0; }
        .menu-title { color: var(--menu-title); font-size:13px; letter-spacing:.12em; font-weight:800; padding:8px 16px; text-transform:uppercase; }
        .menu-link { display:flex; align-items:center; gap:10px; padding:9px 16px; color: var(--menu-link); border-left:3px solid transparent; }
        .menu-link:hover { background: rgba(59,130,246,.08); color: var(--text); }
        .menu-link.active { background: linear-gradient(90deg, rgba(59,130,246,.18), rgba(59,130,246,.06)); color: var(--text); border-left-color: var(--brand-2); }
        .icon { width:16px; text-align:center; opacity:.9; }

        .main {
            min-width:0;
            min-height: 0;
            display: grid;
            grid-template-rows: auto minmax(0, 1fr);
            overflow: visible;
        }
        .topbar { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 14px; border-bottom:1px solid var(--line); background: var(--topbar-bg); backdrop-filter: blur(8px); position:sticky; top:0; z-index:20; }
        .topbar-context { display:grid; gap:2px; min-width:120px; }
        .topbar-area { font-weight:700; line-height:1.1; }
        .topbar-role { color: var(--muted); font-size:12px; }
        .top-nav { display:flex; flex-wrap:wrap; gap:8px; flex:1; }
        .top-nav a { color: var(--topnav-link); padding:8px 10px; border:1px solid transparent; border-radius:10px; background: rgba(255,255,255,.02); font-size:14px; }
        .top-nav a:hover, .top-nav a.active { background: rgba(59,130,246,.12); border-color: rgba(59,130,246,.22); color: var(--text); }
        .top-actions { display:flex; align-items:center; gap:8px; }
        .top-company {
            display:flex;
            align-items:center;
            gap:8px;
            padding:6px 10px;
            border:1px solid var(--line);
            border-radius:10px;
            background: rgba(255,255,255,.03);
            font-weight:700;
            white-space: nowrap;
        }
        .top-company img { width:32px; height:32px; object-fit:contain; display:block; }
        .top-company .fallback {
            width:32px; height:32px; border-radius:8px;
            display:grid; place-items:center; color:#fff;
            background:linear-gradient(135deg,#dc2626,#ef4444);
            font-size:12px; font-weight:800;
        }

        .sidebar-toggle {
            min-width: 74px;
            justify-content: center;
            font-size: 14px;
        }

        .wrap { padding:16px; width: min(100%, 1520px); margin: 0 auto; }
        .main-content {
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
        }
        .card { background: linear-gradient(180deg, var(--card-1), var(--card-2)); border:1px solid var(--line); border-radius:14px; padding:14px; box-shadow: var(--shadow); }
        .card h1, .card h2, .card h3 { line-height: 1.15; }
        .card > h1:first-child { margin-top: 0; margin-bottom: 14px; }
        .btn { display:inline-flex; align-items:center; gap:6px; border:1px solid var(--line); border-radius:10px; padding:10px 12px; cursor:pointer; background: var(--btn-bg); color: var(--text); font: inherit; font-size:14px; line-height:1; }
        .btn:hover { border-color:#2a4475; background: var(--btn-hover); }
        .btn-primary { background: linear-gradient(135deg, #0f766e, #0ea5a4); border-color: transparent; color:#fff; }
        .btn-primary:hover { background: linear-gradient(135deg, #0b625d, #0f8f8c); }
        .btn-danger { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
        html[data-theme="light"] .btn-danger { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
        .btn-link { background: transparent; padding: 0; border: none; }

        .grid { display:grid; gap:14px; }
        .grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .field label { display:block; font-size:13px; color: var(--muted); margin-bottom:6px; }
        .field input:not([type="checkbox"]):not([type="radio"]), .field select, .field textarea { width:100%; border:1px solid var(--line); color: var(--text); background: var(--input-bg); border-radius:10px; padding:10px 12px; }
        .field textarea { min-height:90px; resize:vertical; }
        .field input:not([type="checkbox"]):not([type="radio"])::placeholder, .field textarea::placeholder { color: var(--muted); opacity:.9; }
        .help { color: var(--muted); font-size:12px; }
        .error { color:#fda4af; font-size:12px; margin-top:4px; }

        .flash { padding:10px 12px; border-radius:10px; margin-bottom:14px; border:1px solid; }
        .flash-success { background: #dcfce7; color:#14532d; border-color: #86efac; }
        .flash-warning { background: #fef3c7; color:#78350f; border-color: #f59e0b; }

        table { width:100%; border-collapse: collapse; }
        th, td { border-bottom:1px solid var(--line-soft); padding:10px; text-align:left; vertical-align:top; }
        th { color: var(--muted); font-weight:600; font-size:13px; }
        .table-wrap { overflow:auto; border:1px solid var(--line); border-radius:12px; }
        .table-wrap table { border-collapse: separate; border-spacing: 0; }
        .table-wrap thead th { background: rgba(255,255,255,.015); position: sticky; top: 0; z-index: 1; }
        html[data-theme="light"] .table-wrap thead th { background: rgba(255,255,255,.95); }
        .table-wrap th:first-child, .table-wrap td:first-child { padding-left: 12px; }
        .table-wrap th:last-child, .table-wrap td:last-child { padding-right: 12px; }
        .actions { display:flex; gap:8px; flex-wrap:wrap; }
        .badge { display:inline-block; padding:4px 8px; border-radius:999px; font-size:12px; font-weight:600; }
        .badge-ok { background: #dcfce7; color:#166534; }
        .badge-off { background: #e2e8f0; color:#334155; }
        .badge-danger { background: #fee2e2; color:#991b1b; }
        .badge-warn { background: #fef3c7; color:#92400e; }
        .badge-ok-soft { background: #dbeafe; color:#1d4ed8; }
        .row-between { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
        .searchbar { display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end; }
        .searchbar > * { min-width: 0; }
        .searchbar input:not([type="checkbox"]):not([type="radio"]), .searchbar select { min-width:180px; }
        .searchbar > input,
        .searchbar > select {
            height: 42px;
            border:1px solid var(--line);
            color: var(--text);
            background: var(--input-bg);
            border-radius:10px;
            padding:10px 12px;
        }
        .searchbar > button,
        .searchbar > a.btn,
        .searchbar .btn { min-height:42px; }
        .searchbar .field { margin:0; }
        .searchbar .field input:not([type="checkbox"]):not([type="radio"]),
        .searchbar .field select { height:42px; }
        .filter-check {
            display:flex;
            align-items:center;
            gap:10px;
            min-height:42px;
            padding:0 12px;
            border:1px solid var(--line);
            border-radius:10px;
            background: var(--input-bg);
            color: var(--text);
            white-space: nowrap;
        }
        .field .filter-check {
            margin-bottom: 0;
            width: 100%;
        }
        .filter-check input[type="checkbox"] {
            width:16px;
            height:16px;
            margin:0;
            accent-color: #0ea5a4;
        }
        .filter-actions { display:flex; align-items:flex-end; gap:10px; }
        .page-header { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
        .page-header h1 { margin:0; }
        .page-subtitle { color: var(--muted); font-size:13px; margin-top:4px; }
        .pagination-compact {
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:10px;
            flex-wrap:wrap;
            margin-top:10px;
        }
        .pagination-compact-meta {
            font-size:12px;
            color: var(--muted);
        }
        .pagination-compact-links {
            display:flex;
            align-items:center;
            gap:6px;
            flex-wrap:wrap;
        }
        .page-btn {
            display:inline-flex;
            align-items:center;
            justify-content:center;
            min-width:34px;
            height:32px;
            padding:0 10px;
            border:1px solid var(--line);
            border-radius:8px;
            background: var(--btn-bg);
            color: var(--text);
            font-size:13px;
            line-height:1;
        }
        .page-btn.active {
            background: linear-gradient(135deg, #0f766e, #0ea5a4);
            border-color: transparent;
            color:#fff;
            font-weight:600;
        }
        .page-btn.disabled {
            opacity:.55;
            pointer-events:none;
        }
        .page-sep {
            color: var(--muted);
            padding:0 2px;
        }
        .mini-modal {
            width: min(720px, calc(100vw - 24px));
            max-width: calc(100vw - 24px);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 0;
            background: transparent;
        }
        .mini-modal::backdrop { background: rgba(2, 6, 23, .62); }
        .mini-modal-box {
            width: 100%;
            max-width: 100%;
            max-height: min(80vh, 760px);
            overflow: auto;
            padding: 14px 16px;
            background: linear-gradient(180deg, var(--card-1), var(--card-2));
            color: var(--text);
            border: 1px solid var(--line);
            border-radius: 16px;
            display: grid;
            gap: 12px;
            box-shadow: var(--shadow);
        }
        .mini-modal-box[style] {
            min-width: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }
        .mini-modal-box h3 { margin:0 0 4px; }
        .mini-modal-head {
            display:flex;
            justify-content:space-between;
            align-items:flex-start;
            gap:12px;
            padding-bottom:10px;
            border-bottom:1px solid var(--line-soft);
        }
        .modal-message {
            font-size: 14px;
            line-height: 1.55;
            color: var(--text);
            max-height: 48vh;
            overflow: auto;
            padding-right: 4px;
            word-break: break-word;
        }
        .modal-message.compact {
            font-size: 13px;
        }
        .stack-12 { display:grid; gap:12px; }
        .stack-14 { display:grid; gap:14px; }
        .check-card {
            display:flex;
            gap:8px;
            align-items:center;
            border:1px solid var(--line);
            padding:10px 12px;
            border-radius:10px;
            background: var(--input-bg);
        }
        .p-6 {
            background: linear-gradient(180deg, var(--card-1), var(--card-2));
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 16px;
            box-shadow: var(--shadow);
        }
        .p-6 h1 { margin: 0 0 8px; font-size: 28px; }
        .p-6 p { margin: 0; color: var(--muted); }
        .muted { color: var(--muted); }

        @media (max-width: 1200px) {
            .grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .top-company span:last-child {
                max-width: 180px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
        }
        @media (max-width: 1024px) {
            .app-shell { grid-template-columns: 1fr; min-height: 100vh; }
            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                bottom: 0;
                width: min(88vw, 320px);
                max-width: min(88vw, 320px);
                z-index: 30;
                transform: translateX(-100%);
                opacity: 0;
                pointer-events: none;
                box-shadow: var(--shadow);
            }
            .app-shell.sidebar-open-mobile .sidebar {
                transform: translateX(0);
                opacity: 1;
                pointer-events: auto;
            }
            .app-shell.sidebar-open-mobile .sidebar-backdrop {
                opacity: 1;
                pointer-events: auto;
            }
            .app-shell.sidebar-collapsed .sidebar {
                transform: translateX(-100%);
                opacity: 0;
                pointer-events: none;
                border-right-color: var(--line);
            }
            .topbar {
                position: sticky;
                top: 0;
                align-items: center;
                flex-direction: row;
                justify-content: space-between;
            }
            .top-nav {
                display: none;
            }
            .top-actions {
                width: 100%;
                justify-content: space-between;
                flex-wrap: nowrap;
            }
            .main-content {
                overflow: visible;
            }
        }
        @media (max-width: 768px) {
            .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; }
            .wrap { padding:12px; }
            .page-header,
            .row-between,
            .searchbar,
            .filter-actions {
                display: grid;
                grid-template-columns: 1fr;
                align-items: stretch;
            }
            .searchbar > input,
            .searchbar > select,
            .searchbar .field,
            .searchbar .btn,
            .actions .btn {
                width: 100%;
                min-width: 0;
            }
            .table-wrap {
                -webkit-overflow-scrolling: touch;
            }
            th, td {
                padding: 8px 10px;
                font-size: 13px;
            }
            .mini-modal {
                width: calc(100vw - 12px);
                max-width: calc(100vw - 12px);
            }
            .top-actions {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                width: 100%;
                min-width: 0;
            }
            .top-actions > * {
                min-width: 0;
            }
            .top-actions .btn,
            .top-actions form {
                width: auto;
            }
            .top-company {
                min-width: 0;
                flex: 1 1 auto;
                justify-content: center;
                overflow: hidden;
            }
            .top-company span:last-child {
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .searchbar > input,
            .searchbar > select,
            .searchbar .field input:not([type="checkbox"]):not([type="radio"]),
            .searchbar .field select {
                min-width: 0;
            }
        }
        @media (max-width: 560px) {
            .brand,
            .user-panel,
            .wrap,
            .topbar {
                padding-left: 12px;
                padding-right: 12px;
            }
            .btn {
                justify-content: center;
            }
            .top-company {
                display: none;
            }
            .sidebar-toggle {
                min-width: 0;
            }
            .pagination-compact {
                align-items: stretch;
            }
            .pagination-compact-links {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    @php
        $user = auth()->user();
        $companyName = (string) ($systemSettings['company_name'] ?? 'Sistema Comercial');
        $companyLogo = (string) ($systemSettings['logo_path'] ?? '');
        $companyShort = strtoupper(substr(trim($companyName) !== '' ? $companyName : 'SC', 0, 2));
        $isActive = fn ($patterns) => collect((array) $patterns)->contains(fn ($p) => request()->routeIs($p));
        $userType = strtoupper((string) ($user?->user_type ?? 'OPERADOR'));
        $menuConfigured = ! is_null($user?->menu_permissions);
        $menuAllowed = collect((array) ($user?->menu_permissions ?? []));
        if ($userType === 'DISTRIBUIDOR') {
            $menuAllowed = $menuAllowed->reject(fn ($permission) => $permission === 'rutas')->values();
        }
        $isAdminUser = strtoupper((string) ($user?->user_type ?? '')) === 'ADMINISTRADOR'
            || ($user?->hasRole('Administrador') ?? false)
            || ($user?->hasRole('ADMINISTRADOR') ?? false);
        $isVendorUser = strtoupper((string) ($user?->user_type ?? '')) === 'VENDEDOR'
            || strtoupper((string) ($user?->user_type ?? '')) === 'DISTRIBUIDOR'
            || ($user?->hasRole('Vendedor') ?? false)
            || ($user?->hasRole('VENDEDOR') ?? false);
        $typeLabel = match ($userType) {
            'ADMINISTRADOR' => 'Administrador',
            'VENDEDOR' => 'Vendedor',
            'DISTRIBUIDOR' => 'Vendedor ruta',
            'ALMACENES' => 'Almacenes',
            'PERSONALIZADO' => (string) ($user?->custom_user_type ?: 'Personalizado'),
            default => 'Operador',
        };
        $canMenu = function (string $key, array $legacyKeys = []) use ($isAdminUser, $menuAllowed, $menuConfigured) {
            if ($isAdminUser) {
                return true;
            }
            if (! $menuConfigured) {
                return true;
            }
            if ($menuAllowed->contains('control_total')) {
                return true;
            }
            if ($menuAllowed->contains($key)) {
                return true;
            }

            return collect($legacyKeys)->contains(fn ($legacyKey) => $menuAllowed->contains($legacyKey));
        };
        $quickLinks = collect(match ($userType) {
            'ADMINISTRADOR' => [
                ['show' => $canMenu('dashboard'), 'label' => 'Dashboard', 'route' => route('dashboard'), 'active' => $isActive('dashboard')],
                ['show' => $canMenu('inventario_stock'), 'label' => 'Inventario', 'route' => route('inventario.stock.index'), 'active' => $isActive('inventario.stock.*')],
                ['show' => $canMenu('compras'), 'label' => 'Compras', 'route' => route('compras.compras.index'), 'active' => $isActive('compras.compras.*')],
                ['show' => $canMenu('ventas'), 'label' => 'Ventas', 'route' => route('ventas.ventas.index'), 'active' => $isActive('ventas.ventas.*')],
                ['show' => $canMenu('reportes'), 'label' => 'Reportes', 'route' => route('reportes.index'), 'active' => $isActive('reportes.*')],
            ],
            'VENDEDOR' => [
                ['show' => $canMenu('dashboard'), 'label' => 'Dashboard', 'route' => route('dashboard'), 'active' => $isActive('dashboard')],
                ['show' => $canMenu('ventas'), 'label' => 'Ventas', 'route' => route('ventas.ventas.index'), 'active' => $isActive('ventas.ventas.*')],
                ['show' => $canMenu('cobranzas', ['ventas']), 'label' => 'Cobranzas', 'route' => route('ventas.cobranzas.index'), 'active' => $isActive('ventas.cobranzas.*')],
                ['show' => $canMenu('ventas_ruta', ['comercial_ruta']), 'label' => 'Ruta movil', 'route' => route('ventas.ruta.index'), 'active' => $isActive('ventas.ruta.*')],
                ['show' => $canMenu('ruta_cobranzas', ['comercial_ruta']), 'label' => 'Cobros ruta', 'route' => route('ventas.ruta-cobranzas.index'), 'active' => $isActive('ventas.ruta-cobranzas.*')],
            ],
            'DISTRIBUIDOR' => [
                ['show' => $canMenu('dashboard'), 'label' => 'Dashboard', 'route' => route('dashboard'), 'active' => $isActive('dashboard')],
                ['show' => $canMenu('ruta_clientes', ['comercial_ruta']), 'label' => 'Clientes ruta', 'route' => route('ventas.ruta-clientes.create'), 'active' => $isActive('ventas.ruta-clientes.*')],
                ['show' => $canMenu('ventas_ruta', ['comercial_ruta']), 'label' => 'Ruta movil', 'route' => route('ventas.ruta.index'), 'active' => $isActive('ventas.ruta.*')],
                ['show' => $canMenu('ruta_cobranzas', ['comercial_ruta']), 'label' => 'Cobros ruta', 'route' => route('ventas.ruta-cobranzas.index'), 'active' => $isActive('ventas.ruta-cobranzas.*')],
            ],
            'ALMACENES' => [
                ['show' => $canMenu('dashboard'), 'label' => 'Dashboard', 'route' => route('dashboard'), 'active' => $isActive('dashboard')],
                ['show' => $canMenu('inventario_productos'), 'label' => 'Productos', 'route' => route('inventario.productos.index'), 'active' => $isActive('inventario.productos.*')],
                ['show' => $canMenu('inventario_stock'), 'label' => 'Stock', 'route' => route('inventario.stock.index'), 'active' => $isActive('inventario.stock.*')],
                ['show' => $canMenu('inventario_kardex'), 'label' => 'Kardex', 'route' => route('inventario.kardex.index'), 'active' => $isActive('inventario.kardex.*')],
                ['show' => $canMenu('compras'), 'label' => 'Compras', 'route' => route('compras.compras.index'), 'active' => $isActive('compras.compras.*')],
            ],
            default => [
                ['show' => $canMenu('dashboard'), 'label' => 'Dashboard', 'route' => route('dashboard'), 'active' => $isActive('dashboard')],
                ['show' => $canMenu('inventario_stock'), 'label' => 'Inventario', 'route' => route('inventario.stock.index'), 'active' => $isActive('inventario.stock.*')],
                ['show' => $canMenu('compras'), 'label' => 'Compras', 'route' => route('compras.compras.index'), 'active' => $isActive('compras.compras.*')],
                ['show' => $canMenu('ventas'), 'label' => 'Ventas', 'route' => route('ventas.ventas.index'), 'active' => $isActive('ventas.ventas.*')],
                ['show' => $canMenu('cobranzas', ['ventas']), 'label' => 'Cobranzas', 'route' => route('ventas.cobranzas.index'), 'active' => $isActive('ventas.cobranzas.*')],
            ],
        })->filter(fn ($link) => $link['show'])->take(5)->values();
        $currentArea = match (true) {
            request()->routeIs('dashboard') => 'Inicio',
            request()->routeIs('inventario.*') => 'Inventario',
            request()->routeIs('compras.*') => 'Compras',
            request()->routeIs('ventas.ventas.*') => 'Ventas',
            request()->routeIs('ventas.devoluciones.*') => 'Cambios y devoluciones',
            request()->routeIs('ventas.cobranzas.*') => 'Cobranzas',
            request()->routeIs('ventas.ruta*') || request()->routeIs('ventas.rutas.*') => 'Ruta',
            request()->routeIs('pedidos.*') => 'Pedidos',
            request()->routeIs('comercial.clientes.*') => 'Clientes',
            request()->routeIs('comercial.proveedores.*') => 'Proveedores',
            request()->routeIs('comercial.distribucion.*') => 'Distribucion',
            request()->routeIs('caja.*') => 'Caja',
            request()->routeIs('reportes.*') => 'Reportes',
            request()->routeIs('usuarios.*') => 'Usuarios',
            request()->routeIs('configuracion.*') => 'Configuracion',
            default => 'Modulo',
        };
    @endphp
    <div class="app-shell">
        <button type="button" class="sidebar-backdrop" id="sidebar-backdrop" aria-label="Cerrar menu"></button>
        <aside class="sidebar" id="app-sidebar">
            <div class="brand">
                @if($companyLogo)
                    <img src="{{ asset('storage/' . ltrim($companyLogo, '/')) }}" alt="{{ $companyName }}" style="width:28px;height:28px;object-fit:contain;border-radius:8px;">
                @else
                    <div class="logo">{{ $companyShort }}</div>
                @endif
                <span>{{ $companyName }}</span>
            </div>

            <div class="user-panel">
                <div class="avatar">{{ strtoupper(substr($user->display_name ?? $user->name ?? $user->email ?? 'U', 0, 1)) }}</div>
                <div class="user-name">{{ $user->display_name ?? $user->name ?? 'Usuario' }}</div>
                <div class="user-role">{{ $typeLabel }}</div>
            </div>

            <div class="menu-section">
                <div class="menu-title">Principal</div>
                @if($canMenu('dashboard'))
                    <a class="menu-link {{ $isActive('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
                @endif
            </div>

            @if(! $isVendorUser)
                <div class="menu-section">
                    <div class="menu-title">Inventario</div>
                    @if($canMenu('inventario_productos'))<a class="menu-link {{ $isActive('inventario.productos.*') ? 'active' : '' }}" href="{{ route('inventario.productos.index') }}">Productos</a>@endif
                    @if($canMenu('inventario_almacenes'))<a class="menu-link {{ $isActive('inventario.almacenes.*') ? 'active' : '' }}" href="{{ route('inventario.almacenes.index') }}">Almacenes</a>@endif
                    @if($canMenu('inventario_stock'))<a class="menu-link {{ $isActive('inventario.stock.*') ? 'active' : '' }}" href="{{ route('inventario.stock.index') }}">Inventario</a>@endif
                    @if($canMenu('inventario_kardex'))<a class="menu-link {{ $isActive('inventario.kardex.*') ? 'active' : '' }}" href="{{ route('inventario.kardex.index') }}">Kardex</a>@endif
                    @if($canMenu('inventario_transferencias'))<a class="menu-link {{ $isActive('inventario.transferencias.*') ? 'active' : '' }}" href="{{ route('inventario.transferencias.index') }}">Transferencias</a>@endif
                </div>

                <div class="menu-section">
                    <div class="menu-title">Comercial Compras</div>
                    @if($canMenu('compras'))<a class="menu-link {{ $isActive('compras.compras.*') ? 'active' : '' }}" href="{{ route('compras.compras.index') }}">Compras</a>@endif
                    @if($canMenu('compras_solicitudes'))<a class="menu-link {{ $isActive('compras.solicitudes.*') ? 'active' : '' }}" href="{{ route('compras.solicitudes.index') }}">Solicitudes</a>@endif
                    @if($canMenu('comercial_proveedores'))<a class="menu-link {{ $isActive('comercial.proveedores.*') ? 'active' : '' }}" href="{{ route('comercial.proveedores.index') }}">Proveedores</a>@endif
                </div>

                <div class="menu-section">
                    <div class="menu-title">Comercial Ventas</div>
                    @if($canMenu('tablero_ventas', ['reportes']))<a class="menu-link {{ $isActive('reportes.ventas') ? 'active' : '' }}" href="{{ route('reportes.ventas') }}">Tablero Ventas</a>@endif
                    @if($canMenu('ventas'))<a class="menu-link {{ $isActive('ventas.ventas.*') ? 'active' : '' }}" href="{{ route('ventas.ventas.index') }}">Ventas</a>@endif
                    @if($canMenu('ventas'))<a class="menu-link {{ $isActive('ventas.devoluciones.*') ? 'active' : '' }}" href="{{ route('ventas.devoluciones.index') }}">Cambios y Devoluciones</a>@endif
                    @if($canMenu('cobranzas', ['ventas']))<a class="menu-link {{ $isActive('ventas.cobranzas.*') ? 'active' : '' }}" href="{{ route('ventas.cobranzas.index') }}">Cobranzas</a>@endif
                    @if($canMenu('comercial_clientes'))<a class="menu-link {{ $isActive('comercial.clientes.*') ? 'active' : '' }}" href="{{ route('comercial.clientes.index') }}">Clientes</a>@endif
                    @if($canMenu('comercial_distribucion'))<a class="menu-link {{ $isActive('comercial.distribucion.*') ? 'active' : '' }}" href="{{ route('comercial.distribucion.index') }}">Distribucion</a>@endif
                </div>
            @endif

            <div class="menu-section">
                <div class="menu-title">Comercial Ruta</div>
                @if($canMenu('ruta_clientes', ['comercial_ruta']))<a class="menu-link {{ $isActive('ventas.ruta-clientes.*') ? 'active' : '' }}" href="{{ route('ventas.ruta-clientes.create') }}">Clientes en Ruta</a>@endif
                @if($canMenu('rutas', ['comercial_ruta']))<a class="menu-link {{ $isActive('ventas.rutas.*') ? 'active' : '' }}" href="{{ route('ventas.rutas.index') }}">Rutas</a>@endif
                @if($canMenu('ruta_planificacion', ['comercial_ruta']))<a class="menu-link {{ $isActive('ventas.ruta-planificacion.*') ? 'active' : '' }}" href="{{ route('ventas.ruta-planificacion.index') }}">Planificacion</a>@endif
                @if($canMenu('ventas_ruta', ['comercial_ruta']))<a class="menu-link {{ $isActive('ventas.ruta.*') ? 'active' : '' }}" href="{{ route('ventas.ruta.index') }}">Ventas en Ruta</a>@endif
                @if($canMenu('ruta_cobranzas', ['comercial_ruta']))<a class="menu-link {{ $isActive('ventas.ruta-cobranzas.*') ? 'active' : '' }}" href="{{ route('ventas.ruta-cobranzas.index') }}">Cobranzas en Ruta</a>@endif
            </div>

            @if(! $isVendorUser)
                <div class="menu-section">
                    <div class="menu-title">Operaciones</div>
                    @if($canMenu('caja'))<a class="menu-link {{ $isActive('caja.*') ? 'active' : '' }}" href="{{ route('caja.index') }}">Caja y Arqueo</a>@endif
                </div>

                <div class="menu-section">
                    <div class="menu-title">Finanzas</div>
                    @if($canMenu('reportes'))<a class="menu-link {{ $isActive('reportes.*') ? 'active' : '' }}" href="{{ route('reportes.index') }}">Reportes</a>@endif
                </div>

                <div class="menu-section">
                    <div class="menu-title">Admin</div>
                    @if($canMenu('usuarios'))<a class="menu-link {{ $isActive('usuarios.*') ? 'active' : '' }}" href="{{ route('usuarios.index') }}">Usuarios</a>@endif
                    @if($canMenu('configuracion'))<a class="menu-link {{ $isActive('configuracion.*') ? 'active' : '' }}" href="{{ route('configuracion.index') }}">Configuracion</a>@endif
                </div>
            @endif
        </aside>

        <div class="main">
            <header class="topbar">
                <div class="topbar-context">
                    <div class="topbar-area">{{ $currentArea }}</div>
                    <div class="topbar-role">{{ $typeLabel }}</div>
                </div>
                <nav class="top-nav" aria-label="Accesos rapidos">
                    @foreach($quickLinks as $link)
                        <a class="{{ $link['active'] ? 'active' : '' }}" href="{{ $link['route'] }}">{{ $link['label'] }}</a>
                    @endforeach
                </nav>
                <div class="top-actions">
                    <button
                        type="button"
                        class="btn sidebar-toggle"
                        id="sidebar-toggle"
                        aria-controls="app-sidebar"
                        aria-expanded="true"
                        title="Ocultar menu lateral"
                    >Menu</button>
                    <div class="top-company">
                        @if($companyLogo)
                            <img src="{{ asset('storage/' . ltrim($companyLogo, '/')) }}" alt="{{ $companyName }}" onerror="this.style.display='none'; this.nextElementSibling.style.display='grid';">
                            <span class="fallback" style="display:none;">{{ $companyShort }}</span>
                        @else
                            <span class="fallback" style="display:grid;">{{ $companyShort }}</span>
                        @endif
                        <span>{{ $companyName }}</span>
                    </div>
                    <button type="button" class="btn" id="theme-toggle">Tema</button>
                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn">Salir</button>
                        </form>
                    @endauth
                </div>
            </header>

            <div class="main-content">
                <main class="wrap">
                    @if (session('success'))
                        <div class="flash flash-success">{{ session('success') }}</div>
                    @endif
                    @if (session('warning'))
                        <div class="flash flash-warning">{{ session('warning') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="flash flash-warning">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var btn = document.getElementById('theme-toggle');
            if (!btn) return;
            function sync() {
                var theme = document.documentElement.getAttribute('data-theme') || 'dark';
                btn.textContent = theme === 'light' ? 'Claro' : 'Oscuro';
                btn.title = 'Cambiar a tema ' + (theme === 'light' ? 'oscuro' : 'claro');
            }
            btn.addEventListener('click', function () {
                var current = document.documentElement.getAttribute('data-theme') || 'dark';
                var next = current === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', next);
                localStorage.setItem('tema_sistema', next === 'light' ? 'claro' : 'oscuro');
                sync();
            });
            sync();
        })();

        (function () {
            var shell = document.querySelector('.app-shell');
            var btn = document.getElementById('sidebar-toggle');
            var backdrop = document.getElementById('sidebar-backdrop');
            if (!shell || !btn) return;

            var storageKey = 'sidebar_colapsado';
            var desktopQuery = window.matchMedia('(min-width: 1025px)');

            function syncButton() {
                var collapsed = shell.classList.contains('sidebar-collapsed');
                var mobileOpen = shell.classList.contains('sidebar-open-mobile');
                btn.setAttribute('aria-expanded', desktopQuery.matches ? (collapsed ? 'false' : 'true') : (mobileOpen ? 'true' : 'false'));
                btn.title = desktopQuery.matches
                    ? (collapsed ? 'Mostrar menu lateral' : 'Ocultar menu lateral')
                    : (mobileOpen ? 'Cerrar menu lateral' : 'Abrir menu lateral');
                btn.textContent = desktopQuery.matches
                    ? (collapsed ? 'Mostrar' : 'Ocultar')
                    : (mobileOpen ? 'Cerrar menu' : 'Menu');
            }

            function applyCollapsed(collapsed) {
                if (!desktopQuery.matches) {
                    shell.classList.remove('sidebar-collapsed');
                    shell.classList.remove('sidebar-open-mobile');
                    document.body.classList.remove('sidebar-open-mobile');
                    syncButton();
                    return;
                }
                shell.classList.toggle('sidebar-collapsed', collapsed);
                shell.classList.remove('sidebar-open-mobile');
                document.body.classList.remove('sidebar-open-mobile');
                syncButton();
            }

            function setMobileOpen(open) {
                if (desktopQuery.matches) return;
                shell.classList.toggle('sidebar-open-mobile', open);
                document.body.classList.toggle('sidebar-open-mobile', open);
                syncButton();
            }

            applyCollapsed(localStorage.getItem(storageKey) === '1');

            btn.addEventListener('click', function () {
                if (!desktopQuery.matches) {
                    setMobileOpen(!shell.classList.contains('sidebar-open-mobile'));
                    return;
                }
                var collapsed = !shell.classList.contains('sidebar-collapsed');
                applyCollapsed(collapsed);
                localStorage.setItem(storageKey, collapsed ? '1' : '0');
            });

            backdrop && backdrop.addEventListener('click', function () {
                setMobileOpen(false);
            });

            window.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    setMobileOpen(false);
                }
            });

            if (typeof desktopQuery.addEventListener === 'function') {
                desktopQuery.addEventListener('change', function () {
                    applyCollapsed(localStorage.getItem(storageKey) === '1');
                });
            } else if (typeof desktopQuery.addListener === 'function') {
                desktopQuery.addListener(function () {
                    applyCollapsed(localStorage.getItem(storageKey) === '1');
                });
            }
        })();
    </script>
</body>
</html>
