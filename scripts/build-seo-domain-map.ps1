param(
    [string]$CurrentSiteUrl = 'https://e-digitshop.onlinewebshop.net',
    [string]$FutureSiteUrl = 'https://e-digitshop.com',
    [string]$OutputPath = ''
)

$ErrorActionPreference = 'Stop'
$current = $CurrentSiteUrl.TrimEnd('/')
$future = $FutureSiteUrl.TrimEnd('/')
if (-not $OutputPath) {
    $OutputPath = Join-Path $PSScriptRoot '../SEO-DOMAIN-MIGRATION-MAP.md'
}

[xml]$sitemap = (Invoke-WebRequest -UseBasicParsing -Uri ($current + '/sitemap.xml')).Content
$urls = @($sitemap.urlset.url | ForEach-Object { [string]$_.loc })
if ($urls.Count -eq 0) {
    throw 'Le sitemap ne contient aucune URL.'
}

$lines = [System.Collections.Generic.List[string]]::new()
$lines.Add('# E-Digit Shop — correspondance des URL pour la migration')
$lines.Add('')
$lines.Add('État au 30 septembre 2026 : **préparé, non activé**. La propriété du futur domaine, le DNS, le certificat HTTPS et le nouveau site doivent être confirmés avant toute redirection.')
$lines.Add('')
$lines.Add("Source : les $($urls.Count) URL canoniques du sitemap public vérifié. Les chemins sont conservés. Au moment de la bascule, chaque ancienne URL doit rediriger en un seul saut HTTP 301 vers son équivalent sur le nouveau domaine, puis répondre en HTTP 200.")
$lines.Add('')
$lines.Add('| Ancienne URL | Nouvelle URL | Code | Statut |')
$lines.Add('|---|---|---:|---|')
foreach ($url in $urls) {
    $path = ([uri]$url).AbsolutePath
    if (-not $url.StartsWith($current + '/', [StringComparison]::OrdinalIgnoreCase)) {
        throw "URL hors du domaine attendu : $url"
    }
    $lines.Add('| `' + $url + '` | `' + $future + $path + '` | 301 | À activer lors de la bascule |')
}
$lines.Add('')
$lines.Add('## Autres chemins hérités à prendre en charge')
$lines.Add('')
$lines.Add('| Ancienne URL | Cible sur le nouveau domaine | Traitement |')
$lines.Add('|---|---|---|')
$lines.Add('| `/index.php`, `/main.php` | `/` | 301 direct, sans chaîne |')
$lines.Add('| `/shop.php` | `/boutique` | 301 direct |')
$lines.Add('| Pages publiques `.php` correspondant à une URL propre | Même chemin sans `.php` | 301 direct |')
$lines.Add('| `/product-details.php?product={id-ou-slug}` | `/produit/{slug-canonique}` | 301 direct produit par produit ; 404 si absent ou inactif |')
$lines.Add('| `/produit/ebook-manuel-d-accompagnement-bzzworld` | `/produit/ebook-manuel-daccompagnement-bzzworld` | 301 direct |')
$lines.Add('| `/produit/licences-et-credibilite-d-une-page` | `/produit/licences-et-credibilite-dune-page` | 301 direct |')
$lines.Add('| Anciennes URL produit ou catégorie avec `/` final | Même URL sans `/` final | 301 direct |')
$lines.Add('')
$lines.Add('Les produits ajoutés ou retirés après le 30 septembre 2026 exigent une nouvelle exportation du sitemap avant la bascule. Garder une cible équivalente pour chaque ancienne fiche.')
$lines.Add('')
$lines.Add('## Vérifications avant activation')
$lines.Add('')
$lines.Add('- [ ] Propriété du futur domaine et accès DNS confirmés ; HTTPS actif.')
$lines.Add('- [ ] Nouveau site, base de données, images, formulaires, panier et commandes vérifiés sur le nouveau domaine.')
$lines.Add('- [ ] `SITE_URL`, `APP_URL`, `APP_ENV=production` et `APP_DEBUG=false` configurés pour le nouveau domaine.')
$lines.Add('- [ ] Sitemap, robots.txt, canonical, Open Graph et JSON-LD vérifiés sur les URL finales.')
$lines.Add('- [ ] Chaque ancienne URL importante conduit en un seul saut 301 à une page équivalente HTTP 200.')
$lines.Add('- [ ] Ancien domaine maintenu pour servir les redirections et surveiller les erreurs 404.')
$lines.Add('- [ ] Propriétés Google Search Console et sitemap final soumis, puis surveillance des erreurs et du trafic.')

[IO.File]::WriteAllLines([IO.Path]::GetFullPath($OutputPath), $lines, [Text.UTF8Encoding]::new($false))
Write-Output "Correspondances générées : $($urls.Count)"
