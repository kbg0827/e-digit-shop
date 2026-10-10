param([switch]$Send)

$ErrorActionPreference = 'Stop'
$site = 'https://e-digitshop.com'
$hostName = 'e-digitshop.com'
$key = '8f7ac89f8acd92a59600398ea00276a09b86b6383b29774635d4910cce5255e3'
$keyUrl = "$site/$key.txt"
$staticPaths = @(
    '/', '/boutique', '/a-propos', '/formations', '/consultations',
    '/consultation', '/livres-ebooks', '/annonces', '/contact',
    '/livraison-retours', '/mentions-legales', '/confidentialite',
    '/conditions-vente', '/conditions-utilisation', '/cookies'
)

$keyResponse = Invoke-WebRequest -Uri $keyUrl -Method Get -TimeoutSec 15
if ($keyResponse.StatusCode -ne 200 -or $keyResponse.Content.Trim() -cne $key) {
    throw 'La clé IndexNow n''est pas accessible sur le site public. Déployez le fichier de clé avant la soumission.'
}

$sitemapResponse = Invoke-WebRequest -Uri "$site/sitemap.xml" -Method Get -TimeoutSec 15
if ($sitemapResponse.StatusCode -ne 200) { throw 'Le sitemap public est inaccessible.' }
$locations = [regex]::Matches($sitemapResponse.Content, '<loc>([^<]+)</loc>')
if ($locations.Count -eq 0 -or $locations.Count -gt 10000) { throw 'Le sitemap ne contient pas un nombre valide d''URL.' }

$urls = [Collections.Generic.List[string]]::new()
$seen = [Collections.Generic.HashSet[string]]::new([StringComparer]::Ordinal)
foreach ($location in $locations) {
    $url = [Net.WebUtility]::HtmlDecode($location.Groups[1].Value.Trim())
    $parsed = $null
    if ((-not [Uri]::TryCreate($url, [UriKind]::Absolute, [ref]$parsed)) -or
        $parsed.Scheme -cne 'https' -or
        $parsed.Host -cne $hostName -or
        $parsed.Port -ne 443 -or
        $parsed.UserInfo -ne '' -or
        $parsed.Query -ne '' -or
        $parsed.Fragment -ne '' -or
        $url -cne "$site$($parsed.AbsolutePath)" -or
        ($parsed.AbsolutePath -notin $staticPaths -and $parsed.AbsolutePath -cnotmatch '^/(?:produit|categorie)/[a-z0-9-]+$') -or
        (-not $seen.Add($url))) {
        throw "URL non canonique ou dupliquée dans le sitemap : $url"
    }
    $urls.Add($url)
}

Write-Output "$($urls.Count) URL canoniques vérifiées dans le sitemap public."
if (-not $Send) {
    Write-Output 'Aucun envoi effectué. Relancez avec -Send après déploiement pour la soumission initiale unique.'
    return
}

$payload = @{
    host = $hostName
    key = $key
    keyLocation = $keyUrl
    urlList = $urls.ToArray()
} | ConvertTo-Json -Depth 4 -Compress
$response = Invoke-WebRequest -Uri 'https://api.indexnow.org/indexnow' -Method Post -ContentType 'application/json; charset=utf-8' -Body $payload -TimeoutSec 20
if ($response.StatusCode -notin @(200, 202)) { throw "Soumission IndexNow non acceptée (HTTP $($response.StatusCode))." }
Write-Output "IndexNow a reçu $($urls.Count) URL (HTTP $($response.StatusCode))."
