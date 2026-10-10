param([string]$OutputPath = '')

$ErrorActionPreference = 'Stop'
$projectRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
if (-not $OutputPath) { $OutputPath = Join-Path $projectRoot 'releases/edigit-shop-seo-20260929.zip' }
$archivePath = [IO.Path]::GetFullPath($OutputPath)

$paths = @(
    '.htaccess',
    'index.php',
    'shop.php',
    'categorie.php',
    'product-details.php',
    'consultation.php',
    'robots.php',
    'sitemap.php',
    'includes/seo.php',
    'includes/legal-page.php',
    'php-api/config.php',
    'js/bzzworld-store.js'
)

New-Item -ItemType Directory -Force -Path ([IO.Path]::GetDirectoryName($archivePath)) | Out-Null
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
$archive = [IO.Compression.ZipArchive]::new([IO.File]::Open($archivePath, [IO.FileMode]::Create), [IO.Compression.ZipArchiveMode]::Create)
try {
    foreach ($relative in $paths) {
        $source = [IO.Path]::GetFullPath((Join-Path $projectRoot $relative))
        $prefix = $projectRoot.TrimEnd('\', '/') + [IO.Path]::DirectorySeparatorChar
        if (-not $source.StartsWith($prefix, [StringComparison]::OrdinalIgnoreCase) -or -not [IO.File]::Exists($source)) {
            throw ('Fichier de mise à jour introuvable : ' + $relative)
        }
        [IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $source, $relative, [IO.Compression.CompressionLevel]::Optimal) | Out-Null
    }
} finally {
    $archive.Dispose()
}

Write-Output ('Archive SEO : ' + $archivePath)
Write-Output ('Fichiers : ' + $paths.Count)
Write-Output ('SHA-256 : ' + (Get-FileHash -LiteralPath $archivePath -Algorithm SHA256).Hash)
