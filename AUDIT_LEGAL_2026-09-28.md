# Audit des contenus et informations légales — 28 septembre 2026

## Portée et conclusion

Le cahier des charges fourni demande la sécurisation du code et l’amélioration des informations légales du site E-Digit Shop, boutique située à Kinshasa avec commandes principalement confirmées par WhatsApp. Les corrections sont locales ; elles ne constituent ni un déploiement ni une certification de conformité.

Les pages ont été réécrites d’après les fonctions effectivement présentes et les informations disponibles. Les coordonnées email et WhatsApp déjà affichées ont été conservées. Après le premier audit, le propriétaire a communiqué la dénomination « E-digit Distributions Inc. » et l’adresse « Avenue de la Gombe N°03 bis, Commune de la Gombe, en face du Lycée français, Kinshasa, RDC » ; ces éléments ont été ajoutés. Aucun numéro RCCM, identifiant fiscal, forme juridique définitive, durée de conservation commerciale, indemnité de stage ou certification produit n’a été inventé.

La conformité complète ne peut pas être conclue à partir du seul code : immatriculation et statut définitif de l’exploitant, conditions réelles des prestations, procédure de retour, conservation, contrats des prestataires et éventuelles formalités doivent être validés par le propriétaire et, si nécessaire, un conseil compétent en RDC.

## Constats, corrections et réserves

| Niveau | Preuve dans la version initiale | Correction / état |
|---|---|---|
| Élevée | `includes/legal-page.php` identifiait seulement « E-Digit shop », une « direction » et « Kinshasa » ; aucun RCCM ni adresse complète. | Le nom communiqué par le propriétaire et l’adresse complète sont désormais publiés dans les mentions et les données structurées, ainsi que sur la page contact. **À compléter :** document et numéro RCCM en cours d’obtention, identifiants fiscal/national applicables, forme juridique définitive, capital social le cas échéant et responsable de publication. |
| Élevée | CGV et `livraison-retours.php` indiquaient que remboursements et retours étaient simplement étudiés selon la situation ou l’accord confirmé. | Droits et modalités du Code du numérique présentés séparément : rétractation, défaut, retard, remboursement et réclamation. Référence du texte accessible. Leur exécution nécessite une organisation commerciale réelle. |
| Moyenne | Confidentialité générale : mots de passe dits « chiffrés », durées imprécises, cookie et stockage local confondus, peu d’information sur les destinataires. | Description des empreintes sécurisées des mots de passe, comptes, commandes, demandes, candidatures, témoignages, notifications, sécurité et stockage navigateur. Les durées non connues et garanties de transferts restant à confirmer sont signalées. |
| Moyenne | Aucun document dédié aux cookies ; les cookies de session et le stockage navigateur sont utilisés par l’application. | Nouvelle page `cookies.php`, reliée au pied de page par le correctif frontend. Pas de bandeau de consentement optionnel ajouté pour simuler un choix sur des traceurs absents ; réévaluer avant toute nouvelle mesure individualisée ou publicité. |
| Moyenne | `consultation.php` présentait « Rendez-vous santé » et « Consultation santé / bien-être » sans preuve fournie d’un professionnel autorisé. | Intitulés remplacés par l’information et l’orientation bien-être ; absence de diagnostic, prescription et traitement précisée. Précautions d’usage et orientation vers un professionnel qualifié. |
| Moyenne | `annonces.php` mêlait stage, bénévolat, formation et stage probatoire ; rémunération, frais, horaires et encadrement non précisés. | Distinction avec une admission ou un contrat, conditions à formaliser avant participation, accord séparé pour image/voix, absence de promesse d’emploi ou diplôme. Le statut `VOLUNTEER` n’est plus affirmé dans les données structurées. Informations réelles encore à compléter. |
| Moyenne | BV affichés avec les prix et offre de formation « Business & Réseau », sans explication complète de l’engagement. | BV distingués de la devise et du paiement ; absence de garantie de commission ou de revenu ; adhésion réseau séparée d’un achat, conditions à fournir avant engagement. Aucun plan de rémunération réel n’a été présumé. |
| Moyenne | Témoignages statiques de clients sans pièces permettant d’en vérifier l’origine ni l’accord ; consentement publication non distinct. | Correction coordonnée avec frontend/backend : retrait des avis non vérifiables, consentement distinct, preuve date/version et filtrage de la publication. Un accord ne peut pas être attribué rétroactivement aux anciens avis. |
| Faible | Catalogue : « matériaux certifiés » pour Angel Moon et « biologique » pour Alpha Meta sans justificatifs fournis. | Signalé à l’agent frontend pour retrait des qualificatifs non étayés. Les caractéristiques restantes doivent correspondre à la notice fabricant actuelle. |

Les niveaux expriment le risque associé à l’information ou au traitement constaté ; ils ne constituent pas une qualification définitive d’infraction.

## Pratiques techniques décrites

- Cookies `edigit_customer_session` et `edigit_admin_session` : cookies de session du navigateur, avec validités serveur configurables, par défaut 30 jours et 8 heures. Les durées côté serveur ne sont pas une durée de conservation de toutes les données de compte.
- Stockage local : panier `bzzworld_cart_v1`, marché `bzzworld_market_v1`, code de remise `edigit_applied_discount_v1`, sans expiration automatique. Suppression par choix utilisateur ou réglages du navigateur.
- Stockage de l’onglet après correction frontend : reçu minimal de demande de commande avec numéro et échéance d’une heure, vérifiée et supprimée lors de la lecture suivante ; les anciennes coordonnées, commandes complètes et URL WhatsApp contenant les coordonnées ne sont plus persistées. Le navigateur peut restaurer une session d’onglet.
- Cache de l’application : ressources publiques et page hors connexion, sans mise en cache des comptes, commandes, formulaires, réponses API ou prix dynamiques.
- Audience : compteurs par jour UTC/rubrique, conservation maximale de 90 jours dans les fichiers agrégés, sans cookie ni identifiant de visiteur, ni IP dans les compteurs ; Do Not Track et Global Privacy Control respectés. Cette observation ne prouve pas l’absence de journaux chez l’hébergeur.
- Limitation des abus : empreinte du couple périmètre/IP et horodatages ; l’expiration de la fenêtre de limitation ne signifie pas que les fichiers techniques sont automatiquement supprimés.
- Notifications : traitement email configurable et intermédiaire WhatsApp optionnel ; l’activation d’un prestataire requiert vérification des données effectivement transmises et des garanties contractuelles. Aucune disponibilité de la fonction en production n’est attestée.
- Les polices sont servies localement après le correctif commun du site ; les chargements Google Fonts automatiques sont supprimés. Les liens volontaires vers les réseaux sociaux restent des services tiers.

## Références consultées

Sources consultées le 28 septembre 2026 :

1. [Code du numérique — diffusion officielle par l’Autorité de Régulation du secteur de l’Électricité](https://are.gouv.cd/download/ordonnance-loi-23-010-du-13-mars-portant-code-du-numerique/), ordonnance-loi n° 23/010 du 13 mars 2023.
2. [Texte intégral reproduit sur Refworld](https://www.refworld.org/sites/default/files/2025-06/drc_ordonnance_-_loi_no_23-1-_du_mars_2023_portant_code_numerique.pdf), publication attribuée aux autorités nationales ; la transcription est issue de DroitNumerique.cd. La source est le texte législatif, et non un commentaire de blog.
3. [Présentation du Code par le ministère du Numérique](https://numerique-cd.s3.us-west-2.amazonaws.com/DEPLIANT-CODE-NUMERIQUE.pdf).
4. [Coordonnées publiques d’AttractSoft GmbH](https://www.attractsoft.com/contact-us/) : existence et coordonnées de cette société. Le contrat du compte onlinewebshop.net et le lieu réel des serveurs n’ont pas été fournis ; le texte ne les présente plus comme certains.
5. [Politique de confidentialité de WhatsApp](https://www.whatsapp.com/legal/privacy-policy) : informations sur les traitements du canal choisi par le visiteur.

Les articles 52–56 fondent l’information du vendeur, du prix total et du contrat. Les articles 58–65 traitent livraison, retours, rétractation et réclamations. Les articles 220, 237–243 concernent l’information, l’exercice des droits et la protection des données. Leur applicabilité concrète, les formalités et les évolutions réglementaires doivent être vérifiées avant exploitation ; la sélection de ces textes ne constitue pas un inventaire juridique exhaustif.

## Informations et décisions encore attendues du propriétaire

1. La dénomination et l’adresse ont été fournies et insérées. Fournir ensuite le responsable de publication, le document et le numéro RCCM lorsqu’ils seront disponibles, la forme juridique définitive, le numéro d’identification nationale, l’identifiant fiscal et le capital social lorsqu’ils s’appliquent. La mention « Inc. » communiquée dans le nom ne sert pas de preuve d’immatriculation.
2. Confirmer prestataire contractuel d’hébergement, pays des serveurs, sauvegardes, email et destinataires ; vérifier les garanties et formalités des transferts et des traitements. Conserver les contrats pertinents.
3. Définir et appliquer une durée par catégorie : demandes, candidatures, comptes inactifs, transactions, consentements, journaux et notifications. Mettre à jour l’information publique et organiser les suppressions périodiques après vérification des obligations de conservation.
4. Organiser un canal de rétractation/réclamation, une adresse de retour et les responsabilités de livraison. Remettre confirmation, facture et copie des conditions au client ; pouvoir respecter les délais décrits. La messagerie et la comptabilité ne sont pas gérées automatiquement par ces pages.
5. Confirmer fiscalité, frais et prix par marché, autorisations de commercialisation éventuelles, notices et preuves des caractéristiques fabricant. Ne pas diffuser d’allégation médicale ou de label sans justificatif.
6. Fournir les conditions réelles de vente en réseau, si cette activité existe : statut, coûts, rémunération, conditions de sortie, risques. Réviser les supports commerciaux visuels et ceux transmis hors site.
7. Formaliser la convention de stage/formation : lieu, dates, horaires, encadrant, indemnisation ou absence d’indemnisation, frais, matériel, assurance, propriété intellectuelle, arrêt et traitement des candidatures. Faire vérifier le statut juridique et les critères d’âge affichés ; ne pas assimiler travail et bénévolat sans examen.
8. Traiter les demandes d’exercice de droits et retraits de témoignages ; ne republier un ancien avis qu’après accord vérifiable. L’exploitant doit pouvoir démontrer les pratiques annoncées.

## Fichiers et validation

- `includes/legal-content-data.php` : source commune des six contenus légaux.
- `includes/seo.php` : dénomination et adresse dans les données structurées Organization et LocalBusiness.
- `includes/legal-page.php` : gabarit commun et date du 28 septembre 2026.
- `cookies.php` : nouvelle page dédiée.
- `livraison-retours.php` : adoption du gabarit commun et contenu étendu.
- `annonces.php` : conditions à formaliser et données structurées corrigées.
- `contact.php`, `a-propos.php` : adresse et dénomination communiquées, sans autre changement de coordonnées.
- `consultation.php`, `consultations.php` : intitulés et précautions de bien-être.
- `formations.php` : conditions d’inscription et absence de résultat financier garanti.

Validation effectuée : syntaxe des huit fichiers PHP modifiés ou ajoutés et génération des six pages légales par PHP, avec présence d’un titre principal et de la date du 28 septembre 2026. Les recherches de texte ne retrouvent plus les anciennes allégations de rendez-vous santé, de certification et de produit biologique dans les pages et le catalogue corrigés. Les vérifications de liens locaux et de rendu navigateur doivent être lues avec le rapport de validation global. Aucun envoi de candidature, aucune commande réelle, aucun paiement ni publication distante n’a été réalisé pour cet audit.
