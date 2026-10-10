# E-Digit Shop — test de charge contrôlé du 29 septembre 2026

## Périmètre

Test de lecture sur le site en production, `GET /api/catalog`, sans connexion, commande, modification de compte ni écriture en base. Le script reproductible est `tests/load-readonly.mjs`. Chaque étape s'arrêtait si une réponse n'était pas HTTP 200 ou si le 95e percentile dépassait 5 secondes. Une réponse du catalogue représentait 21 142 octets.

| Requêtes simultanées | Requêtes | Débit observé | Latence médiane | Latence p95 | Plus lente | HTTP 200 |
| ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| 1 | 10 | 3,00/s | 211 ms | 1 199 ms | 1 199 ms | 10/10 |
| 3 | 30 | 6,14/s | 236 ms | 1 228 ms | 1 230 ms | 30/30 |
| 5 | 50 | 11,15/s | 210 ms | 1 230 ms | 1 388 ms | 50/50 |
| 10 | 100 | 25,31/s | 200 ms | 1 200 ms | 1 250 ms | 100/100 |

**Résultat :** 190 réponses HTTP 200 sur 190. Aucun échec n'a été observé dans cette courte fenêtre, jusqu'à 10 requêtes simultanées.

## Interprétation et suite

Ce résultat vérifie un chemin de lecture essentiel à faible et moyenne concurrence. Il ne mesure ni une journée entière de trafic, ni les utilisateurs réellement connectés, ni le panier et les commandes, ni la résistance à des centaines ou milliers de visiteurs. Le débit indiqué dépend du réseau et de la machine du test. Il ne faut pas extrapoler 25 requêtes/s à un trafic soutenu en production.

Avant une promesse de forte capacité, préparer une copie de préproduction sur l'offre d'hébergement envisagée avec une base anonymisée et un catalogue représentatif ; mesurer les parcours complets (accueil, catalogue, fiche produit, connexion, panier, commande de test), puis surveiller p95/p99, erreurs HTTP, CPU, mémoire, workers PHP et connexions à la base. Augmenter la charge par paliers avec critères d'arrêt. Garder le test d'écriture à l'écart du site de production.
