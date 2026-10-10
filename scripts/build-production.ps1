param([string]$OutputPath = '')
$ErrorActionPreference = 'Stop'
$projectRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
function Get-ProjectRelativePath([string]$fullPath) {
    $prefix = $projectRoot.TrimEnd('\', '/') + [IO.Path]::DirectorySeparatorChar
    if (-not $fullPath.StartsWith($prefix, [StringComparison]::OrdinalIgnoreCase)) { throw 'Fichier hors du projet' }
    return $fullPath.Substring($prefix.Length).Replace('\', '/')
}
if (-not $OutputPath) { $OutputPath = Join-Path $projectRoot 'releases/edigit-shop-security-20260928.zip' }
$archivePath = [IO.Path]::GetFullPath($OutputPath)
New-Item -ItemType Directory -Force -Path ([IO.Path]::GetDirectoryName($archivePath)) | Out-Null
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
$files = Get-ChildItem -LiteralPath $projectRoot -Recurse -File -Force | Where-Object {
    $relative = Get-ProjectRelativePath $_.FullName
    $allowed = $relative -match '^(css|js|img|fonts|includes|php-api)/' -or $relative -match '^[^/]+\.php$' -or $relative -in @('.htaccess', 'manifest.webmanifest', 'service-worker.js', 'offline.html', 'var/.htaccess', 'scripts/process-notifications.php', 'scripts/migrate-security.php')
    $legacy = $relative -in @('js/jquery-3.3.1.min.js','js/jquery-ui.min.js','css/jquery-ui.min.css','js/bootstrap.min.js','css/bootstrap.min.css','js/jquery.magnific-popup.min.js','css/magnific-popup.css')
    $allowed -and -not $legacy -and $_.Name -notlike '*.env*' -and $_.Extension -notin @('.log', '.zip', '.cookies', '.bak', '.old', '.orig', '.key', '.pem') -and $relative -notmatch '(^|/)(\.git|tests|releases|node_modules)/' -and $_.Name -ne 'edigit-diagnostic.php'
}
$archive = [IO.Compression.ZipArchive]::new([IO.File]::Open($archivePath, [IO.FileMode]::Create), [IO.Compression.ZipArchiveMode]::Create)
try {
    foreach ($file in $files) {
        $relative = Get-ProjectRelativePath $file.FullName
        [IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $file.FullName, $relative, [IO.Compression.CompressionLevel]::Optimal) | Out-Null
    }
} finally { $archive.Dispose() }
Write-Output ('Archive prête : ' + $archivePath)
Write-Output ('Fichiers : ' + $files.Count)
Write-Output ('SHA-256 : ' + (Get-FileHash -LiteralPath $archivePath -Algorithm SHA256).Hash)
