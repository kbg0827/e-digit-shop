param([switch]$HostingerLayout)
$ErrorActionPreference = 'Stop'

$projectRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$laravelRoot = Join-Path $projectRoot 'laravel'
$releaseRoot = Join-Path $projectRoot 'releases'
$stagePath = Join-Path $releaseRoot 'admin-maintenance-20261005'
$archivePath = Join-Path $releaseRoot 'edigit-admin-maintenance-20261005.zip'
if ($HostingerLayout) { $archivePath = Join-Path $releaseRoot 'edigit-admin-maintenance-hostinger-20261005.zip' }
$files = @(
    'app/Services/SiteMaintenance.php',
    'app/Http/Middleware/SiteMaintenance.php',
    'app/Http/Controllers/Api/AdminController.php',
    'bootstrap/app.php',
    'routes/api.php',
    'resources/views/pages/admin.blade.php',
    'resources/views/pages/maintenance.blade.php',
    'public/css/admin.css',
    'public/js/edigit-admin.js'
)

foreach ($file in $files) {
    $source = Join-Path $laravelRoot $file
    if (-not (Test-Path -LiteralPath $source -PathType Leaf)) {
        throw "Missing source file: $file"
    }
    $destination = Join-Path $stagePath $file
    New-Item -ItemType Directory -Path (Split-Path $destination) -Force | Out-Null
    Copy-Item -LiteralPath $source -Destination $destination
}

$manifest = foreach ($file in $files) {
    [PSCustomObject]@{ path = $file; sha256 = (Get-FileHash -LiteralPath (Join-Path $stagePath $file)).Hash }
}
$manifest | ConvertTo-Json | Set-Content -LiteralPath (Join-Path $releaseRoot 'edigit-admin-maintenance-20261005-manifest.json') -Encoding utf8
$archiveStream = [IO.File]::Open($archivePath, [IO.FileMode]::Create, [IO.FileAccess]::Write)
try {
    $archive = [IO.Compression.ZipArchive]::new($archiveStream, [IO.Compression.ZipArchiveMode]::Create, $true)
    try {
        foreach ($file in $files) {
            $entryPath = $file
            if ($HostingerLayout) {
                $entryPath = if ($file.StartsWith('public/')) { 'public_html/' + $file.Substring(7) } else { 'laravel_app/' + $file }
            }
            $entry = [IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, (Join-Path $stagePath $file), $entryPath, [IO.Compression.CompressionLevel]::Optimal)
            $entry.ExternalAttributes = 33188 -shl 16
        }
    } finally {
        $archive.Dispose()
    }
} finally {
    $archiveStream.Dispose()
}
Write-Output "$($files.Count) application files packaged. No database, environment file, or maintenance state included."
Get-FileHash -LiteralPath $archivePath | Select-Object Path, Hash
