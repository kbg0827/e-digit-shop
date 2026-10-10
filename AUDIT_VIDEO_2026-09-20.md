**Vérification des 20 points de la vidéo — E-Digit Shop**

Audit du 20 septembre 2026, heure de Lagos. Projet : [e-digitshop.onlinewebshop.net](https://e-digitshop.onlinewebshop.net/).

**Résultat : plusieurs bases sont en place, mais la liste de la vidéo n’est pas entièrement satisfaite.** Les corrections les plus urgentes concernent la redirection HTTPS, les chemins des appels API depuis les fiches produit, la gestion des erreurs et l’affichage de la commande sur mobile.

La vidéo dure 42,73 secondes. Ses 20 recommandations apparaissent et sont énoncées avant environ 35,7 secondes. Le point 3 concerne les **clés API secrètes hors du navigateur**, et le point 6 inclut aussi les **meta descriptions**. La phrase finale invitant à s’abonner au créateur ne concerne pas le projet et n’a donné lieu à aucune action.

Les recommandations de la vidéo ont été utilisées comme critères d’audit. Aucun code applicatif ni réglage du site public n’a été modifié. Aucune commande, inscription, consultation ou communication WhatsApp n’a été envoyée.

| Nº | Point de la vidéo | Verdict | Constat pour E-Digit Shop |
|---|---|---|---|
| 1 | Politique de confidentialité / « page RGPD » | À compléter | Page présente. Finalités, données, destinataires et droits sont décrits ; les bases légales, informations de réclamation et durées ou critères de conservation suffisamment précis restent à compléter si le RGPD s’applique. Une page seule ne prouve pas la conformité. |
| 2 | Conditions générales d’utilisation — CGU | Absentes | Des conditions de vente existent, mais aucune page CGU dédiée n’a été trouvée. Distinguer ce manque par rapport à la vidéo de l’obligation juridique applicable à l’activité. |
| 3 | Retirer les clés API secrètes du navigateur | Satisfait sur le périmètre contrôlé | API et configuration sensibles côté PHP/environnement. Aucun secret API identifié dans les scripts applicatifs inspectés. Les accès HTTP à `php-api/.env` et `php-api/config.php` renvoient 403. |
| 4 | Forcer HTTPS | Échec confirmé | HTTPS fonctionne, mais l’adresse HTTP renvoie 200 sans redirection. HSTS est présent en HTTPS ; il ne remplace pas la redirection lors d’une première visite en HTTP. |
| 5 | Bandeau de consentement aux cookies | Absent ; besoin conditionnel | Aucun bandeau ni outil publicitaire/analytics identifiable dans les sources examinées. Le code utilise des stockages techniques. L’absence de bandeau n’est pas automatiquement fautive pour des traceurs strictement nécessaires. |
| 6 | Meta title et meta description | Présents ; cohérence à améliorer | Métadonnées spécifiques sur les pages vérifiées. Le titre précis des ebooks est ensuite remplacé par un titre plus générique en JavaScript. |
| 7 | Image de prévisualisation sociale | Partiel | Balises Open Graph et Twitter présentes. L’image par défaut est un logo de seulement 98 × 31 pixels ; les produits et annonces ont des images spécifiques. Aperçu réel WhatsApp/Facebook non envoyé ni testé. |
| 8 | Favicon | Présent ; incomplet | Favicon PNG accessible, mais logo rectangulaire peu adapté. Les deux icônes d’installation 192 et 512 pixels sont absentes et renvoient 404. |
| 9 | Sitemap et robots.txt | Accès validé | Les deux fichiers publics répondent 200 ; les 46 destinations du sitemap répondent également 200. Le champ de dernière modification est cependant fixé au jour courant sans suivre les modifications réelles. |
| 10 | Textes alternatifs des images | Présents ; qualité à revoir | Aucun attribut alt manquant dans les pages observées au navigateur. Les produits ont des descriptions. Certains alt initiaux vides sont remplacés par une formule générique, y compris potentiellement pour des images décoratives. |
| 11 | Compression des images | Partiel | 19 images WebP et du chargement différé sont présents. L’affiche d’annonce pèse 1,98 Mo ; aucune variante responsive via srcset n’a été trouvée dans les gabarits examinés. |
| 12 | Vitesse des pages | Optimisations nécessaires | CSS/JS volumineux, absence de compression HTTP sur les ressources testées et de durée de cache explicite. Mesures de transfert réalisées ; aucun score Lighthouse ni résultat Core Web Vitals obtenu. |
| 13 | Contraste des couleurs | Échec mesuré | « En stock » : 3,81:1 ; certains « 25 BV » : 2,16:1. Ces petits textes sont sous le seuil de référence 4,5:1. |
| 14 | Site responsive | Partiel ; défaut confirmé | Accueil correct aux largeurs contrôlées. Sur la commande, le titre reste à 70 px et dépasse l’écran : largeur de document 433 px pour une zone utile de 375 px à une fenêtre de 390 px. |
| 15 | Page 404 personnalisée | Échec confirmé | Une adresse inconnue affiche l’erreur Apache en anglais. Une fiche produit inconnue renvoie 200 avec Angel Moon au lieu d’une vraie erreur 404. |
| 16 | Réparer les liens cassés | Échec confirmé | Trois ressources renvoient 404. Les appels API et liens WhatsApp construits depuis les adresses /produit/… peuvent aussi utiliser des chemins incorrects. |
| 17 | Validation des formulaires | Partielle | Contrôles navigateur et serveur présents. Plusieurs vérifications serveur restent insuffisantes : téléphone/date de consultation, email de commande, longueurs du profil. |
| 18 | Protection anti-spam | Présente ; à renforcer | Limitation par IP, champs pièges et modération des témoignages. La limitation est abandonnée si son fichier temporaire ne peut pas être ouvert/verrouillé. Résistance en charge non testée. |
| 19 | Outil d’analytics | Non trouvé | Aucun outil identifiable dans les sources/HTML inspectés. Les statistiques éventuelles de l’hébergeur n’ont pas été accessibles. |
| 20 | Un appel à l’action clair | Partiel ; choix éditorial | L’accueil présente « Explorer la boutique » et « Demander conseil », plus « Prendre rendez-vous » dans l’en-tête. Une action principale existe visuellement, mais les cartes multiplient Commander, Panier, Conseil et Voir détail. Clarifier la priorité commerciale par page. |

**Corrections prioritaires et preuves**

1. **Rediriger systématiquement HTTP vers HTTPS.** Le contrôle direct de [l’adresse HTTP](http://e-digitshop.onlinewebshop.net/) renvoie 200 et aucun en-tête Location. Les sources définissent uniquement HSTS lorsque HTTPS est déjà actif : [.htaccess](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/.htaccess:12). Une fois corrigé, contrôler une redirection 301/308 conservant chemin et paramètres.

2. **Corriger la construction des adresses depuis les fiches produit.** [edigit-api.js](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/js/edigit-api.js:34) résout `./api/catalog` par rapport à `window.location.href`. Depuis `/produit/angel-moon`, cela donne `/produit/api/catalog`, qui renvoie 404, alors que `/api/catalog` répond 200 et retourne 34 produits au moment du contrôle. Le catalogue de secours peut masquer cette panne. [bzzworld-store.js](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/js/bzzworld-store.js:377) peut également construire `/produit/produit/angel-moon` dans le message WhatsApp. Calculer ces liens depuis la base réelle du site, puis vérifier catalogue et favoris depuis une fiche.

3. **Réparer la page de commande sur téléphone.** Le titre de [checkout.php](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/checkout.php:129) hérite de la taille globale de 70 px ([style.css](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/css/style.css:54)), sans adaptation dans [la règle du titre](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/css/style.css:231). Son texte occupe 418 px dans un bloc de 345 px à la largeur de fenêtre 390 px. Le mot « commande » est coupé visuellement ; le défilement horizontal est confirmé à 390 et 320 px. À 1440 px, ce débordement n’apparaît pas.

4. **Mettre en place une vraie réponse 404.** L’[adresse inconnue contrôlée](https://e-digitshop.onlinewebshop.net/verification-page-inexistante-20260920) répond 404 avec une page Apache en anglais et une erreur supplémentaire de gestion ErrorDocument. La [fiche produit inconnue contrôlée](https://e-digitshop.onlinewebshop.net/produit/verification-inexistante-20260920) répond 200 et affiche Angel Moon : [product-details.php](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/product-details.php:74) remplace le produit absent par le premier du catalogue. Retourner une page explicite, un statut 404 et des liens vers l’accueil/la boutique.

5. **Rétablir ou retirer les ressources manquantes.** Les adresses publiques `/js/pwa.js`, `/img/icons/icon-192.png` et `/img/icons/icon-512.png` répondent 404. Références : [seo.php](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/includes/seo.php:198), [manifest.webmanifest](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/manifest.webmanifest:13) et [service-worker.js](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/service-worker.js:16). La simple présence d’un service worker dans le dossier ne démontre pas une application installable fonctionnelle.

6. **Renforcer les validations serveur.** [Consultations](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/php-api/submissions.php:218) accepte un téléphone simplement non vide et des champs de date/format insuffisamment contraints ; [commandes](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/php-api/orders.php:149) normalise l’email sans validation équivalente à celle de l’inscription ; [profil](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/php-api/accounts.php:242) manque de contrôles de longueur. Ces constats viennent du code : aucune donnée volontairement invalide n’a été envoyée en production.

7. **Assurer la continuité du parcours WhatsApp.** En lecture du code, [bzzworld-store.js](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/js/bzzworld-store.js:2406) vide le panier après la réponse API même si l’ouverture de WhatsApp échoue. La confirmation est construite sans lien de secours par [clearCheckoutAfterWhatsapp](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/js/bzzworld-store.js:2330), tandis que le message invite à cliquer sur « Envoyer sur WhatsApp ». Conserver un lien réutilisable et distinguer commande enregistrée, fenêtre ouverte et message réellement envoyé. Aucun envoi réel n’a été effectué pour cette vérification.

**Mesures de lisibilité et de performance**

Les contrastes suivants ont été calculés à partir des couleurs réellement appliquées dans le navigateur, sur des fonds unis. Les dégradés n’ont pas été comptés dans ces mesures.

| Texte observé | Couleur du texte | Fond | Rapport |
|---|---|---|---:|
| En stock, 11 px | #0077ff | #eef7ff | 3,81:1 |
| Beauty, 11 px | #0077ff | #ffffff | 4,13:1 |
| Certains 25 BV, 14 px | #b1b0b0 | #ffffff | 2,16:1 |
| Lien politique de confidentialité, 13 px | #0077ff | #f4f9fd | 3,90:1 |

Le seuil WCAG de référence est 4,5:1 pour le texte courant, avec des exceptions notamment pour le grand texte. Ces valeurs constituent des défauts concrets ; elles ne sont pas un audit complet de conformité d’accessibilité. [Référence W3C](https://www.w3.org/WAI/WCAG21/Understanding/contrast-minimum).

Sur la copie locale, l’accueil référence 8 CSS totalisant 434 864 octets et 13 scripts totalisant 817 899 octets, soit environ **1,25 Mo avant images, polices et API**. Cette somme de fichiers n’est pas une mesure de poids total rendu ni de cache utilisateur.

| Ressource publique | Taille transférée | Première réponse | Transfert terminé |
|---|---:|---:|---:|
| Accueil, trois mesures | 43 681 octets | 0,578–0,603 s | 0,902–0,944 s |
| CSS principal | 174 312 octets | 0,592 s | 1,123 s |
| Script boutique | 128 515 octets | 0,598 s | 1,114 s |
| Affiche d’annonce PNG | 1 976 221 octets | 0,574 s | 1,852 s |

Mesures isolées depuis la connexion de contrôle, sans simulation de réseau mobile lent. Les ressources HTML/CSS/JS testées n’annoncent pas de Content-Encoding malgré la négociation de compression. Les ressources statiques contrôlées ont ETag/Last-Modified mais pas Cache-Control/Expires explicites : il existe donc une validation de cache, mais pas de politique de fraîcheur explicite observée. [Accueil](https://e-digitshop.onlinewebshop.net/), [CSS](https://e-digitshop.onlinewebshop.net/css/style.css?v=20260807-annonces1), [script boutique](https://e-digitshop.onlinewebshop.net/js/bzzworld-store.js?v=20260807-filters1), [affiche](https://e-digitshop.onlinewebshop.net/img/annonces/offre-stage-formation-edigit.png).

Optimiser l’affiche, produire des images à la taille des vignettes, compresser les ressources textuelles, définir le cache des fichiers versionnés et charger prioritairement l’image principale. Le chargement différé des produits est présent dans [bzzworld-store.js](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/js/bzzworld-store.js:768), mais ce helper sert aussi aux images du héros.

L’appel PageSpeed Insights mobile a été refusé avec HTTP 429 pour quota. **Aucun score Lighthouse, LCP, INP ou CLS n’est revendiqué.** Les temps ci-dessus ne remplacent pas ces mesures. [Référence sur les Core Web Vitals](https://web.dev/articles/vitals).

**Ce qui est déjà en place**

- L’[API de santé](https://e-digitshop.onlinewebshop.net/api/health) répond 200 avec `ok: true`, base de données prête et environnement production.
- Les deux chemins de configuration sensibles testés répondent 403. Les valeurs secrètes n’ont pas été reproduites dans les résultats.
- Les [robots](https://e-digitshop.onlinewebshop.net/robots.txt) et le [sitemap](https://e-digitshop.onlinewebshop.net/sitemap.xml) sont accessibles. Les 46 destinations ont été vérifiées avec HEAD ; cela confirme leur réponse HTTP, pas chaque fonction interne.
- Titres, descriptions, balises sociales et favicon sont générés dans [includes/seo.php](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/includes/seo.php:169).
- Les formulaires disposent déjà de plusieurs validations et protections. Limitation IP : [helpers.php](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/php-api/helpers.php:301) ; honeypots/modération : [submissions.php](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/php-api/submissions.php:68).
- À 390 px, aucun débordement de document n’a été observé sur accueil, boutique, fiche Angel Moon, consultation et inscription. Accueil également vérifié à 320 et 1440 px. Cela ne couvre pas tous les états, menus, produits et appareils.
- Dans les pages observées, aucune image chargée en erreur n’a été relevée. Les icônes PWA manquantes sont des ressources distinctes.

**Nuances sur les recommandations de la vidéo**

Une « page RGPD », un bandeau cookies et un outil d’analytics ne doivent pas être ajoutés mécaniquement. Le projet est présenté comme établi en RDC ; le RGPD peut néanmoins s’appliquer selon les personnes et activités visées dans l’Union européenne. Le sélecteur de marché Europe justifie d’examiner ce point, sans suffire à trancher juridiquement à lui seul. [Champ territorial, article 3](https://www.cnil.fr/fr/reglement-europeen-protection-donnees/chapitre1).

Si le RGPD est applicable, compléter l’information sur les bases légales, conservation et droits selon les traitements réels ; les informations doivent être compréhensibles et accessibles. Les coordonnées d’hébergement restent aussi à finaliser dans [les mentions légales](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/includes/legal-page.php:20). [Information des personnes, CNIL](https://www.cnil.fr/fr/conformite-rgpd-information-des-personnes-et-transparence).

Les traceurs strictement nécessaires à l’authentification ou au panier peuvent être exemptés de consentement dans le cadre européen. L’ajout ultérieur de publicité ou de certains outils de mesure imposerait de réévaluer les traceurs et le consentement. Aucun examen exhaustif des stockages de tous les parcours authentifiés n’a été effectué. [Cookies et traceurs, CNIL](https://www.cnil.fr/fr/cookies-et-autres-traceurs/que-dit-la-loi).

Un outil d’analytics est un choix de mesure, pas une condition technique indispensable à l’ouverture de la boutique. De même, « un seul appel à l’action » est une recommandation éditoriale : privilégier une action principale par écran/parcours, sans supprimer les actions utiles d’un site marchand.

**Limites et points de fonctionnement supplémentaires**

Cet audit combine lecture de code, vidéo/transcription locale, requêtes publiques GET/HEAD, consultation du site rendu et mesures DOM. Il ne certifie ni conformité juridique complète, ni sécurité exhaustive, ni fonctionnement des transactions de bout en bout. Aucun test de charge, connexion administrateur, création de compte ou message externe n’a été effectué. Aucun environnement PHP/MySQL local exploitable n’a été identifié au début du contrôle.

Les notifications ont un mécanisme de file d’attente ([notifications.php](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/php-api/notifications.php:23)), mais aucune tâche exécutant son traitement n’a été trouvée dans cette copie ; une tâche externe de l’hébergeur reste possible. Leur livraison ne peut donc pas être validée. Le dossier scripts est vide alors que [DEPLOYMENT.md](C:/Users/vigil/Downloads/Compressed/e-digitshop.onlinewebshop.net/e-digitshop.onlinewebshop.net/DEPLOYMENT.md:13) mentionne des scripts de préparation et de construction absents.

Avant de considérer la liste entièrement validée, corriger les défauts confirmés, vérifier le rendu mobile après correction et effectuer des essais de formulaires et de notifications dans un environnement de test.

