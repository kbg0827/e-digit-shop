# Sécurité d’E-Digit Shop

Ce document concerne le code de la boutique E-Digit Shop fourni dans ce dossier. Il ne garantit pas que les mêmes fichiers soient déjà installés sur le site public.

## Signaler une vulnérabilité

Écrivez à [centreeaide@gmail.com](mailto:centreeaide@gmail.com) avec l’objet « Sécurité E-Digit Shop ». Décrivez la page ou la fonction concernée, l’effet observé, les étapes minimales de reproduction et, si possible, une correction proposée. N’envoyez ni mot de passe, ni données de clients, ni code d’exploitation public. Ne testez pas les comptes ou les commandes d’autrui.

L’exploitant doit confirmer la réception et organiser le traitement du signalement. Aucun délai de réponse garanti n’est annoncé ici. Une divulgation publique devrait attendre la correction et la coordination avec l’exploitant.

## Exploitation et mises à jour

- La configuration privée se trouve dans `php-api/.env` sur le serveur. Le modèle `php-api/.env.example` ne contient aucune valeur de production. Ne pas publier le fichier privé, les sauvegardes SQL, les journaux, les archives de déploiement ou les fichiers de diagnostic.
- En production, utiliser HTTPS, `APP_ENV=production`, `APP_DEBUG=0`, `AUTO_MIGRATE=0` et une URL publique HTTPS exacte. La migration ponctuelle du consentement est décrite dans `DEPLOYMENT.md`.
- Les secrets administrateur, MySQL, SMTP et d’intégration doivent être uniques et renouvelés si leur exposition est suspectée. Le hash SHA-256 historique du code administrateur est accepté uniquement pendant la transition ; préférer un nouveau `password_hash`.
- Les composants JavaScript tiers intégrés au site doivent être inventoriés et mis à jour avec leurs correctifs. Vérifier l’archive de publication et le site après toute mise à jour.
- L’hébergeur doit conserver des sauvegardes restaurables, des journaux d’erreur privés, des permissions adaptées, un certificat TLS valide et une version PHP maintenue. Les points à confirmer figurent dans `A_FAIRE_HEBERGEUR.md`.

Les contrôles réalisés sur cette copie et leurs limites figurent dans `AUDIT_GLOBAL_2026-09-28.md`. Ils ne constituent pas une certification de l’hébergement ou de la conformité.
