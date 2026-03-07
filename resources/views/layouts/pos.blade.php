<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Sistema Comercial') }}</title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body {
            font-family: Segoe UI, Arial, sans-serif;
            background: #f3f6fb;
            color: #0f172a;
        }
        main {
            width: min(100%, 1600px);
            margin: 0 auto;
            padding: 16px;
        }
        @media (max-width: 768px) {
            main {
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    <main>@yield('content')</main>
</body>
</html>
