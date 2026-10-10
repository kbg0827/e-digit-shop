param(
    [string]$TestPath,
    [string]$Filter,
    [string[]]$PhpUnitArguments = @()
)

$ErrorActionPreference = 'Stop'

$projectRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$laravelRoot = Join-Path $projectRoot 'laravel'
$phpDirectory = Join-Path $projectRoot 'tests/runtime/php'
$phpExecutable = Join-Path $phpDirectory 'php.exe'
$extensionDirectory = Join-Path $phpDirectory 'ext'
$phpUnitExecutable = Join-Path $laravelRoot 'vendor/bin/phpunit'

foreach ($requiredFile in @($phpExecutable, $phpUnitExecutable)) {
    if (-not (Test-Path -LiteralPath $requiredFile -PathType Leaf)) {
        throw "Fichier requis introuvable : $requiredFile"
    }
}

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

$testArguments = @('--colors=never')
if ($TestPath) {
    $testArguments += $TestPath
}
if ($Filter) {
    $testArguments += @('--filter', $Filter)
}
$testArguments += $PhpUnitArguments

Push-Location -LiteralPath $laravelRoot
try {
    & $phpExecutable @phpOptions $phpUnitExecutable @testArguments
    $testExitCode = $LASTEXITCODE
} finally {
    Pop-Location
}

exit $testExitCode
