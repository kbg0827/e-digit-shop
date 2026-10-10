INSERT INTO categories (id, label)
VALUES ('ebooks', 'Ebooks')
ON DUPLICATE KEY UPDATE label = VALUES(label);

INSERT INTO markets (id, label, country, currency, currency_label)
VALUES ('rdc', 'RDC', 'République démocratique du Congo', 'USD', 'USD')
ON DUPLICATE KEY UPDATE
    label = VALUES(label), country = VALUES(country),
    currency = VALUES(currency), currency_label = VALUES(currency_label);

INSERT INTO products (
    id, name, category, badge, price, price_label, bv, quantity, stock,
    image, source_url, short, description, active, sort_order, created_at, updated_at
) VALUES
('ebook-createur-01-fondamentaux', 'Les fondamentaux du créateur de contenu', 'ebooks', 'Ebook', 5, '5 USD', 0, NULL, 'Disponible', 'img/ebooks/edigit-module-01.webp', './livres-ebooks.php', 'Comprendre, structurer, créer et progresser comme créateur de contenu.', 'Guide pratique illustré pour poser des bases solides, définir sa ligne éditoriale et progresser avec méthode.', 1, 1000, '2026-08-06T00:00:00Z', '2026-08-06T00:00:00Z'),
('ebook-createur-02-prise-vue', 'Prise de vue photo et vidéo', 'ebooks', 'Ebook', 5, '5 USD', 0, NULL, 'Disponible', 'img/ebooks/edigit-module-02.webp', './livres-ebooks.php', 'Maîtriser la lumière, le cadrage, la stabilité et le son.', 'Guide pratique illustré pour améliorer ses photos et vidéos avec un téléphone, une caméra et un éclairage simple.', 1, 1010, '2026-08-06T00:00:00Z', '2026-08-06T00:00:00Z'),
('ebook-createur-03-montage-video', 'Montage vidéo et post-production', 'ebooks', 'Ebook', 5, '5 USD', 0, NULL, 'Disponible', 'img/ebooks/edigit-module-03.webp', './livres-ebooks.php', 'Organiser, couper, rythmer, corriger et exporter ses vidéos.', 'Guide pratique illustré pour construire un montage clair, corriger l’image et le son, puis exporter au bon format.', 1, 1020, '2026-08-06T00:00:00Z', '2026-08-06T00:00:00Z'),
('ebook-createur-04-materiel-outils', 'Matériel et outils de développement', 'ebooks', 'Ebook', 5, '5 USD', 0, NULL, 'Disponible', 'img/ebooks/edigit-module-04.webp', './livres-ebooks.php', 'Choisir, tester, organiser, entretenir et sécuriser son kit.', 'Guide pratique illustré pour sélectionner les outils utiles à la création de contenu et garder un matériel fiable.', 1, 1030, '2026-08-06T00:00:00Z', '2026-08-06T00:00:00Z'),
('ebook-createur-05-espace-creation', 'Concevoir son espace de création', 'ebooks', 'Ebook', 5, '5 USD', 0, NULL, 'Disponible', 'img/ebooks/edigit-module-05.webp', './livres-ebooks.php', 'Installer un studio mobile ou fixe, propre, calme et organisé.', 'Guide pratique illustré pour aménager un espace de création fonctionnel, même avec une petite surface et un budget limité.', 1, 1040, '2026-08-06T00:00:00Z', '2026-08-06T00:00:00Z'),
('ebook-createur-06-community-management', 'Community Management', 'ebooks', 'Ebook', 5, '5 USD', 0, NULL, 'Disponible', 'img/ebooks/edigit-module-06.webp', './livres-ebooks.php', 'Écouter, répondre, planifier, modérer et analyser sa communauté.', 'Guide pratique illustré pour organiser les publications, dialoguer avec une audience et mesurer les résultats.', 1, 1050, '2026-08-06T00:00:00Z', '2026-08-06T00:00:00Z'),
('ebook-createur-07-reseaux-sociaux', 'Utiliser les réseaux sociaux', 'ebooks', 'Ebook', 5, '5 USD', 0, NULL, 'Disponible', 'img/ebooks/edigit-module-07.webp', './livres-ebooks.php', 'Créer une idée, l’adapter et la publier au bon format.', 'Guide pratique illustré pour produire des photos, vidéos et lives adaptés aux principaux réseaux sociaux.', 1, 1060, '2026-08-06T00:00:00Z', '2026-08-06T00:00:00Z'),
('ebook-createur-08-sponsoring-monetisation', 'Sponsoring et monétisation', 'ebooks', 'Ebook', 5, '5 USD', 0, NULL, 'Disponible', 'img/ebooks/edigit-module-08.webp', './livres-ebooks.php', 'Transformer une audience réelle en revenus transparents.', 'Guide pratique illustré sur l’éligibilité, le media kit, les tarifs, les contrats et les partenariats responsables.', 1, 1070, '2026-08-06T00:00:00Z', '2026-08-06T00:00:00Z'),
('ebook-createur-09-competences-plateformes', 'Compétences encouragées par les plateformes', 'ebooks', 'Ebook', 5, '5 USD', 0, NULL, 'Disponible', 'img/ebooks/edigit-module-09.webp', './livres-ebooks.php', 'Produire, publier, mesurer, comprendre et améliorer.', 'Guide pratique illustré pour développer l’attention, la rétention, l’action et l’analyse sur les plateformes.', 1, 1080, '2026-08-06T00:00:00Z', '2026-08-06T00:00:00Z'),
('ebook-createur-10-licences-credibilite', 'Licences et crédibilité d’une page', 'ebooks', 'Ebook', 5, '5 USD', 0, NULL, 'Disponible', 'img/ebooks/edigit-module-10.webp', './livres-ebooks.php', 'Publier légalement et rendre chaque promesse vérifiable.', 'Guide pratique illustré sur les droits, autorisations, preuves et éléments qui renforcent la confiance d’une page.', 1, 1090, '2026-08-06T00:00:00Z', '2026-08-06T00:00:00Z'),
('ebook-createur-11-boutique-ecommerce', 'Monter une boutique e-commerce', 'ebooks', 'Ebook', 5, '5 USD', 0, NULL, 'Disponible', 'img/ebooks/edigit-module-11.webp', './livres-ebooks.php', 'Construire un système de vente adapté au marché congolais.', 'Guide pratique illustré pour structurer l’offre, le catalogue, le paiement et la livraison d’une boutique en ligne.', 1, 1100, '2026-08-06T00:00:00Z', '2026-08-06T00:00:00Z'),
('ebook-createur-12-acheter-vendre-edigit', 'Acheter et vendre en ligne, cas E-Digit Shop', 'ebooks', 'Ebook', 5, '5 USD', 0, NULL, 'Disponible', 'img/ebooks/edigit-module-12.webp', './livres-ebooks.php', 'Sécuriser chaque étape, de la recherche au suivi client.', 'Guide pratique illustré basé sur le cas E-Digit Shop : confiance, paiement, preuve, commande et livraison.', 1, 1110, '2026-08-06T00:00:00Z', '2026-08-06T00:00:00Z')
ON DUPLICATE KEY UPDATE
    name = VALUES(name), category = VALUES(category), badge = VALUES(badge),
    price = VALUES(price), price_label = VALUES(price_label), bv = VALUES(bv),
    quantity = VALUES(quantity), stock = VALUES(stock), image = VALUES(image),
    source_url = VALUES(source_url), short = VALUES(short), description = VALUES(description),
    active = VALUES(active), sort_order = VALUES(sort_order), updated_at = VALUES(updated_at);

INSERT INTO product_prices (product_id, market_id, amount) VALUES
('ebook-createur-01-fondamentaux', 'rdc', 5),
('ebook-createur-02-prise-vue', 'rdc', 5),
('ebook-createur-03-montage-video', 'rdc', 5),
('ebook-createur-04-materiel-outils', 'rdc', 5),
('ebook-createur-05-espace-creation', 'rdc', 5),
('ebook-createur-06-community-management', 'rdc', 5),
('ebook-createur-07-reseaux-sociaux', 'rdc', 5),
('ebook-createur-08-sponsoring-monetisation', 'rdc', 5),
('ebook-createur-09-competences-plateformes', 'rdc', 5),
('ebook-createur-10-licences-credibilite', 'rdc', 5),
('ebook-createur-11-boutique-ecommerce', 'rdc', 5),
('ebook-createur-12-acheter-vendre-edigit', 'rdc', 5)
ON DUPLICATE KEY UPDATE amount = VALUES(amount);
