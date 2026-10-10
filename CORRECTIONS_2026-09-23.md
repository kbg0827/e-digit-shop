# Corrections du 23 septembre 2026

Corrigé et vérifié sur la copie locale http://127.0.0.1:8765/. Aucune mise en ligne effectuée. Les données fictives restent dans une base isolée et aucune notification n’a été envoyée.

## Commandes WhatsApp — priorité 1

Les liens « Commander » ouvraient directement WhatsApp sans appeler le serveur. Les boutons des cartes produits et des fiches ajoutent désormais le produit au panier et ouvrent le formulaire de commande. La quantité de la fiche est conservée. Le serveur enregistre la commande et ses articles après validation des coordonnées. Le numéro apparaît avant le lien WhatsApp. Le client doit encore appuyer sur Envoyer dans WhatsApp.

En cas d’erreur, le panier reste disponible. Aucun lien d’envoi d’une commande non enregistrée n’est proposé. Le bouton est bloqué pendant l’enregistrement. Les liens de conseil/contact restent des contacts directs.

## Consultation — priorité 1

La collecte des champs omettait les cases cochées et les champs cachés. Le serveur refusait donc la demande pour absence d’acceptation des conditions. Ces champs sont maintenant transmis, ainsi que la date et l’heure séparées. Le bouton est désactivé pendant l’envoi. La confirmation reste visible et précise que le créneau doit encore être confirmé.

## Vérifications

- Parcours navigateur : commande ED20260923-00001 enregistrée, avec ses articles dans order_items. Lien WhatsApp affiché après confirmation.
- Parcours navigateur : consultation n°1 enregistrée, type Conseils Business, créneau 2026-10-01 à 14:30, format En ligne.
- Lecture directe de la base après ces parcours : les deux demandes et leurs détails sont conservés.
- Quatre demandes invalides refusées : consentement absent, date impossible, heure invalide, téléphone invalide.
- 26 contrôles JavaScript réussis, 22 contrôles de validation PHP réussis, contrôles du compteur d’audience réussis et syntaxe de 48 fichiers PHP vérifiée.

## Prévisualisation et livraison

La prévisualisation utilisait un port de base indisponible. Une base MariaDB isolée fonctionne maintenant sur 127.0.0.1:3308, avec PHP sur le port 8765. Sa configuration est hors du projet, dans le dossier temporaire edigit-repair-20260920. La configuration de production n’a pas été modifiée. Ces services ne redémarrent pas automatiquement avec Windows.

L’archive releases/edigit-shop-corrections-20260923.zip rassemble les corrections de cette session et celles de l’audit précédent. Elle exclut les configurations .env, la base de test, les tests, les rapports et les statistiques locales.

Pour la mise en ligne : sauvegarder les fichiers et la base hébergés, conserver la configuration .env, appliquer les migrations nécessaires, puis vérifier /api/health et les deux parcours sur l’hébergement. L’archive seule ne configure pas l’accès à la base de production. Les notifications automatiques dépendent de leur configuration et du traitement de la file d’envoi.

Les corrections précédentes incluent le compteur d’audience interne, les images, le référencement, le mobile, le cache et les pages légales. Le nom légal et l’adresse complète de l’éditeur restent à fournir : ils ne peuvent pas être déduits avec certitude du nom du site.
