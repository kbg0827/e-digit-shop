# Mise en ligne des réglages SEO — 30 septembre 2026

Le site public `https://e-digitshop.onlinewebshop.net/` tourne encore avec l'application PHP à la racine du projet. Le projet Laravel reste en local. Les réglages SEO préparés localement ont été appliqués au site PHP en ligne, sans modifier les moyens de paiement ni la base de données.

## Fichiers publiés

L'archive complète locale `releases/edigit-shop-seo-20260929.zip` contient uniquement les 12 fichiers de code SEO : `.htaccess`, `index.php`, `shop.php`, `categorie.php`, `product-details.php`, `consultation.php`, `robots.php`, `sitemap.php`, `includes/seo.php`, `includes/legal-page.php`, `php-api/config.php` et `js/bzzworld-store.js`. Elle n'inclut ni `.env`, ni identifiants, ni fichiers de paiement. `scripts/build-seo-patch.ps1` permet de la reconstruire après une modification. La version locale finale a le SHA-256 `F497703A31559A67516CB9C631B7F747607B0B788AEFC8A804D30C60824281A8`.

Le 30 septembre 2026, l'archive a été envoyée dans `/home/www/e-digitshop.onlinewebshop.net` via le gestionnaire AwardSpace, puis extraite avec succès. Deux petits correctifs ont ensuite été appliqués ; le dernier, `releases/edigit-shop-seo-delta-20260930.zip`, contient `index.php`, `shop.php`, `consultation.php`, `product-details.php`, `includes/seo.php` et `js/bzzworld-store.js`. Le gestionnaire a confirmé chaque extraction. Le fichier `categorie.php` existe en ligne. Les archives restées dans le dossier public répondent en HTTP 403 grâce à la règle `.htaccess` qui interdit le téléchargement des fichiers ZIP.

## Sauvegarde et retour arrière

Avant la publication, une archive complète du site a été téléchargée hors du dossier public : `C:\Users\vigil\Downloads\e-digitshop.onlinewebshop.net (1).zip` (SHA-256 : `D09F2D1F521284BA7B5D4699CD4F189D924CE0EC17076A46BB1D19CA1DE02824`). **Elle contient le `.env` du serveur : la garder privée et ne jamais la remettre en ligne.** Les 11 anciens fichiers remplacés ont aussi été extraits localement dans `releases/remote-seo-baseline-20260930`. Aucun schéma ni enregistrement de base de données n'a été modifié.

Pour revenir à l'état précédent, restaurer les 11 fichiers de `releases/remote-seo-baseline-20260930` dans les mêmes chemins du site hébergé, puis retirer `categorie.php` après avoir vérifié qu'il n'est plus utilisé. Conserver la sauvegarde intégrale jusqu'à validation définitive du site.

## Vérifications du site public

- `/`, `/boutique`, `/categorie/nutrition`, `/produit/alpha-meta`, `/robots.txt` et `/sitemap.xml` répondent en HTTP 200.
- `/index.php`, `/shop.php` et l'ancien slug `/produit/ebook-manuel-d-accompagnement-bzzworld` redirigent en HTTP 301 vers leur URL propre.
- Les pages d'accueil, de boutique, de catégorie et de produit ont une URL canonique HTTPS et `index,follow`. Les filtres comme `/boutique?categorie=nutrition` ont `noindex,follow` et la boutique comme canonique.
- Le produit Alpha Meta possède des données structurées `Product` avec son URL et son prix en USD. Les pages ont leurs balises Open Graph.
- Après le correctif final, le navigateur conserve le titre et la canonical du serveur sur les fiches. Le fil visible `Accueil > Boutique > Nutrition > Alpha Meta` correspond au `BreadcrumbList`. L'ID interne n'est plus publié comme SKU ; le schéma ne fournit un SKU que si une donnée réelle existe. Le contenu générique non pertinent a été retiré des fiches.
- Le sitemap contient 55 URL HTTPS distinctes : 15 pages statiques, 6 catégories et 34 produits actifs. Les 55 URL répondent en HTTP 200.
- Les catégories et produits inconnus répondent en HTTP 404. `robots.txt` autorise les pages publiques et référence le sitemap. L'archive de déploiement répond en HTTP 403.
- Le contrôle final a de nouveau trouvé 55 URL distinctes et 55 réponses HTTP 200 dans le sitemap. La navigation boutique → catégorie → produit a été vérifiée dans le navigateur. Captures locales : `releases/seo-live-boutique-20260930.jpg` et `releases/seo-live-produit-20260930.jpg`.

Les tests HTTP ne remplacent pas une inspection visuelle complète du site ou une commande réelle. Aucune commande réelle n'a été passée pour cette vérification.
