# Audit frontend — 28 septembre 2026

Analyse statique des scripts applicatifs, tests de sécurité locaux et corrections dans le périmètre du code fourni. Aucun déploiement ni test intrusif du site public. Les contrôles ci-dessous ne constituent pas une certification OWASP ASVS ni un audit exhaustif de l'hébergement.

## Constats et corrections

| Gravité | Constat avant correction | Preuve dans le code initial | Correction |
|---|---|---|---|
| Moyenne | Liens de catalogue et réseaux sociaux pouvaient utiliser un protocole actif. L'échappement HTML protégeait les attributs sans valider la destination. | `productSourceUrl()` retournait `sourceUrl` tel quel ; liens sociaux construits à partir de `.url`. Un `javascript:...` restait un lien exécutable. | Validation avant rendu : HTTPS externe ou HTTP du même site, refus des contrôles, antislashs, identifiants dans l'URL et URL commençant par `//`. Images limitées au répertoire local `img/`, aux extensions images et sans paramètres. Vérification dans boutique, compte et administration. |
| Moyenne | Données de commande et coordonnées présentes dans le stockage de l'onglet. | `saveCheckoutDraft()` persistait les champs du formulaire ; `edigit_last_order_v1` contenait l'objet commande ; le reçu contenait une URL WhatsApp avec les coordonnées dans son message. | Brouillon uniquement en mémoire de page. Suppression des anciennes clés dès chargement. Reçu limité au numéro et à une expiration d'une heure ; lien de reprise après rechargement contenant uniquement ce numéro. Cases de consentement et mots de passe exclus de la capture/restauration. |
| Moyenne | Avis non validés affichés immédiatement et avis statiques sans preuve de consentement. | Soumission : `publicTestimonials.unshift(testimonial)` avant modération. Données `EDIGIT_TESTIMONIALS` et avis de secours fabriqué. | Suppression des avis statiques et du secours ; affichage des seuls avis API avec `approved === true` et `hasPublicationConsent === true`. Aucun ajout public à la soumission. Accord distinct, explicite et décoché pour nom/pseudonyme, ville, note et texte. Possibilité de retrait indiquée. Administration : publication désactivée sans preuve d'accord. Le contrôle serveur reste l'autorité. |
| Moyenne | Anciennes bibliothèques jQuery/jQuery UI avec correctifs de sécurité disponibles. | En-têtes initiaux jQuery 3.3.1, jQuery UI 1.12.1. | Mise à jour des bibliothèques et références coordonnée dans l'audit principal. Voir inventaire et rapport principal pour les versions finales. |
| Faible | Catalogue/remises publics modifiables à partir d'anciens brouillons d'administration dans `localStorage`. | `loadCatalogProducts()` fusionnait `edigit_admin_products_v1` ; remises locales chargées hors API. | Catalogue de secours fourni avec le code, catalogue/remises en ligne fournis par l'API. Anciennes clés locales supprimées. Panier normalisé : ID connu et quantité entière bornée. Calcul des montants définitifs côté serveur. |
| Faible | Réponses brutes non JSON et détails d'environnement présentés dans l'interface. | `parseResponse()` transformait toute réponse texte en message d'erreur ; messages WAMP/Apache/MySQL. | Message générique en cas de réponse non JSON ou invalide ; messages utiles au client sans détails d'infrastructure. Suppression de journalisation de l'objet erreur de commande. |
| Faible | Gestionnaires `onerror` générés dans le HTML incompatibles avec une politique CSP stricte. | Images logo, boutique et administration avec attribut `onerror`. | Gestionnaires JavaScript `error` capturés, sans code inline. Les attributs et textes dynamiques restent échappés. |
| Faible | Réponses et liens externes nécessitant un durcissement préventif. | Client API configurable, stockage HTTP par défaut ; `window.open()` sans protection explicite. | Client API limité au chemin `/api/` du même site, refus des chemins traversants/échappés, `credentials: same-origin`, `cache: no-store`, redirections refusées. Ouvertures WhatsApp avec `noopener,noreferrer`. Données privées d'administration retirées du DOM à la déconnexion. |

## Cache et informations commerciales

Le service worker conservait déjà les API et pages HTML hors cache. La version de cache a été renouvelée pour retirer les anciens fichiers. Les ressources avec paramètres sont désormais exclues : aucune URL contenant une donnée dans sa chaîne de requête ne peut être persistée. Les réponses `private`/`no-store`, redirections et erreurs ne sont pas mises en cache. La page hors connexion reste une réponse générique 503 sans données client.

Les descriptions locales AlphaSpin Ultra ne promettent plus de protection contre les rayonnements, d'effet médical, d'infusion énergétique ou de modification de l'eau. Les mentions « matériaux certifiés » et « biologique » sans justificatif fourni ont été retirées. Les formations réseau mentionnent l'absence de revenu garanti. La fiche produit explique les BV comme volume commercial, sans devise, paiement, placement ou revenu garanti, et renvoie aux conditions de vente. Le pied de page inclut la politique de cookies/stockage local.

L'analyse des statistiques applicatives n'a pas trouvé de cookie de suivi, identifiant, adresse personnelle, référent ou paramètres de navigation dans le payload `analytics.js`. Le respect DNT/GPC et l'exclusion des pages privées sont maintenus. Cela ne remplace pas la vérification des journaux ou services installés par l'hébergeur.

## Validation

- `node tests/frontend-security.cjs` : **98 contrôles réussis**. Cas malveillants de protocole/URL, images externes/traversantes, accès API hors origine, réponse contenant un détail sensible, publication sans accord, séparation avis soumis/publiés, absence de coordonnées dans le stockage de commande, exclusions du cache. Les prises de rendez-vous vérifient la case cochée puis transmettent un accord booléen `true` compatible avec le serveur ; tests de refus d'une case décochée ou d'une valeur différente. Les fiches Nutrition, Living et Beauty affichent les précautions de composition/allergènes et d'orientation médicale.
- `node tests/regression.cjs` : **36 contrôles réussis**. Routage API en sous-répertoire, commande enregistrée avant ouverture WhatsApp, maintien du panier en cas d'échec, sérialisation et politique de cache.
- Vérification syntaxique Node des scripts applicatifs modifiés et du service worker : réussie.

Les tests isolés reproduisent les opérations sensibles et ne remplacent pas un parcours navigateur réel ni les contrôles serveur. Les anciens avis sans preuve d'accord sont volontairement retirés de l'affichage public.

## Fichiers concernés

`js/bzzworld-store.js`, `js/bzzworld-products.js`, `js/edigit-api.js`, `js/edigit-admin.js`, `js/edigit-account.js`, `js/consultation.js`, `js/main.js`, `service-worker.js`, `tests/frontend-security.cjs`.

## Sources primaires sur les dépendances

- [Avis officiel jQuery — CVE-2020-11022](https://github.com/jquery/jquery/security/advisories/GHSA-gxr4-xjj5-5px2) : versions antérieures à 3.5.0 affectées lors de manipulation de HTML non fiable.
- [Annonce officielle jQuery UI 1.13.0](https://blog.jqueryui.com/2021/10/jquery-ui-1-13-0-released/) : correctifs XSS dans les options Datepicker et `position()`. La version initiale 1.12.1 les précédait.

La version initiale Bootstrap 4.4.1 a été inventoriée. Aucune CVE spécifique n'est affirmée sur la seule base de son ancienneté. La compatibilité des fenêtres modales impose une migration étudiée avant changement de version majeure ; voir rapport principal.
