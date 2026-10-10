# E-Digit Shop — audit et mise en place SEO

État de l'audit Laravel au 29 septembre 2026. Périmètre : application Laravel locale `laravel/`, destinée à remplacer le site actuellement servi sur `https://e-digitshop.onlinewebshop.net/`. Le 30 septembre, les réglages SEO correspondants ont aussi été publiés sur le site PHP en ligne ; voir [DEPLOIEMENT_SEO_2026-09-29.md](DEPLOIEMENT_SEO_2026-09-29.md). Le DNS et les moyens de paiement n'ont pas été modifiés.

## A. Résumé

Avant intervention, le site en ligne publiait 48 URL dans son sitemap, dont 34 produits et aucune catégorie. `/index.php` et des variantes avec barre finale répondaient en 200, en doublon de leurs pages canoniques. Dans Laravel, les liens produits de l'accueil et de la boutique dépendaient du chargement JavaScript ; le domaine des balises canoniques, du sitemap et des données structurées provenait de la requête. Les fiches pouvaient annoncer une marque ou une disponibilité déduites, et le JavaScript réécrivait les métadonnées serveur.

La version locale sert maintenant des liens produits et catégories dans le HTML initial, utilise une configuration centrale de domaine, conserve des slugs produits stables, redirige les anciens chemins publics, et rend un sitemap fondé sur le catalogue actif. Le sitemap local contient 57 URL : 15 pages générales, 6 catégories et 36 produits. Les environnements non productifs restent exclus de l'indexation. Le site PHP en ligne publie 55 URL actives au 30 septembre 2026.

## B. Problèmes détectés et corrections

| Priorité | Problème et emplacement | Correction appliquée |
|---|---|---|
| P0 | `/index.php` renvoyait 200 en ligne et en local ; canonical locale erronée sur cette URL | 301 vers `/` dans le routage et lors de l'accès direct à `public/index.php` |
| P0 | Domaine des URL SEO construit depuis le `Host` de la requête dans `Seo.php` | `SITE_URL` central pour canonical, OG, sitemap, données structurées et URL internes |
| P0 | Boutique et sélection d'accueil sans liens produits dans le HTML initial | Produits et catégories rendus par Laravel depuis les données actives |
| P1 | Pages catégories absentes | `/categorie/{slug}` avec titre, H1, description, fil d'Ariane, produits actifs, canonical et sitemap ; 404 si catégorie vide ou inconnue |
| P1 | Fiches accessibles par ID, ancien fichier PHP ou deux anciens slugs distincts | Redirections 301 vers la fiche canonique si le produit est actif ; inconnus et inactifs en 404 |
| P1 | Slug recalculé depuis le nom à chaque affichage | Colonne `products.slug` unique, remplie pour les produits existants et conservée lors des changements de nom |
| P1 | `Product/Offer` pouvait déclarer une marque inventée, du stock présumé et un prix sans source fiable | Marque seulement si renseignée, offre seulement si prix numérique et devise RDC connue, disponibilité seulement si quantité suivie |
| P1 | JavaScript remplaçait la fiche et ses métadonnées SEO côté navigateur | Métadonnées et fiche serveur conservées ; interactions panier, marché et animations préservées |
| P1 | Variantes `.php` publiques en 200 et chemins internes pointant vers elles | 301 vers les chemins propres et liens internes publics actualisés |
| P2 | Images principales des fiches en JPEG plein format | Variantes WebP existantes, `srcset`, `sizes`, dimensions et priorité sur l'image principale ; cartes en chargement différé |
| P2 | Schémas de base avec `priceRange` arbitraire et action de recherche non prise en charge par le site | Propriétés retirées ; organisation, commerce local et site restent liés aux coordonnées publiées |
| P2 | Pages de recherche ou filtres potentiellement indexables | URL canonique propre et `noindex,follow` sur les variantes de boutique/catégorie avec paramètres |
| P3 | Descriptions courtes de plusieurs produits | Gabarit fondé sur les données réelles ; enrichissement éditorial à fournir et vérifier par l'exploitant |

## C. Modifications réalisées

### Métadonnées et canonical

`config/seo.php` lit `SITE_URL` et `SEO_DEFAULT_DESCRIPTION`. `config/app.php` utilise aussi `SITE_URL` pour les URL Laravel. `Seo::url()` ne dépend plus du nom d'hôte envoyé par le navigateur. Les pages publiques servent une canonical absolue vers leur chemin propre, et Open Graph reprend cette même URL. Le JavaScript ne modifie plus les métadonnées produites par Laravel. Les paramètres de suivi et de filtres ne créent pas de nouvelle canonical.

`SITE_URL` vaut `http://127.0.0.1:8000` dans l'environnement local actuel. Pour publier sur le domaine existant, régler `SITE_URL` et `APP_URL` à `https://e-digitshop.onlinewebshop.net`. Les passer à `https://e-digit.com` **uniquement lors de la migration effective**, après vérification de la propriété du domaine et du site. Vider/reconstruire le cache de configuration Laravel lors du déploiement.

### Sitemap et robots

`/sitemap.xml` est généré depuis les produits actifs et les catégories qui contiennent au moins un produit actif ; il exclut panier, commande, compte, administration, recherche, 404 et anciennes URL redirigées. `/sitemap.php` redirige en 301 vers le fichier XML. Le site de production autorise l'exploration des pages et ressources publiques, bloque les espaces techniques et annonce le sitemap configuré. En local et en test, `robots.txt` bloque l'exploration et les réponses portent `X-Robots-Tag: noindex, follow` ; les pages avec le gabarit SEO portent aussi une balise robots `noindex,follow`.

### Données structurées, produits et SEO local

Le gabarit commun émet `Organization`, `LocalBusiness` et `WebSite` ; l'accueil émet aussi `OnlineStore`. Les pages de catalogue émettent `CollectionPage` et `BreadcrumbList`. Les fiches émettent `Product`, avec `Offer` uniquement quand prix et devise RDC sont connus. Aucune note, avis, certification, marque, garantie ou disponibilité n'est créée sans donnée fiable. Les libellés Kinshasa/RDC sont utilisés sur les pages pertinentes, sans pages locales artificielles.

La fiche contient un H1 propre, la description et les caractéristiques disponibles, un prix affiché depuis la même donnée que `Offer`, des liens vers la catégorie et des produits associés de cette catégorie. Les coordonnées et l'adresse déjà publiées dans le projet doivent être confirmées par l'exploitant avant mise en ligne de Laravel.

### Navigation, erreurs et performance

L'accueil, la boutique et les catégories ont des liens HTML directs vers les produits. Les liens publics de navigation ont été orientés vers les chemins propres. Les anciens chemins `.php`, les alias produit et les deux slugs du sitemap en ligne qui diffèrent de Laravel redirigent vers leur équivalent. Les produits absents ou désactivés et les catégories sans produit actif renvoient 404. Les images produits utilisent les variantes WebP déjà présentes lorsqu'elles existent. Les animations et fonctionnalités métier sont conservées ; aucun moyen de paiement n'a été ajouté.

Le rendu de bureau et un affichage mobile de 390 px ont été inspectés localement ; aucun débordement horizontal n'a été observé. Aucun score Lighthouse/Core Web Vitals de production n'a été mesuré : mesurer le site réellement hébergé après déploiement, avec données de terrain lorsqu'elles seront disponibles.

## D. Fichiers concernés

- Configuration et URL SEO : `laravel/config/seo.php`, `laravel/config/app.php`, `laravel/.env.example`, `laravel/.env` (local), `laravel/app/Support/Seo.php`, `laravel/resources/views/partials/seo.blade.php`.
- Catalogue et routes : `laravel/app/Support/SeoPages.php`, `laravel/app/Services/CatalogService.php`, `laravel/routes/web.php`, `laravel/database/migrations/2026_09_29_221353_add_slug_to_products_table.php`, `laravel/database/seeders/CatalogSeeder.php`.
- HTML : `laravel/resources/views/partials/seo.blade.php`, `laravel/resources/views/partials/catalog-card.blade.php`, `laravel/resources/views/data/legal-content.php`, et les vues `laravel/resources/views/pages/404.blade.php`, `a-propos.blade.php`, `account.blade.php`, `admin.blade.php`, `annonces.blade.php`, `category.blade.php`, `checkout.blade.php`, `consultation.blade.php`, `consultations.blade.php`, `contact.blade.php`, `formations.blade.php`, `index.blade.php`, `legal.blade.php`, `livres-ebooks.blade.php`, `login.blade.php`, `product-details.blade.php`, `register.blade.php`, `shop-cart.blade.php`, `shop.blade.php`.
- Interface et serveur : `laravel/public/js/bzzworld-store.js`, `laravel/public/css/style.css`, `laravel/public/manifest.webmanifest`, `laravel/public/index.php`, `laravel/app/Http/Middleware/SecurityHeaders.php`, `scripts/start-laravel-local.ps1`.
- Vérifications : `laravel/tests/Feature/ExampleTest.php`, `SeoCatalogVisibilityTest.php`, `SeoRoutingTest.php`.

## E. Vérifications effectuées

- Suite PHPUnit complète : **44 tests, 343 assertions, réussite** après les changements.
- Réponses HTTP locales vérifiées : accueil, boutique, catégorie et produit en 200 ; produit et catégorie absents en 404 ; `/index.php`, ancienne fiche produit et anciens slugs en 301 ; sitemap et robots en 200.
- Tests couvrant liens produits HTML, catalogue actif, redirections, slugs stables après renommage, source du prix/de la devise `Offer`, domaine configurable, indexation locale et configuration de production simulée.
- Vérification visuelle sur la boutique et une fiche, et contrôle de largeur mobile à 390 px.

## F. Migration vers `e-digit.com`

Le mapping détaillé des 55 URL présentes dans le sitemap du domaine actuel est dans [SEO-DOMAIN-MIGRATION-MAP.md](SEO-DOMAIN-MIGRATION-MAP.md). Les anciens chemins `.php` et deux anciens slugs produits demandent une cible canonique différente du chemin historique. Les deux produits supplémentaires de Laravel seront de nouvelles URL si leurs données sont validées. Ne pas activer les redirections entre domaines avant que le nouveau site soit accessible et vérifié.

### Avant la bascule

- [ ] Confirmer la propriété ou acquisition de `e-digit.com` : le 29/09/2026, il affichait une page de vente de domaine.
- [ ] Configurer DNS, hébergement et certificat HTTPS ; tester Laravel et sa base de données.
- [ ] Valider identité de l'entreprise, adresse, contacts, prestataire d'hébergement, localisation des données, descriptions, prix, disponibilité, images et droits sur les contenus ; compléter les mentions légales.
- [ ] Tester formulaires, panier, commande, WhatsApp, administration et affichage mobile sur le domaine final.
- [ ] Régler `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://e-digit.com`, `SITE_URL=https://e-digit.com` et les secrets de production.
- [ ] Vérifier sur le domaine final les canonical, OG, JSON-LD, sitemap, robots, images, 404 et liens internes ; mesurer les performances.

### Au moment de la bascule

- [ ] Déployer Laravel et ses migrations sur `e-digit.com` ; revérifier les pages réelles en HTTP 200.
- [ ] Activer sur l'ancien hébergement les 301 vers les équivalents de la table de migration, sans chaîne ; garder cet hébergement actif.
- [ ] Vérifier accueil, produits prioritaires, deux slugs historiques, anciennes pages légales, formulaires et commande.

### Après la bascule

- [ ] Ajouter et vérifier les deux domaines dans Google Search Console, soumettre le nouveau sitemap et utiliser le signal de changement d'adresse lorsque applicable.
- [ ] Inspecter accueil, catégories et produits prioritaires ; surveiller 404, redirections, indexation, impressions, clics et Core Web Vitals.
- [ ] Maintenir les redirections de l'ancien domaine et corriger tout chemin réellement demandé qui manquerait dans le mapping.

La planification des 301 et du changement d'adresse suit la [documentation Google sur les migrations de site](https://developers.google.com/search/docs/crawling-indexing/site-move-with-url-changes). Les règles sur les [canonical](https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls), [sitemaps](https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap) et [données produit](https://developers.google.com/search/docs/appearance/structured-data/merchant-listing) servent de référence pour les vérifications finales. Aucun classement ou délai d'indexation n'est garanti.
