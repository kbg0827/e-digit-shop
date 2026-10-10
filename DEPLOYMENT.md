# Mise en ligne E-Digit Shop — paquet du 28 septembre 2026

Cette procédure accompagne une publication manuelle par le responsable de l'hébergement. Elle n'a pas été exécutée sur le site public. Voir `DEPLOYMENT_CHECK_2026-09-28.md` pour les vérifications et blocages locaux. Le compte AwardSpace Basic n'offre [pas d'accès SSH selon AwardSpace](https://www.awardspace.com/kb/ssh-mysql-import-export-sql-file/) : la migration se fait donc par phpMyAdmin, et non par PHP CLI distant.

## Prérequis à confirmer sur l'hébergement

- Apache 2.4 avec `.htaccess` actif, `mod_rewrite` et `mod_headers`, y compris la syntaxe `Header ... expr` et `Require all denied`. Une directive refusée peut produire une erreur 500; une règle ignorée peut exposer un fichier privé.
- PHP **8.1 ou plus récent**, avec `pdo_mysql`, `mbstring`, `openssl`, `iconv` et fonctions cryptographiques usuelles. Le PHP CLI de migration doit accéder à la même base que le PHP web.
- MySQL/MariaDB avec les tables existantes du site, sauvegarde exportable et droits temporaires `CREATE TABLE`/`UPDATE`/`INSERT` pour migrer. Ce paquet ne crée pas de nouvelle base en production.
- HTTPS actif sur `e-digitshop.onlinewebshop.net`; stockage temporaire PHP privé et inscriptible pour la limitation des tentatives; `var/analytics` inscriptible et inaccessible par HTTP.

## 1. Configuration et sauvegardes

1. Exporter **toute la base MySQL** depuis [Database Manager / phpMyAdmin](https://www.awardspace.com/kb/database-manager/) du panneau AwardSpace. Vérifier nom, date, taille et possibilité de restauration du fichier exporté. Le garder hors du dossier public.
2. Télécharger une copie intégrale des fichiers actuellement publiés, y compris `.htaccess` et la configuration privée. Stocker cette sauvegarde hors du dossier public. Ne placer aucune archive SQL ni configuration privée dans le ZIP de mise à jour.
3. Conserver la configuration existante : variable `EDIGIT_ENV_FILE` pointant vers un fichier absolu hors du dossier public, ou, si impossible, `php-api/.env` protégé par Apache. Le paquet généré **exclut** ce fichier. Ne pas recopier le `.env` du poste local vers le serveur.
4. Vérifier sans divulguer les valeurs : `APP_ENV=production`, `APP_DEBUG=0`, `AUTO_MIGRATE=0` (ou absent : défaut 0 en production), `APP_URL=https://e-digitshop.onlinewebshop.net`, `ADMIN_PASSCODE` vide, `ADMIN_PASSCODE_HASH` valide, compte MySQL dédié avec mot de passe. `TRUST_PROXY=1` seulement si un proxy fiable remplace ces en-têtes et interdit l'accès direct.
5. Conserver `NOTIFICATIONS_ENABLED=0` pendant les contrôles initiaux pour éviter de vrais envois. Si l'envoi doit être activé, vérifier ensuite SMTP, les destinataires et l'outbox avec des données de test autorisées.

Le hash SHA-256 historique du code administrateur fonctionne encore pour éviter le verrouillage, mais il faut le remplacer lors d'une rotation maîtrisée par un hash salé `password_hash`. Ne mettre aucun secret dans une commande, une archive, un rapport ou le code versionné.

## 2. Construire et contrôler le paquet localement

Depuis la racine du projet sous PowerShell :

```powershell
powershell -ExecutionPolicy Bypass -File scripts/build-production.ps1
```

La sortie réelle est `releases/edigit-shop-security-20260928.zip` sous la racine du projet. La commande affiche le nombre de fichiers et le SHA-256; noter l'empreinte finale. Contrôler l'inventaire : `.htaccess`, `php-api/migrations/20260928_001_testimonial_publication_consent.sql` et `scripts/migrate-security.php` doivent être présents. `.env`, `tests/`, `releases/` et `edigit-diagnostic.php` doivent être absents.

Un patch différentiel est facultatif et réservé à une installation **strictement identique** à `releases/edigit-shop-20260924.zip` :

```powershell
powershell -ExecutionPolicy Bypass -File scripts/build-security-patch.ps1
```

Le script vérifie le patch localement contre cette archive source. Le ZIP complet reste la méthode normale si l'état du serveur est inconnu. Ne jamais appliquer un patch à l'aveugle à une installation modifiée dans le panneau.

## 3. Migrer avant d'activer le nouveau backend

Suspendre les écritures utilisateur pendant le changement. Préparer le nouveau ZIP sans encore remplacer les fichiers publics. Sur AwardSpace Basic, sélectionner dans Database Manager la base `4771056_edigitshop`, vérifier visuellement sa concordance avec la configuration serveur, puis exporter et garder sa sauvegarde.

Sur AwardSpace Basic, utiliser **phpMyAdmin** : sélectionner la base existante puis exécuter uniquement `php-api/migrations/20260928_001_testimonial_publication_consent.sql`. Vérifier la création de la table et la désapprobation des anciens avis sans consentement. Ne pas importer `php-api/schema.sql` : il contient `CREATE DATABASE`/`USE` d'initialisation qui peuvent viser une autre base. L'import manuel peut laisser la version absente de `schema_migrations`; le SQL reste idempotent. Si la table `testimonials` manque, arrêter et examiner la base. [AwardSpace documente l'import SQL et phpMyAdmin](https://www.awardspace.com/kb/database-manager/).

Sur un autre hébergement **doté d'un shell PHP CLI**, déposer le ZIP dans un dossier de préparation privé, l'extraire et y utiliser `EDIGIT_ENV_FILE` pointant vers le fichier privé existant. Depuis ce dossier :

```text
php scripts/migrate-security.php
```

Le script refuse HTTP et `AUTO_MIGRATE=1`. Il applique **uniquement** la migration du consentement des témoignages, sans anciennes migrations ni seeds. Vérifier code de sortie 0 et existence de `testimonial_publication_consents`. Le `CREATE TABLE` et l'`UPDATE` sont idempotents. La migration **désapprouve les anciens témoignages `approved=1` sans preuve de consentement** : elle modifie cet état administratif après la sauvegarde SQL; elle n'invente pas de consentement. Ainsi ils restent cachés même si l'ancien code est restauré.

**Il n'y a pas d'initialisation automatique en production :** `AUTO_MIGRATE=0` par défaut. Le premier appel à `/api/health` n'installe ni schéma ni catalogue. Une base neuve nécessite une procédure d'installation distincte et contrôlée.

## 4. Publier les fichiers

Publier ensemble frontend et backend extraits dans le dossier public correct, de préférence par bascule de dossier si le panneau le permet. Sinon utiliser une fenêtre de maintenance. Le [File Manager AwardSpace](https://www.awardspace.com/kb/file-manager-how-to-use/) peut téléverser puis extraire un ZIP sur un plan payant tel que Basic; vérifier le dossier de destination et ne pas extraire dans la mauvaise racine. Conserver le `.env` serveur, les données persistantes et les sauvegardes. Retirer l'archive ZIP du dossier public après extraction.

Le paquet contient deux scripts CLI dans `/scripts`; le `.htaccess` doit refuser leur accès HTTP. Si `.htaccess` n'est pas appliqué ou produit une erreur 500, arrêter et rétablir les fichiers sauvegardés avant réouverture.

## 5. Contrôles sans commande réelle

- Vérifier `/api/health` : 200 et `ok: true`, sans information de connexion; si la base est indisponible, une réponse JSON 503 doit masquer les détails.
- Vérifier `/api/catalog`, `/api/testimonials`, les pages boutique/produit/contact/conditions et leurs CSS/JS. Un tableau de témoignages vide après migration peut être normal.
- Vérifier 403 ou 404 pour `/php-api/.env`, `/php-api/config.php`, `/scripts/migrate-security.php`, `/tests/env.testing`, `/var/analytics` et les chemins d'archives de sauvegarde.
- Vérifier HTTP→HTTPS sur le domaine public, puis les en-têtes CSP, HSTS sur HTTPS, X-Content-Type-Options, X-Frame-Options, COOP, Referrer-Policy. Les pages privées et l'API doivent envoyer `Cache-Control: no-store`.
- Lire les journaux du panneau sans recopier de données personnelles dans un rapport. Confirmer l'absence d'erreurs 500, d'extension manquante et de table absente.

Créer des comptes, commandes, consultations, témoignages ou notifications de test **uniquement sur une préproduction avec base isolée**. Ne pas envoyer de commande ou message WhatsApp réel simplement pour valider le paquet.

## 6. Retour arrière

1. Suspendre les écritures et relever l'heure et l'empreinte du paquet déployé.
2. Restaurer la sauvegarde des fichiers. Pour restaurer **toute la base SQL**, s'assurer qu'aucune écriture légitime n'est survenue depuis la sauvegarde; sinon une restauration complète effacerait ces commandes/demandes. Dans ce cas, établir un plan de restauration sélective.
3. La table de consentement est additive; l'ancien backend l'ignore. La migration a remis `approved=0` aux avis historiques sans consentement, ce qui empêche leur réapparition même après restauration des seuls fichiers anciens. **Si la sauvegarde SQL antérieure est aussi restaurée, ses anciennes approbations reviennent**; avant de rouvrir l'ancien code, désapprouver ces avis à nouveau ou garder l'API témoignages hors service jusqu'à correction. Ne pas modifier la base sans nouvelle sauvegarde.
4. Vérifier `/api/health`, les pages et la confidentialité des témoignages après restauration, puis rouvrir le site.
