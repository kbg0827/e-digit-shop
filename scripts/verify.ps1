param([string]$PhpPath = 'php', [switch]$Http)
$ErrorActionPreference = 'Stop'
$projectRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
Push-Location $projectRoot
try {
    $portable = Join-Path $projectRoot 'tests/runtime/php/php.exe'
    if ($PhpPath -eq 'php' -and (Test-Path -LiteralPath $portable)) { $PhpPath = $portable }
    $phpOptions = @()
    if ($PhpPath -eq $portable) { $phpOptions = @('-n','-d',('extension_dir=' + (Join-Path $projectRoot 'tests/runtime/php/ext')),'-d','extension=mbstring','-d','extension=pdo_mysql') }
    $phpFiles = Get-ChildItem -LiteralPath $projectRoot -Recurse -File -Filter '*.php' | Where-Object { $_.FullName -notmatch '[\\/](runtime|releases)[\\/]' }
    foreach ($file in $phpFiles) {
        & $PhpPath @phpOptions -l $file.FullName | Out-Null
        if ($LASTEXITCODE -ne 0) { throw ('Syntaxe PHP : ' + $file.Name) }
    }
    $jsFiles = @(Get-ChildItem js -File -Filter '*.js') + @(Get-Item service-worker.js)
    foreach ($file in $jsFiles) {
        node --check $file.FullName
        if ($LASTEXITCODE -ne 0) { throw ('Syntaxe JavaScript : ' + $file.Name) }
    }
    foreach ($test in @('validation.php','backend-security.php','site-security.php','analytics.php')) {
        & $PhpPath @phpOptions ('tests/' + $test)
        if ($LASTEXITCODE -ne 0) { throw ('Test échoué : ' + $test) }
    }
    & $PhpPath @phpOptions -d ('sys_temp_dir=' + (Join-Path $projectRoot 'tests/env.testing')) tests/rate-storage-failure.php
    if ($LASTEXITCODE -ne 0) { throw 'Test de panne de stockage échoué' }
    foreach ($test in @('frontend-security.cjs','regression.cjs')) {
        node ('tests/' + $test)
        if ($LASTEXITCODE -ne 0) { throw ('Test échoué : ' + $test) }
    }
    if ($Http) {
        node tests/http-security.cjs
        if ($LASTEXITCODE -ne 0) { throw 'Test HTTP échoué' }
    }
    Write-Output ('Validation réussie : ' + $phpFiles.Count + ' fichiers PHP, ' + $jsFiles.Count + ' scripts JavaScript et les suites de tests.')
} finally { Pop-Location }
