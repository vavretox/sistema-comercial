param(
    [switch]$SkipInstall,
    [string]$PhpPath = "",
    [string]$ComposerPath = ""
)

$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $ProjectRoot

function Test-Command([string]$Name) {
    return $null -ne (Get-Command $Name -ErrorAction SilentlyContinue)
}

Write-Host "== Sistema Comercial / Setup Windows ==" -ForegroundColor Cyan
Write-Host "Proyecto: $ProjectRoot"

if (-not $SkipInstall) {
    if (-not (Test-Command 'winget')) {
        Write-Warning "winget no esta disponible. Instala PHP 8.2+ y Composer manualmente."
    }
    else {
        if (-not (Test-Command 'php')) {
            Write-Host "Intentando instalar PHP via winget..." -ForegroundColor Yellow
            winget install --id PHP.PHP.8.3 -e --accept-package-agreements --accept-source-agreements
        }

        if (-not (Test-Command 'composer')) {
            Write-Host "Intentando instalar Composer via winget..." -ForegroundColor Yellow
            winget install --id Composer.Composer -e --accept-package-agreements --accept-source-agreements
        }
    }
}

$phpCmd = if ($PhpPath) { $PhpPath } elseif (Test-Command 'php') { 'php' } else { $null }
$composerCmd = if ($ComposerPath) { $ComposerPath } elseif (Test-Command 'composer') { 'composer' } else { $null }

if (-not $phpCmd) {
    throw "No se encontro PHP. Instala PHP y vuelve a ejecutar este script."
}
if (-not $composerCmd) {
    throw "No se encontro Composer. Instala Composer y vuelve a ejecutar este script."
}

Write-Host "Verificando versiones..." -ForegroundColor Cyan
& $phpCmd -v
& $composerCmd --version

Write-Host "Instalando dependencias Composer..." -ForegroundColor Cyan
& $composerCmd install

if (-not (Test-Path '.env')) {
    Copy-Item '.env.example' '.env'
}

Write-Host "Generando APP_KEY..." -ForegroundColor Cyan
& $phpCmd artisan key:generate

Write-Host "Ejecutando migraciones y seeders..." -ForegroundColor Cyan
& $phpCmd artisan migrate --seed

Write-Host "Setup finalizado." -ForegroundColor Green
Write-Host "Login demo: admin@sistema.com / Admin@12345" -ForegroundColor Green
