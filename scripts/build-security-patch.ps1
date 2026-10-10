param(
    [string]$SourceArchive = 'releases/edigit-shop-20260924.zip',
    [string]$TargetArchive = 'releases/edigit-shop-security-20260928.zip',
    [string]$OutputPatch = 'releases/edigit-shop-security-20260928.patch'
)
$ErrorActionPreference = 'Stop'
$projectRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$comparisonRoot = Join-Path $projectRoot ('tests/runtime/patch-' + [Guid]::NewGuid().ToString('N'))
function Get-RelativeTo([string]$root, [string]$fullPath) {
    $prefix = [IO.Path]::GetFullPath($root).TrimEnd('\', '/') + [IO.Path]::DirectorySeparatorChar
    if (-not $fullPath.StartsWith($prefix, [StringComparison]::OrdinalIgnoreCase)) { throw 'Fichier hors du dossier de comparaison' }
    return $fullPath.Substring($prefix.Length)
}
New-Item -ItemType Directory -Path $comparisonRoot | Out-Null
Add-Type -AssemblyName System.IO.Compression.FileSystem
function Expand-CheckedArchive([string]$Archive, [string]$Destination) {
    New-Item -ItemType Directory -Force -Path $Destination | Out-Null
    $prefix = [IO.Path]::GetFullPath($Destination).TrimEnd('\') + '\'
    $zip = [IO.Compression.ZipFile]::OpenRead($Archive)
    try {
        foreach ($entry in $zip.Entries) {
            if (-not $entry.Name) { continue }
            if ($entry.FullName -match '\.env|\.cookies$|\.log$') { throw 'Archive contenant un fichier privé : comparaison refusée' }
            $target = [IO.Path]::GetFullPath((Join-Path $Destination $entry.FullName))
            if (-not $target.StartsWith($prefix, [StringComparison]::OrdinalIgnoreCase)) { throw 'Chemin hors du dossier de comparaison' }
            New-Item -ItemType Directory -Force -Path ([IO.Path]::GetDirectoryName($target)) | Out-Null
            [IO.Compression.ZipFileExtensions]::ExtractToFile($entry, $target)
        }
    } finally { $zip.Dispose() }
}
Expand-CheckedArchive (Join-Path $projectRoot $SourceArchive) (Join-Path $comparisonRoot 'baseline')
Expand-CheckedArchive (Join-Path $projectRoot $TargetArchive) (Join-Path $comparisonRoot 'update')
$patchPath = Join-Path $projectRoot $OutputPatch
$rawPath = Join-Path $comparisonRoot 'raw.patch'
Push-Location $comparisonRoot
try {
    # PowerShell 5.1's native-command redirection changes Git's binary patch
    # output. Copy stdout as bytes so binary image changes remain applicable.
    $gitCommand = Get-Command git -ErrorAction Stop
    $start = [System.Diagnostics.ProcessStartInfo]::new()
    $start.FileName = $gitCommand.Source
    $start.Arguments = '-c core.autocrlf=false -c core.safecrlf=false diff --no-index --no-renames --binary --src-prefix=a/ --dst-prefix=b/ baseline update'
    $start.WorkingDirectory = $comparisonRoot
    $start.UseShellExecute = $false
    $start.CreateNoWindow = $true
    $start.RedirectStandardOutput = $true
    $process = [System.Diagnostics.Process]::Start($start)
    $output = [IO.File]::Open($rawPath, [IO.FileMode]::Create)
    try { $process.StandardOutput.BaseStream.CopyTo($output) } finally { $output.Dispose() }
    $process.WaitForExit()
    if ($process.ExitCode -gt 1) { throw 'Impossible de générer le patch' }
    $patch = [IO.File]::ReadAllText($rawPath).Replace('a/baseline/','a/').Replace('b/update/','b/').Replace('a/update/','a/').Replace('b/baseline/','b/')
    [IO.File]::WriteAllText($patchPath, $patch, [Text.UTF8Encoding]::new($false))
    & git -c core.autocrlf=false -C baseline apply --check $patchPath
    if ($LASTEXITCODE -ne 0) { throw 'Patch incompatible avec archive source' }
    & git -c core.autocrlf=false -C baseline apply --whitespace=nowarn $patchPath
    if ($LASTEXITCODE -ne 0) { throw 'Application du patch de test impossible' }
    foreach ($expectedFile in (Get-ChildItem update -File -Recurse)) {
        $relative = Get-RelativeTo (Join-Path $comparisonRoot 'update') $expectedFile.FullName
        $actualFile = Join-Path (Join-Path $comparisonRoot 'baseline') $relative
        if (-not (Test-Path -LiteralPath $actualFile) -or (Get-FileHash -LiteralPath $actualFile).Hash -ne (Get-FileHash -LiteralPath $expectedFile.FullName).Hash) { throw ('Patch différent du paquet : ' + $relative) }
    }
    if (@(Get-ChildItem baseline -File -Recurse).Count -ne @(Get-ChildItem update -File -Recurse).Count) { throw 'Nombre de fichiers du patch incorrect' }
    Write-Output ('Patch vérifié contre ' + $SourceArchive + ' : ' + $patchPath)
} finally {
    Pop-Location
    $runtimePrefix = [IO.Path]::GetFullPath((Join-Path $projectRoot 'tests/runtime')).TrimEnd('\', '/') + [IO.Path]::DirectorySeparatorChar
    $target = [IO.Path]::GetFullPath($comparisonRoot)
    if (-not $target.StartsWith($runtimePrefix, [StringComparison]::OrdinalIgnoreCase) -or -not ([IO.Path]::GetFileName($target) -like 'patch-*')) {
        throw 'Nettoyage refusé : dossier temporaire hors tests/runtime'
    }
    Remove-Item -LiteralPath $target -Recurse -Force
}
