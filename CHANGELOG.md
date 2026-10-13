# Historique des versions — E-Digit Shop

Le fichier `VERSION` contient le numéro de la dernière livraison de référence.
Chaque livraison correspond à un tag Git annoté `vX.Y.Z`. Les commits entre deux
livraisons décrivent les étapes de travail sans créer une nouvelle livraison.

## 1.0.1 — 2026-10-13

- Correction de la validation manuelle des paiements Laravel sans email client.
- Conservation du paiement lorsque les notifications sont désactivées ; le reçu
  destiné à une adresse valide reste en attente d'envoi jusqu'à leur réactivation.
- Bouton « Valider le paiement » distinct du suivi de commande, confirmation
  explicite, motif des blocages et état d'envoi du reçu affichés dans l'administration.
- Aucun changement de schéma de base de données ni des paiements existants.
- Vérifications : 17 tests serveur (156 assertions), 253 contrôles de l'interface
  sur 12 largeurs d'écran et formatage PHP.

## 1.0.0 — 2026-10-10

- Première version de référence enregistrée dans Git à partir de l'état local
  existant : site PHP, application Laravel, ressources, scripts et tests.
- Ajout de la règle prioritaire de suivi Git dans `AGENTS.md`.
- Renforcement des exclusions des secrets, données privées, fichiers
  temporaires et livrables générés.
- Protection Apache interdisant l'accès HTTP au dossier `.git`.
- Ce numéro marque le début du suivi officiel. Il ne représente pas le nombre
  de corrections antérieures, ne reconstitue pas leur historique et ne certifie
  pas que le serveur en ligne utilise exactement cet état.

Les archives antérieures restent dans `releases/`, hors du dépôt Git.
Les versions suivantes utiliseront X.Y.Z : correctif (Z), fonctionnalité
compatible (Y), changement incompatible (X).
