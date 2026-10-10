$ErrorActionPreference = 'Stop'

$projectRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$laravelRoot = Join-Path $projectRoot 'laravel'
$phpDirectory = Join-Path $projectRoot 'tests/runtime/php'
$phpExecutable = Join-Path $phpDirectory 'php.exe'
$extensionDirectory = Join-Path $phpDirectory 'ext'

& (Join-Path $PSScriptRoot 'start-laravel-local.ps1') -PrepareOnly

$phpOptions = @(
    '-n',
    '-d', "extension_dir=$extensionDirectory",
    '-d', 'extension=mbstring',
    '-d', 'extension=openssl',
    '-d', 'extension=fileinfo',
    '-d', 'extension=curl',
    '-d', 'extension=pdo_sqlite',
    '-d', 'extension=pdo_mysql'
)

Push-Location -LiteralPath $laravelRoot
try {
    & $phpExecutable @phpOptions artisan edigit:admin-create
    if ($LASTEXITCODE -ne 0) {
        throw "Le compte administrateur n'a pas été créé."
    }
} finally {
    Pop-Location
}
