# E-Digit Shop — audit ciblé et correctifs du 28 septembre 2026

## Résumé exécutif

Le code local de la boutique a été examiné sous les angles sécurité, confidentialité, contenus légaux et parcours d’achat. Les corrections préparent une publication coordonnée du frontend et du backend. Le site public n’a pas été modifié pendant cet audit : les contrôles locaux ne prouvent pas que les correctifs sont déjà actifs sur `e-digitshop.onlinewebshop.net`.

Les priorités sont la protection de l’accès administrateur, la preuve d’accord avant publication des témoignages, le retrait des données clients du stockage de l’onglet, la validation des entrées et des URL, les en-têtes de sécurité, et la mise à jour des bibliothèques JavaScript. Le nom et l’adresse communiqués par le propriétaire sont intégrés aux pages légales ; le RCCM reste indiqué comme en cours sans numéro inventé. Le site a aussi été retravaillé à partir des références visuelles fournies, en gardant son identité bleu nuit, bleu électrique et cyan.

Il s’agit d’un audit ciblé du code disponible, pas d’une certification OWASP ASVS, d’un contrôle exhaustif du serveur ou d’un avis juridique. Aucun test intrusif, commande réelle, email, accès à une base distante ou modification volontaire des données du site public n’a été effectué.

## Constats classés et état

| Niveau | Constat et preuve avant correction | Correction dans cette copie / limite |
|---|---|---|
| Critique | Aucun défaut critique confirmé dans le code examiné. | Cela ne démontre pas l’absence de vulnérabilité critique dans l’hébergement ou les services externes. |
| Élevée | Un code administrateur vide pouvait correspondre à une configuration vide en développement (`php-api/accounts.php`). | Rejet systématique des codes vides ; hash `password_hash` pris en charge. Le hash SHA-256 historique reste accepté pour transition et doit être remplacé par le propriétaire. |
| Élevée | Des avis approuvés n’avaient pas de preuve d’accord à leur publication (`php-api/submissions.php`, témoignages statiques). | Consentement séparé, date et version en base, double condition consentement/modération. La migration retire le drapeau de publication des anciens avis sans preuve ; sauvegarde SQL obligatoire. |
| Élevée | Identité, adresse et modalités légales incomplètes (`includes/legal-page.php`, CGV, retours). | Nom et adresse communiqués ajoutés ; contenus CGV, retour, confidentialité, cookies et conditions de stage révisés. RCCM et autres identifiants à confirmer par le propriétaire. |
| Moyenne | Liens de catalogue et réseaux sociaux pouvaient employer un protocole actif ; certaines images déclenchaient du code inline (`js/bzzworld-store.js`, `js/edigit-admin.js`). | URL et chemins d’images soumis à une liste de formes sûres côté client et serveur, gestionnaires inline supprimés, JSON-LD échappé. |
| Moyenne | Coordonnées et contenu de commande persistaient dans `sessionStorage` (`js/bzzworld-store.js`). | Brouillon gardé en mémoire ; seules référence et échéance du reçu restent dans l’onglet, pendant une heure. Les anciennes clés sont effacées au chargement. |
| Moyenne | Corps JSON sans borne générale, profondeur et types permissifs (`php-api/helpers.php`, routes API). | Limite 1 Mio, profondeur 64, types stricts, bornes par champ et par lot ; erreurs privées et réponse 413 pour excès. |
| Moyenne | jQuery 3.3.1 et jQuery UI 1.12.1 exposaient le site à des correctifs connus. | Versions locales mises à jour : jQuery 3.7.1, jQuery UI 1.14.2, Bootstrap 4.6.2 et Magnific Popup 1.2.0 ; références coordonnées, polices servies localement. |
| Moyenne | Absence ou dispersion de plusieurs en-têtes HTTP ; HTTP public ne redirigeait pas lors de la vérification initiale. | CSP à nonce par réponse PHP, HSTS sur HTTPS, anti-cadrage, MIME, référent, permissions et politiques de ressources ; `.htaccess` ajoute la redirection canonique. Leur application effective dépend du déploiement Apache/proxy. |
| Faible | Stockage de limitation partagé, erreurs détaillées possibles, redirection sortante CallMeBot (`php-api/helpers.php`, `notifications.php`). | Stockage privé, verrouillage et échec fermé, erreurs génériques, redirections sortantes interdites et réponse bornée. |
| Faible | Des affirmations commerciales ou santé n’étaient pas étayées ; BV pouvaient être compris comme une valeur monétaire. | Allégations non justifiées retirées ; précautions produit, portée bien-être et distinction BV/monnaie précisées. Les caractéristiques restantes doivent être validées avec les notices réelles. |

Les rapports détaillés donnent les preuves, fonctions et réserves : `AUDIT_BACKEND_2026-09-28.md`, `AUDIT_FRONTEND_2026-09-28.md`, `AUDIT_LEGAL_2026-09-28.md`.

## Contrôles examinés sans défaut exploitable confirmé

- SQL : PDO et requêtes préparées, émulation désactivée ; prix recalculés et stocks décrémentés dans une transaction. Aucun point d’injection SQL confirmé dans les routes examinées. Les opérations MySQL réelles restent à rejouer sur une base isolée.
- Autorisation : rôle et expiration vérifiés côté serveur pour l’administration ; identifiant du compte issu de la session. Les cookies de session sont `HttpOnly` et `SameSite` ; `Secure` dépend d’HTTPS et d’une éventuelle configuration proxy de confiance.
- CSRF : contrôle `Origin`/`Sec-Fetch-Site` des écritures et absence de CORS permissif. Pas de protection CAPTCHA introduite ; limitation de requêtes et validation sont en place.
- SSRF, traversée de chemin, téléversement et inclusion : aucun point public de téléversement ou d’inclusion dynamique depuis une requête trouvé. L’unique intégration sortante CallMeBot utilise une destination fixe et ne suit pas les redirections.
- Dépendances : le projet n’a pas de manifeste npm ou Composer permettant un `npm audit` ou `composer audit` pertinent ; les bibliothèques intégrées ont été inventoriées et mises à jour manuellement. Le serveur PHP, Apache, MySQL et les éventuels plugins d’hébergement ne sont pas inclus dans cette analyse.
- Secrets : aucun secret n’est inclus dans les livrables ; le fichier `.env` local et les éventuelles valeurs réelles ne sont pas reproduits dans ce rapport. La vérification et la rotation des secrets présents sur l’hébergement restent opérationnelles.

## Fichiers, configuration et livraison

Les modifications couvrent les pages PHP racine, `includes/`, `php-api/`, `js/`, `css/`, les polices locales, le service worker, `.htaccess`, `.gitignore`, `php-api/.env.example`, les tests et les scripts de migration/validation. Il n’y a pas de dépôt Git dans ce dossier : aucun commit n’est revendiqué. La livraison reproductible a produit l’archive complète `releases/edigit-shop-security-20260928.zip` (279 fichiers, SHA-256 `60FA7382C34F181466A7EC7CA8D3A874D47DD89875121B177CD2FA8762A4CF20`) et un patch contrôlé contre l’archive de référence du 24 septembre 2026 (`releases/edigit-shop-security-20260928.patch`, SHA-256 `EE3471E0AE11F78E47DF5BE0BAFE720FA3E083201B8E0D8C3FC5B8B612465171`). L’archive exclut `.env`, les tests et les diagnostics.

L’ordre de publication et le retour arrière figurent dans `DEPLOYMENT.md`. Les actions requises chez l’hébergeur et le propriétaire figurent dans `A_FAIRE_HEBERGEUR.md`. `SECURITY.md` indique le contact pour signaler un défaut. Le frontend et le backend doivent être publiés ensemble après sauvegarde et migration de consentement. Une restauration des seuls fichiers sans restauration SQL ne recrée pas le consentement des anciens avis : ceux-ci restent dépubliés après la migration.

## Validation et limites

La suite `scripts/verify.ps1 -Http` a réussi : 57 fichiers PHP et 24 scripts JavaScript contrôlés, 22 validations, 68 contrôles backend, 19 contrôles de pages, 98 frontend, 36 régressions JavaScript et 370 contrôles HTTP locaux ; les tests d’analytics et de défaillance du limiteur passent également. L’accueil, la boutique, les fiches produit et le contact ont été ouverts dans un navigateur local ; l’accueil et la boutique ont été inspectés en largeur ordinateur et mobile (390 px, sans débordement horizontal). L’Apache réel reste à vérifier après publication. Les tests couvrent des cas représentatifs, pas tous les navigateurs, toutes les données ou toutes les configurations de production.

Les points ouverts les plus importants sont : rotation du secret administrateur ancien, déploiement et vérification des en-têtes/HTTPS réels, migration et tests sur MySQL, sauvegardes restaurables, confirmation du prestataire/lieu d’hébergement, formalisation des durées de conservation et procédures commerciales, obtention des identifiants légaux applicables. Aucune opération financière ni traitement réel d’une commande n’a été testée.

## Annexe — vérifications et commandes

Contrôles non intrusifs du site public avant publication : `https://e-digitshop.onlinewebshop.net/`, `/api/health` et `/mentions-legales.php` répondaient en HTTP 200 ; l’URL en `http://` répondait directement 200 au lieu de rediriger. Ces résultats décrivent l’ancienne version publique à l’instant du contrôle.

Commandes locales : `powershell -ExecutionPolicy Bypass -File scripts/verify.ps1 -Http`, `powershell -ExecutionPolicy Bypass -File scripts/build-production.ps1`, `powershell -ExecutionPolicy Bypass -File scripts/build-security-patch.ps1`. Les tests HTTP utilisent un serveur local `127.0.0.1:8765` ; ils n’impliquent aucune commande ou modification distante. Le panneau AwardSpace a été consulté en lecture seule : dossier de production identifié, PHP 8.4.26 et MySQL 8.0 affichés, base `4771056_edigitshop` listée. Le téléchargement de sauvegarde a été refusé par le contrôle du navigateur ; aucune migration ni publication n’a été effectuée.
