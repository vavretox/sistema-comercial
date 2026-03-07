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
            --bg: #07101f;
            --card: #101a2e;
            --line: #223354;
            --text: #e6edf8;
            --muted: #92a3c6;
            --input: rgba(255,255,255,.03);
            --shadow: 0 18px 40px rgba(0,0,0,.35);
            --overlay-a: #112142;
            --overlay-b: #0b2438;
        }
        html[data-theme="light"] {
            --bg: #eef3fb;
            --card: #ffffff;
            --line: #d7e1ef;
            --text: #0f172a;
            --muted: #64748b;
            --input: #ffffff;
            --shadow: 0 12px 28px rgba(15,23,42,.08);
            --overlay-a: #dbeafe;
            --overlay-b: #dcfce7;
        }
        * { box-sizing: border-box; }
        body {
            font-family: Segoe UI, Arial, sans-serif;
            margin: 0;
            color: var(--text);
            background:
                radial-gradient(circle at 10% -10%, var(--overlay-a), transparent 45%),
                radial-gradient(circle at 100% 0%, var(--overlay-b), transparent 35%),
                var(--bg);
        }
        .wrap { min-height: 100vh; display: grid; place-items: center; padding: 24px; position: relative; }
        .theme-btn { position: absolute; top: 18px; right: 18px; border: 1px solid var(--line); background: var(--card); color: var(--text); border-radius: 10px; padding: 8px 10px; cursor: pointer; }
        .card { width: 100%; max-width: 420px; background: var(--card); border:1px solid var(--line); border-radius: 12px; box-shadow: var(--shadow); padding: 24px; }
        .field { margin-bottom: 14px; }
        .label { display:block; font-size: 14px; margin-bottom: 6px; color: var(--muted); }
        .input { width:100%; padding:10px 12px; border:1px solid var(--line); background: var(--input); color: var(--text); border-radius: 8px; box-sizing:border-box; }
        .btn { width:100%; background:#0f766e; color:#fff; border:none; padding:10px 14px; border-radius:8px; cursor:pointer; }
        .err { color:#ef4444; font-size: 13px; margin-top: 4px; }
        .muted { color:var(--muted); font-size: 13px; }
        .row { display:flex; align-items:center; gap:8px; margin: 8px 0 16px; }
        .guest-flash { padding:10px 12px; border-radius:10px; margin:0 0 14px; border:1px solid; font-size:13px; }
        .guest-flash-warning { background:#fef3c7; color:#78350f; border-color:#f59e0b; }
        .guest-flash-success { background:#dcfce7; color:#14532d; border-color:#86efac; }
        @media (max-width: 640px) {
            .wrap {
                padding: 16px 12px;
                align-content: center;
            }
            .card {
                padding: 18px;
                border-radius: 14px;
            }
            .theme-btn {
                position: static;
                margin: 0 0 12px auto;
            }
            .row {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <button type="button" class="theme-btn" id="theme-toggle-guest">Tema</button>
        @if (session('warning'))
            <div class="card" style="max-width:420px; margin-bottom:14px; padding:0; background:transparent; border:none; box-shadow:none;">
                <div class="guest-flash guest-flash-warning">{{ session('warning') }}</div>
            </div>
        @endif
        @if (session('success'))
            <div class="card" style="max-width:420px; margin-bottom:14px; padding:0; background:transparent; border:none; box-shadow:none;">
                <div class="guest-flash guest-flash-success">{{ session('success') }}</div>
            </div>
        @endif
        @yield('content')
    </div>
    <script>
        (function () {
            var btn = document.getElementById('theme-toggle-guest');
            if (!btn) return;
            function sync() {
                var theme = document.documentElement.getAttribute('data-theme') || 'dark';
                btn.textContent = theme === 'light' ? 'Claro' : 'Oscuro';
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
    </script>
</body>
</html>
