# Sistema Comercial (Scaffold Laravel)

Base de proyecto generada a partir de `SISTEMA_COMERCIAL_DOCUMENTACION.md`.

## Incluye
- Estructura de carpetas por módulos
- Rutas web/api según documentación
- Login de usuarios (rutas, controlador, request y vista)
- Modelos de dominio (base)
- Servicios `StockService` y `AccountingService`
- Migraciones principales y seeders base
- Controladores/requests/middleware/commands (stubs)

## Pendiente para producción
- Instalar Laravel y dependencias (`composer install`)
- Vistas Blade completas
- Lógica de casos de uso en controladores y servicios restantes
- Pruebas, policies, observers y jobs

## Instalación (cuando exista entorno Laravel)
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

## Windows (script)
Si estás en Windows, puedes usar:

```powershell
.\setup-windows.ps1
```

## Acceso inicial
- Email: `admin@sistema.com`
- Password: `Admin@12345`
