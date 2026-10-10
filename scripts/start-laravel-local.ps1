param(
    [ValidateRange(1, 65535)]
    [int]$Port = 8000,
    [switch]$PrepareOnly
)

$ErrorActionPreference = 'Stop'

$projectRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$laravelRoot = Join-Path $projectRoot 'laravel'
$phpDirectory = Join-Path $projectRoot 'tests/runtime/php'
$phpExecutable = Join-Path $phpDirectory 'php.exe'
$extensionDirectory = Join-Path $phpDirectory 'ext'
$environmentFile = Join-Path $laravelRoot '.env'
$sqliteFile = Join-Path $laravelRoot 'database/database.sqlite'
$publicDirectory = Join-Path $laravelRoot 'public'
$routerFile = Join-Path $laravelRoot 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'

foreach ($requiredFile in @($phpExecutable, (Join-Path $laravelRoot 'vendor/autoload.php'), $routerFile)) {
    if (-not (Test-Path -LiteralPath $requiredFile -PathType Leaf)) {
        throw "Fichier requis introuvable : $requiredFile"
    }
}

$phpOptions = @(
    '-n',
    '-d', "extension_dir=$extensionDirectory",
    '-d', 'default_charset=UTF-8',
    '-d', 'internal_encoding=UTF-8',
    '-d', 'opcache.enable=0',
    '-d', 'opcache.enable_cli=0',
    '-d', 'extension=mbstring',
    '-d', 'extension=openssl',
    '-d', 'extension=fileinfo',
    '-d', 'extension=curl',
    '-d', 'extension=pdo_sqlite',
    '-d', 'extension=pdo_mysql'
)

$previousAppUrl = [Environment]::GetEnvironmentVariable('APP_URL')
$previousSiteUrl = [Environment]::GetEnvironmentVariable('SITE_URL')

Push-Location -LiteralPath $laravelRoot
try {
    if (-not (Test-Path -LiteralPath $environmentFile -PathType Leaf)) {
        Copy-Item -LiteralPath (Join-Path $laravelRoot '.env.example') -Destination $environmentFile
    }

    $environmentText = Get-Content -LiteralPath $environmentFile -Raw
    if ($environmentText -match '(?m)^DB_CONNECTION=sqlite\s*$' -and -not (Test-Path -LiteralPath $sqliteFile -PathType Leaf)) {
        New-Item -ItemType File -Path $sqliteFile | Out-Null
    }

    if ($environmentText -notmatch '(?m)^APP_KEY=\S+') {
        & $phpExecutable @phpOptions artisan key:generate --no-interaction
        if ($LASTEXITCODE -ne 0) {
            throw 'Impossible de générer la clé Laravel.'
        }
    }

    $env:APP_URL = "http://127.0.0.1:$Port"
    $env:SITE_URL = "http://127.0.0.1:$Port"

    & $phpExecutable @phpOptions artisan migrate --no-interaction
    if ($LASTEXITCODE -ne 0) {
        throw 'Les migrations Laravel ont échoué.'
    }

    & $phpExecutable @phpOptions artisan db:seed --no-interaction
    if ($LASTEXITCODE -ne 0) {
        throw 'Le chargement du catalogue initial a échoué.'
    }

    if ($PrepareOnly) {
        return
    }

    Write-Host "E-Digit Shop local : http://127.0.0.1:$Port"
    Write-Host 'Arrêter avec Ctrl+C.'

    Push-Location -LiteralPath $publicDirectory
    try {
        & $phpExecutable @phpOptions -S "127.0.0.1:$Port" -t $publicDirectory $routerFile
        if ($LASTEXITCODE -ne 0) {
            throw "Le serveur local n'a pas pu démarrer sur le port $Port."
        }
    } finally {
        Pop-Location
    }
} finally {
    Pop-Location
    [Environment]::SetEnvironmentVariable('APP_URL', $previousAppUrl)
    [Environment]::SetEnvironmentVariable('SITE_URL', $previousSiteUrl)
}
