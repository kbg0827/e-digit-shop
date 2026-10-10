# Audit backend PHP — 28 septembre 2026

Audit du code local et correctifs applicatifs. Aucun accès à la base ou aux clients du site public, aucune notification envoyée. Les valeurs du `.env` ne sont pas reproduites ici. Ce rapport complète le rapport général; il ne certifie pas une conformité exhaustive à OWASP ASVS.

## Constats et correctifs

| Gravité | Constat avant correction | Correctif et preuve dans le code actuel |
|---|---|---|
| Élevée | En développement, un code administrateur vide et une configuration de code vide pouvaient correspondre via SHA-256 de la chaîne vide. | Refus inconditionnel du code vide ou nul; absence de secret configuré ne donne aucun accès. `php-api/accounts.php:286`, `:296`. |
| Moyenne | Lecture intégrale du corps JSON sans limite générale, profondeur importante et listes/scalaires acceptés sur des formulaires. | Lecture de 1 Mio + 1 octet maximum, refus 413 même sans Content-Length, profondeur 64, objet JSON et Content-Type application/json requis. Liste autorisée uniquement pour l'import administrateur historique. Analytics limité à 256 octets. `php-api/helpers.php:14`, `:33`; `php-api/index.php:37`, `:42`, `:268`. |
| Moyenne | bcrypt tronquait silencieusement les mots de passe après 72 octets; absence de borne et chaînes composites converties implicitement. | Texte strict; minimum 10 caractères à la création; maximum 72 octets, rejet des octets nuls. Bornes sur les paramètres des anciens hashes PBKDF2. `php-api/helpers.php:327`, `:340`; `php-api/accounts.php:8`, `:156`, `:212`, `:309`, `:363`. |
| Moyenne | Les chaînes comme `legalAccepted="false"` et des tableaux pouvaient être interprétés comme une acceptation. | Seul le booléen JSON `true` confirme l'acceptation. Validation stricte du texte, des dates, des notes de commande, des notes de témoignage et des identifiants numériques. `php-api/helpers.php:320`, `:351`; `php-api/validation.php`; `php-api/orders.php:132`; `php-api/submissions.php:67`. |
| Moyenne | Les témoignages n'enregistraient aucune preuve distincte d'accord à la publication. | Accord explicite `publicationConsent=true`, date et version serveur dans une table séparée. Publication exige simultanément modération et preuve enregistrée. Un administrateur ne peut pas fabriquer cette preuve en envoyant un champ de formulaire. La migration désapprouve les anciens témoignages sans preuve, ce qui évite leur réapparition si l'ancien code est restauré. `php-api/submissions.php:59`, `:67`, `:111`, `:118`; migration `php-api/migrations/20260928_001_testimonial_publication_consent.sql`. |
| Moyenne | Les exceptions pouvaient exposer des détails de configuration/MySQL si le débogage était actif; une configuration invalide était mémorisée avant vérification. | Désactivation d'affichage PHP sur l'entrée API, réponses génériques, journalisation de classe/code uniquement; APP_DEBUG=0 par défaut; cache après validation. `php-api/index.php:7`, `:373`; `php-api/config.php:67`, `:155`. |
| Faible | Cookies Secure dépendaient exclusivement du mode production; cookies composites et jetons anormalement longs passaient à la couche SQL. | Secure également pour HTTPS direct, APP_URL HTTPS et proxy explicitement déclaré; jeton au format attendu, cookie texte; HttpOnly et SameSite conservés. `php-api/helpers.php:193`, `:222`; `php-api/accounts.php:56`. Nouvelle connexion révoque la session antérieure présentée et crée un nouveau jeton aléatoire. |
| Faible | Fichiers de limitation placés directement dans le répertoire temporaire partagé; corruption réinitialisait le compteur. | Répertoire distinct par application demandé avec mode 0700, fichiers 0600, rejet de liens symboliques, verrous conservés; stockage absent/corrompu provoque 503; dépassement 429 avec Retry-After. `php-api/helpers.php:366`. Les modes Unix doivent être confirmés par l'hébergeur. |
| Faible | L'appel HTTPS fixe à CallMeBot pouvait suivre une redirection; réponse sans limite explicite. | Redirections interdites, vérification TLS maintenue, réponse bornée à 64 Kio, délai 10 secondes et statut 2xx exigé. SMTP borné, destinataires retirés des messages de journal courants. `php-api/notifications.php:42`, `:112`. Aucun point d'entrée utilisateur ne choisit l'hôte appelé. |

Les commandes recalculent déjà les prix depuis le catalogue serveur et décrémentent les stocks dans une transaction avec condition de quantité. Ces protections sont conservées. Les lignes de commande exigent maintenant un entier de 1 à 99 et une liste de 50 lignes au maximum; les notes transmises dans l'ancien emplacement `customer.notes` sont également bornées. Les imports administrateurs sont bornés à 1000 produits et 1000 remises dans la limite totale de 1 Mio.

## Protections examinées et conservées

- SQL : PDO avec requêtes préparées et émulation désactivée (`php-api/db.php:50`). Les seuls LIMIT construits sont des entiers bornés côté serveur. Aucun point d'injection SQL exploitable identifié dans ce périmètre après analyse.
- Autorisation : la session exige un hash de jeton, le rôle demandé et une expiration future (`php-api/accounts.php:56`); les routes administrateur passent par `require_session` et les données de compte/favoris sont limitées à l'identité issue de la session, sans prendre un identifiant client envoyé par l'utilisateur.
- CSRF : Origin comparé à APP_URL sur les écritures; Sec-Fetch-Site cross-site interdit; écriture authentifiée par cookie sans Origin refusée (`php-api/helpers.php:274`). Aucun CORS permissif ajouté. Les clients sans cookies restent utilisables.
- Sessions : jetons cryptographiques 32 octets, seul leur SHA-256 est stocké, expiration serveur, suppression à la déconnexion. Les cookies sont des cookies de session navigateur; les 30 jours client / 8 heures administrateur sont des validités serveur configurables, pas des promesses de persistance du navigateur.
- Aucun téléversement de fichier, chemin de fichier fourni par un utilisateur ou inclusion PHP dynamique depuis la requête n'a été trouvé dans l'API examinée. Les chemins d'environnement, d'analytics et SMTP sont de la configuration serveur, pas des paramètres publics.

## Migration et compatibilité

1. Sauvegarder la base et les fichiers avant déploiement; préparer la configuration production (APP_ENV=production, APP_DEBUG=0, AUTO_MIGRATE=0, APP_URL public HTTPS, compte MySQL dédié).
2. **Après sauvegarde SQL**, avant d'activer le nouveau backend, appliquer uniquement `php-api/migrations/20260928_001_testimonial_publication_consent.sql` avec phpMyAdmin sur AwardSpace Basic, qui ne donne pas accès à SSH/PHP CLI. Sur un autre hébergement doté d'un shell, exécuter depuis la racine de la copie déployée `php scripts/migrate-security.php`. Ce script refuse HTTP et AUTO_MIGRATE actif. `CREATE TABLE IF NOT EXISTS` et la désapprobation des anciens avis sans consentement sont idempotents. La migration modifie `approved` de 1 à 0 pour ces avis : la sauvegarde est nécessaire si le propriétaire doit retrouver leur ancien état administratif.
3. Déployer les fichiers du frontend et backend ensemble : les anciens formulaires de témoignage sans publicationConsent seront rejetés; le frontend actuel doit envoyer des booléens JSON véritables.
4. Les anciens témoignages demeurent visibles dans l'administration, mais leur état `approved` est retiré en l'absence de preuve. Ils ne peuvent être publiés avant collecte d'un nouvel accord explicite. Aucune preuve rétrospective n'est créée. Pour republier, recueillir une nouvelle soumission consentie ou développer un parcours de renouvellement d'accord. Même l'ancien code restauré ne republiera plus ces lignes après la migration.
5. Les mots de passe déjà enregistrés qui excèdent 72 octets seront refusés : organiser une réinitialisation d'identifiants après vérification de l'identité si de tels comptes existent. Aucun mot de passe ou hash réel n'a été modifié automatiquement.

`ADMIN_PASSCODE_HASH` accepte désormais `password_hash` (bcrypt et Argon2 lorsque PHP le propose) et `password_verify`. Les anciens SHA-256 non salés restent acceptés **uniquement pour compatibilité de migration**; ils sont dépréciés et doivent être remplacés lors de la rotation du secret. Le code partagé conserve son accès administrateur historique, même lorsqu'un compte administrateur existe : ce mode n'est pas une authentification multifacteur.

Exemple de génération sur un ordinateur privé avec PowerShell et PHP (le code n'est pas écrit dans l'historique des commandes; seul le nouveau hash est affiché pour copie dans le `.env` privé) :

```powershell
$adminSecret = Read-Host 'Nouveau code administrateur, 20 à 72 octets' -AsSecureString
$adminPlain = [System.Net.NetworkCredential]::new('', $adminSecret).Password
$adminPlain | php -r '$code=rtrim(stream_get_contents(STDIN), "\r\n"); if (strlen($code)<20 || strlen($code)>72) exit(1); echo password_hash($code, PASSWORD_DEFAULT), PHP_EOL;'
$adminPlain = $null
$adminSecret = $null
```

Conserver ADMIN_PASSCODE vide en production. Le hash et le code restent confidentiels; le nouveau code doit être long, unique et aléatoire. La rotation requiert aussi l'invalidation contrôlée des anciennes sessions administrateur côté base si l'ancien secret a pu être exposé.

## Validation réalisée

Runtime PHP portable officiel 8.5.11, avec mbstring et pdo_mysql; aucune base MySQL disponible dans cette étape.

- `tests/backend-security.php` : **68 assertions** réussies, sur JSON malformé/profond/volumineux, types, consentements, mot de passe, bcrypt/Argon2/SHA-256 compatibilité, Origin, cookies, rôle/expiration SQL, jetons, identifiants, modération, ordre des instructions de migration, erreurs de connexion/base de données et stockage de limitation corrompu. Les contrôles d'autorisation/modération utilisent un double PDO; il ne remplace pas un test de persistance réelle.
- `tests/validation.php` : **22 contrôles** réussis.
- `tests/analytics.php` : agrégats, liste blanche et conservation 90 jours réussis.
- `tests/rate-storage-failure.php` : 503 confirmé avec `-d sys_temp_dir=tests/env.testing` (fichier existant utilisé comme répertoire impossible).
- Analyse syntaxique des 12 fichiers PHP racine de php-api et de `scripts/migrate-security.php` : réussie.

Exemple de commande de test isolé :

```powershell
& tests/runtime/php/php.exe -n -d extension_dir=tests/runtime/php/ext -d extension=mbstring -d extension=pdo_mysql tests/backend-security.php
```

## Points restant à vérifier

- **Élevé, opérationnel** : remplacer le hash administrateur SHA-256 historique et tout secret potentiellement exposé. Aucune valeur privée n'a été reproduite, aucune rotation automatique effectuée.
- **Moyen, authentification** : pas de 2FA applicatif, pas de révocation liée à un administrateur précis et pas de parcours de récupération de mot de passe. Le code partagé demeure une possibilité de connexion. Le dispositif existant est renforcé, sans prétendre couvrir tous les contrôles ASVS d'identité.
- **Moyen, disponibilité** : limitation par adresse IP et stockage local, donc pas de compteur commun à plusieurs serveurs; elle ne neutralise pas une attaque distribuée. TRUST_PROXY doit rester désactivé sauf si un proxy de confiance remplace les en-têtes et interdit l'accès direct. Les fichiers de compteur ne disposent pas d'une purge périodique automatique.
- **Déploiement** : tester la migration, les transactions, la soumission/modération consentie, les commandes et les expirations de session sur une base MySQL isolée ou une copie de préproduction. Ces comportements SQL et l'exécution de migration ne sont pas certifiés par les doubles PDO.
- **Hébergement** : confirmer droits privés du stockage temporaire, configuration PHP production, TLS, proxy éventuel, comptes MySQL/droits DDL temporaires de migration; retirer les droits DDL après migration. L'envoi SMTP/CallMeBot et les destinations de traitement n'ont pas été testés avec des données réelles.
- **Données personnelles** : aucune purge automatique ajoutée pour commandes, contacts, sessions administrateur ou outbox. Les durées de conservation et modalités de suppression doivent être définies puis mises en œuvre; aucune durée inventée n'est présentée comme déjà appliquée.
