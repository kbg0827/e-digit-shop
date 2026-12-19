# Historique des versions — E-Digit Shop

Le fichier `VERSION` contient le numéro de la dernière livraison de référence.
Chaque livraison correspond à un tag Git annoté `vX.Y.Z`. Les commits entre deux
livraisons décrivent les étapes de travail sans créer une nouvelle livraison.

## 1.7.8 - 2026-12-19

- Conservation des textes et du déroulement modifiés dans l’administration lors de la publication des douze diapositives SilvieNaNa. Les diapositives sont désormais indépendantes du planning personnalisé.

## 1.7.7 - 2026-12-19

- En-tête blanc, navigation, icônes et pied de page communs aux pages publiques Laravel, avec les couleurs de l’accueil.
- Menu sur deux lignes sur tablette, sélection du tarif lisible et commandes du menu mobile accessibles au clavier.
- Alignement des cartes, titres et boutons des programmes avec la boutique. Correction de la rubrique active sur les fiches Bien-être.
- Contrôles de la navigation commune et des liens vers les programmes dans les tests SEO.

## 1.7.6 - 2026-12-16

- Reprise fidèle des 12 diapositives SilvieNaNa avec leur transcription et leurs visuels originaux, accessibles individuellement depuis un sommaire.
- Remplacement de l’affiche de couverture SilvieNaNa par celle du document source.

## 1.7.5 - 2026-12-16

- Suppression des avertissements médicaux des pages Programme Bien-être.
- Ajustement responsive des images des programmes pour conserver l’ensemble du visuel sans rognage.

## 1.7.4 - 2026-12-16

- Correction du thème du header sur les pages Programme Bien-être : retour au header blanc, aux liens noirs et à la ligne rouge de la boutique E-Digit Shop.

## 1.7.3 - 2026-12-16

- Harmonisation des pages Programme Bien-être avec l’en-tête, le fil d’Ariane, les cartes, les couleurs rouges et le pied de page de la boutique E-Digit Shop.

## 1.7.2 - 2026-12-16

- Conservation du raccourci d’administration vers l’espace distributeurs présent sur la production, conjointement au chargement conditionnel de ses routes.

## 1.7.1 - 2026-12-16

- Préservation des routes du réseau distributeurs installé en production, avec chargement conditionnel pour les environnements où son module n'est pas installé.

## 1.7.0 - 2026-12-16

- Remplacement de la rubrique « Annonces » par « Programme Bien-être », avec un catalogue et une URL permanente par programme ; les anciennes URL redirigent vers le nouveau catalogue.
- Ajout de fiches administrables pour SilvieNaNa, ALPHA VMAX et ALPHA META, avec durées, présentations, objectifs, bénéfices attribués aux supports, déroulements, recommandations et visuels.
- Ajout de la gestion admin des programmes, de la publication des brouillons et du téléversement sécurisé des images.
- Ajout des liens WhatsApp personnalisés vers le +243 991 768 556 et des précautions de santé sur chaque fiche.
- Ajout de tests de fonctionnalités pour le catalogue, les URL, la gestion admin et les visuels.

## 1.6.1 - 2026-12-15

- Correctif boutique Laravel : la carte E-House reste affichée pendant les actualisations du catalogue et les libellés de prix « au détail » / « par set » sont préservés.
- Mise à jour de la référence du script de boutique pour éviter qu’un cache navigateur conserve l’ancienne version.

## 1.6.0 - 2026-12-08

- Intégration de la boutique E-House dans « Autres produits disponibles » sur l’accueil PHP et Laravel, avec son logo, sa bannière et un lien direct vers sa boutique.
- Les quatre univers E-House restent accessibles indépendamment du catalogue et du panier E-Digit Shop. La carte persiste lors des actualisations du catalogue et des prix.

## 1.5.0 - 2026-12-08

- Accueil et boutique allégés et visibles dès la réponse HTML. Le navigateur réutilise le catalogue public déjà chargé par PHP.
- Images WebP adaptées à la largeur de l’écran dès le rendu PHP, avec conservation des images personnalisées.
- Recherche temporisée et affichage par pages de 12 produits dans la boutique interactive.
- Comparatif des quatre formations par objectif et format avec sommaire et données structurées.
- Composition officielle des produits et assistant de questions, désactivé par défaut. Migration SQL et paramètres serveur fournis pour une activation contrôlée.
- Boutique pilote Dr Berthe à Lubumbashi avec catalogue partagé, panier séparé et commande via WhatsApp.

## 1.4.0 — 2026-11-08

- Positionnement international en français des titres, descriptions, H1, catégories et fiches commerciales.
- Présentation des tarifs par pays et maintien de l’adresse réelle et des conditions de livraison locales.
- Données structurées communes Organization et WebSite ; suppression du ciblage local systématique du commerce.
- Région CD explicitée pour les offres de référence RDC, sans présenter leur prix comme un tarif universel.
- Audit des 55 URL publiques et comparaison des pages d’accueil anglaise et française d’Alibaba.

## 1.3.0 — 2026-11-08

- Ajout du pixel Meta 1519065654613674 avec événement PageView après accord du visiteur.
- Choix publicitaire révisable, mémorisé 180 jours, respect de Do Not Track et Global Privacy Control.
- Exclusion des comptes, formulaires privés et commandes ; aucune correspondance avancée de coordonnées.
- Autorisation ciblée des domaines Meta dans la politique de sécurité et information sur les pages de confidentialité.

## 1.2.1 — 2026-11-07

- Retrait de la saisie manuelle du code promo dans le panier et la commande.
- Promotions éligibles appliquées automatiquement ; les anciennes sélections
  manuelles du navigateur sont effacées, sans supprimer les campagnes ni leur historique.
- Identifiants internes des offres masqués dans les résumés et messages clients.
- Ajout, modification, désactivation et suppression des promotions conservés
  dans l’administration et contrôlés par des tests d’interface.

## 1.2.0 — 2026-11-07

- Choix de la commune de Kinshasa dans le panier et la commande, avec possibilité
  d’inclure directement le forfait de livraison au total.
- Grille des 24 communes : 5 USD en zone proche et 10 USD en zone éloignée.
  Classement initial à partir des points de référence Google Maps et d’un seuil
  commercial de 10 km depuis l’avenue de la Gombe ; tarifs modifiables dans l’administration.
- Commune et montant conservés dans la commande, le compte client, les notifications
  et le reçu. Les modifications futures de tarifs ne changent pas les anciennes commandes.
- Prix de livraison relu côté serveur ; une remise ou les BV ne s’appliquent pas au transport.
- Choix mémorisé dans l’onglet entre le panier et la commande, sans stocker l’adresse complète.
- Migration additive PHP/MySQL et Laravel, sans réinitialisation des données existantes.
- Vérifications : 6 tests livraison (89 assertions), 8 tests promotions (81 assertions),
  57 contrôles métier livraison, 42 contrôles navigateur du panier et 282 contrôles
  administratifs sur 12 largeurs d’écran.

## 1.1.1 — 2026-11-07

- Suppression du numéro distributeur et de sa contrainte dans le panier,
  la commande et l’administration, y compris pour les offres déjà enregistrées.
- Cadeaux calculés selon le pays et chaque tranche complète de BV :
  100 BV = 1 cadeau, 200 BV = 2 cadeaux, 300 BV = 3 cadeaux pour les ventes flash.
- Les dates de validité et l’expiration automatique restent appliquées.
- Les cadeaux sont recalculés à chaque modification du panier et par le serveur ;
  les commandes historiques conservent leurs avantages enregistrés.
- Aucun changement de schéma ni réinitialisation des promotions nécessaire.
- Vérifications : 8 tests serveur (81 assertions), 525 contrôles métier,
  1 032 comparaisons des pays et quantités entre serveur et interfaces,
  et 40 contrôles navigateur du panier et de l’expiration sur mobile et ordinateur.

## 1.1.0 — 2026-11-06

- Mise à jour des neuf tarifs USA et BV d’après la fiche fournie.
- Application automatique des promotions éligibles selon le pays d’enregistrement,
  les BV du panier et les dates, avec contrôle serveur à la création de commande.
- Ventes flash du 1er au 10 novembre 2026 : un carton AlphaMeta, une boîte
  AlphaVmax ou un set ZenBru offert dès 100 BV, selon les pays des affiches.
- Expiration à minuit après le dernier jour inclus, heure locale du pays ;
  retrait de l’avantage dans un panier resté ouvert, sans tâche planifiée.
- Conditions et cadeaux modifiables dans l’administration ; numéro distributeur
  déclaré conservé pour vérification avant remise du cadeau.
- Historique des cadeaux conservé dans les commandes, notifications et comptes.
- Migration additive PHP/MySQL et Laravel ; mise à jour ciblée des prix USA
  existants sans réinitialiser le catalogue ni réactiver une offre désactivée.

- Vérifications : 16 tests Laravel (175 assertions), 206 contrôles métier,
  196 comparaisons navigateur/serveur, 18 tarifs USA vérifiés, contrôles
  navigateur du panier, 253 contrôles administratifs et suites de régression.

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
