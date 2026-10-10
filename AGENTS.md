# Consignes prioritaires du projet E-Digit Shop

## Git et versions : exigence prioritaire de l'utilisateur

Cette exigence a été confirmée le 10 octobre 2026 et s'applique à tout le projet.

- Conserver le dépôt Git à la racine du projet. Avant de modifier des fichiers,
  vérifier la branche et l'état du dépôt avec `git status`.
- Préserver les modifications déjà présentes et ne jamais les annuler, les
  écraser ou les inclure sans examen dans un commit sans rapport avec la tâche.
- Après chaque lot cohérent de modifications, effectuer les vérifications
  adaptées, examiner le diff et créer un commit descriptif. L'utilisateur a
  autorisé ce suivi permanent : aucune confirmation supplémentaire n'est
  nécessaire pour un commit local entrant dans le périmètre de sa demande.
- Ne pas présenter des modifications comme enregistrées tant que le commit
  n'existe pas. Si un commit est impossible, expliquer précisément le blocage.
- Pour chaque nouvelle livraison du site, mettre à jour `VERSION` et
  `CHANGELOG.md`, puis créer un tag annoté `vX.Y.Z` sur le commit correspondant.
  Un correctif augmente Z, une fonctionnalité compatible augmente Y et une
  rupture de compatibilité augmente X. Ne pas déplacer un tag déjà publié.
- Ne jamais ajouter les secrets, fichiers `.env` réels, données clients,
  bases de données, sessions, journaux, sauvegardes ou archives de livraison.
  Vérifier les exclusions avant chaque commit ; ne pas forcer l'ajout d'un
  fichier ignoré sans en avoir vérifié le contenu et la nécessité.
- Git conserve le code et les ressources nécessaires au site. Les sauvegardes
  de données et les livrables générés restent des sauvegardes séparées.
- Ne pas publier le dépôt ni pousser vers un service distant sans une demande
  de l'utilisateur. Ne pas réécrire l'historique sans autorisation explicite.
- En fin de tâche ayant modifié le projet, indiquer le commit créé, la version
  de livraison quand elle change, les contrôles effectués et les éventuelles
  modifications restant à enregistrer.

## Portée des consignes existantes

Pour les fichiers sous `laravel/`, lire et respecter également
`laravel/AGENTS.md` et les règles locales applicables. Ces consignes complètent
l'exigence de suivi Git ; elles ne la remplacent pas.
