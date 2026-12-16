<?php ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="Administration privee E-Digit shop.">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="canonical" href="./admin.php">

    
    @include('partials.favicon')


    <title>Admin | E-Digit shop</title>

    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/admin.css?v=20261216-wellness1" type="text/css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>

<body class="bzz-admin-body">
    <main class="bzz-admin">
        <section id="admin-login" class="bzz-admin-login">
            <div class="bzz-admin-login-card">
                <img src="img/brand/e-digit-logo-wide.png" alt="E-Digit shop">
                <span class="bzz-kicker">Acces prive</span>
                <h1>Espace administrateur</h1>
                <p id="admin-login-intro">Connecte-toi avec ton email administrateur pour gérer le catalogue, le stock, les formations et les rendez-vous.</p>
                <form id="admin-login-form">
                    <label for="admin-email">Email administrateur</label>
                    <input id="admin-email" type="email" autocomplete="username" placeholder="admin@e-digitshop.com" required>
                    <label for="admin-password">Mot de passe</label>
                    <input id="admin-password" type="password" autocomplete="current-password" placeholder="Mot de passe" required>
                    <button type="submit" class="site-btn">Se connecter</button>
                    <p id="admin-login-error" class="bzz-admin-error" aria-live="polite"></p>
                </form>
                <details id="admin-legacy-login" class="bzz-admin-login-alt">
                    <summary>Utiliser l'ancien code admin</summary>
                    <form id="admin-legacy-login-form">
                        <label for="admin-passcode">Code admin</label>
                        <input id="admin-passcode" type="password" autocomplete="current-password" placeholder="Code admin">
                        <button type="submit" class="site-btn site-btn--ghost">Entrer avec le code</button>
                    </form>
                </details>
                <section id="admin-setup-panel" class="bzz-admin-setup" hidden>
                    <span class="bzz-kicker">Premiere configuration</span>
                    <h2>Créer le premier administrateur</h2>
                    <p>Entre ton code privé d’activation, puis choisis ton email et ton mot de passe administrateur. Le code expire après la création du compte.</p>
                    <form id="admin-setup-form">
                        <label for="admin-setup-name">Nom complet</label>
                        <input id="admin-setup-name" type="text" autocomplete="name" placeholder="Merveille Kabango">
                        <label for="admin-setup-email">Email administrateur</label>
                        <input id="admin-setup-email" type="email" autocomplete="username" placeholder="admin@e-digitshop.com" required>
                        <label for="admin-setup-password">Mot de passe</label>
                        <input id="admin-setup-password" type="password" autocomplete="new-password" placeholder="Minimum 10 caractères" required minlength="10">
                        <label for="admin-setup-code">Code d’activation administrateur</label>
                        <input id="admin-setup-code" type="password" autocomplete="one-time-code" placeholder="Code privé de création du compte" required>
                        <button type="submit" class="site-btn">Créer mon accès admin</button>
                        <p id="admin-setup-error" class="bzz-admin-error" aria-live="polite"></p>
                    </form>
                </section>
            </div>
        </section>

        <section id="admin-dashboard" class="bzz-admin-dashboard" hidden>
            <a class="admin-skip-link" href="#admin-view-title">Passer à l’administration</a>

            <aside class="admin-sidebar" aria-label="Navigation de l’administration">
                <a class="admin-brand" href="./" aria-label="E-Digit Shop — accueil"><img src="img/brand/e-digit-logo-wide.png" alt="E-Digit Shop"><span>ESPACE ADMINISTRATEUR</span></a>
                <span class="admin-nav-label">VOTRE ESPACE</span>
                <nav id="admin-navigation" class="admin-navigation" aria-label="Rubriques">
                    <a href="#overview" data-admin-nav="overview" aria-current="page"><i class="fa fa-th-large" aria-hidden="true"></i><span>Vue d’ensemble</span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
                    <a href="#orders" data-admin-nav="orders"><i class="fa fa-shopping-bag" aria-hidden="true"></i><span>Commandes</span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
                    <a href="/mes-distributeurs.php"><i class="fa fa-users" aria-hidden="true"></i><span>Mes distributeurs</span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
                    <a href="#products" data-admin-nav="products"><i class="fa fa-cube" aria-hidden="true"></i><span>Produits & stock</span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
                    <a href="#delivery" data-admin-nav="delivery"><i class="fa fa-truck" aria-hidden="true"></i><span>Livraison</span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
                    <a href="#discounts" data-admin-nav="discounts"><i class="fa fa-ticket" aria-hidden="true"></i><span>Promotions</span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
                    <a href="#wellness-programs" data-admin-nav="wellness-programs"><i class="fa fa-heartbeat" aria-hidden="true"></i><span>Programmes bien-être</span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
                    <a href="#formations" data-admin-nav="formations"><i class="fa fa-graduation-cap" aria-hidden="true"></i><span>Formations</span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
                    <a href="#consultations" data-admin-nav="consultations"><i class="fa fa-calendar-check-o" aria-hidden="true"></i><span>Consultations</span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
                    <a href="#testimonials" data-admin-nav="testimonials"><i class="fa fa-comment-o" aria-hidden="true"></i><span>Avis clients</span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
                    <a href="#analytics" data-admin-nav="analytics"><i class="fa fa-line-chart" aria-hidden="true"></i><span>Audience du site</span><i class="fa fa-angle-right" aria-hidden="true"></i></a>
                </nav>
                <div class="admin-sidebar-bottom"><div class="admin-sidebar-note"><i class="fa fa-shield" aria-hidden="true"></i><div><strong>Votre boutique, en un lieu.</strong><p>Un espace privé pour piloter E-Digit Shop.</p></div></div><a class="admin-store-link" href="./boutique"><i class="fa fa-external-link" aria-hidden="true"></i> Voir la boutique</a><button id="admin-lock" class="admin-lock" type="button"><i class="fa fa-sign-out" aria-hidden="true"></i> Se déconnecter</button></div>
            </aside>
            <div class="admin-workspace">
                <header class="admin-header">
                    <div class="admin-header-title"><span class="admin-eyebrow">E-DIGIT SHOP <span>/</span> ADMINISTRATION</span><h1 id="admin-view-title" tabindex="-1">Vue d’ensemble</h1></div>
                    <form id="admin-global-search-form" class="admin-global-search" role="search"><label class="admin-sr-only" for="admin-global-search">Rechercher un produit</label><i class="fa fa-search" aria-hidden="true"></i><input id="admin-global-search" type="search" placeholder="Rechercher un produit…"><button type="submit" aria-label="Lancer la recherche"><i class="fa fa-arrow-right" aria-hidden="true"></i></button></form>
                    <button id="admin-maintenance-toggle" class="admin-maintenance-toggle" type="button" role="switch" aria-checked="false" aria-label="Mode maintenance" disabled><i class="fa fa-power-off" aria-hidden="true"></i><span id="admin-maintenance-state">Vérification du site…</span><span class="admin-toggle-track" aria-hidden="true"></span></button>
                    <div class="admin-account"><span class="admin-avatar">ED</span><div><strong>Administration</strong><span>E-Digit Shop</span></div></div>
                </header>
                <div class="bzz-admin-shell">
                    <p id="admin-maintenance-notice" class="admin-notice" role="status" hidden></p>
                    <p id="admin-dashboard-error" class="admin-notice" role="alert" hidden></p>
                    <section class="admin-view" data-admin-view="overview" aria-label="Vue d’ensemble">
                        <div class="admin-welcome"><div><span class="admin-eyebrow">TABLEAU DE BORD</span><h2>Votre activité, en un coup d’œil.</h2><p>Les essentiels pour suivre et faire grandir votre boutique.</p></div><button type="button" data-admin-create class="admin-primary"><i class="fa fa-plus" aria-hidden="true"></i> Ajouter un produit</button></div>
                        <div class="admin-metrics">
                            <article class="admin-metric"><div><span>Paiements validés</span><span class="admin-metric-icon"><i class="fa fa-credit-card" aria-hidden="true"></i></span></div><strong id="admin-revenue">—</strong><p>Reçus des commandes récentes · USD</p></article>
                            <article class="admin-metric"><div><span>Commandes récentes</span><span class="admin-metric-icon"><i class="fa fa-shopping-bag" aria-hidden="true"></i></span></div><strong id="admin-order-count">—</strong><p>250 dernières au maximum</p></article>
                            <article class="admin-metric"><div><span>Produits au catalogue</span><span class="admin-metric-icon"><i class="fa fa-cube" aria-hidden="true"></i></span></div><strong id="admin-total-products">—</strong><p><span id="admin-active-products">—</span> visibles dans votre boutique</p></article>
                            <article class="admin-metric"><div><span>Pages vues</span><span class="admin-metric-icon"><i class="fa fa-line-chart" aria-hidden="true"></i></span></div><strong id="admin-views-total">—</strong><p>Sur les 30 derniers jours · UTC</p></article>
                        </div>
                        <div class="admin-overview-grid">
                            <section class="bzz-admin-panel admin-audience-card"><div class="admin-panel-heading"><div><span class="admin-eyebrow">VISIBILITÉ</span><h2>L’activité de votre site</h2></div><span class="admin-period"><i class="fa fa-calendar-o" aria-hidden="true"></i> 30 derniers jours</span></div><div class="admin-chart-summary"><div><span>Pages vues</span><strong id="admin-chart-total">—</strong></div><div><span>Aujourd’hui · UTC</span><strong id="admin-chart-today">—</strong></div></div><div id="admin-audience-chart" class="admin-chart" aria-live="polite"><p>Chargement de l’audience…</p></div><div class="admin-chart-footer"><span><i></i> Pages vues par jour</span><a href="#analytics" data-admin-nav="analytics">Voir le détail <i class="fa fa-arrow-right" aria-hidden="true"></i></a></div></section>
                            <section class="bzz-admin-panel admin-attention"><span class="admin-eyebrow">À SUIVRE</span><h2>Votre boutique en direct</h2><p>Retrouvez vos stocks et vos demandes.</p><a href="#products" data-admin-stock><i class="fa fa-cubes" aria-hidden="true"></i><span>Alertes de stock</span><strong id="admin-stock-alerts">—</strong><i class="fa fa-angle-right" aria-hidden="true"></i></a><a href="#formations" data-admin-nav="formations"><i class="fa fa-graduation-cap" aria-hidden="true"></i><span>Inscriptions</span><strong id="admin-formation-count">—</strong><i class="fa fa-angle-right" aria-hidden="true"></i></a><a href="#consultations" data-admin-nav="consultations"><i class="fa fa-calendar-check-o" aria-hidden="true"></i><span>Consultations</span><strong id="admin-consultation-count">—</strong><i class="fa fa-angle-right" aria-hidden="true"></i></a><a href="#testimonials" data-admin-nav="testimonials"><i class="fa fa-comment-o" aria-hidden="true"></i><span>Avis clients</span><strong id="admin-testimonial-count">—</strong><i class="fa fa-angle-right" aria-hidden="true"></i></a><div class="admin-attention-foot"><i class="fa fa-lock" aria-hidden="true"></i> Accès réservé à l’administration</div></section>
                        </div>
                        <section class="bzz-admin-panel"><div class="admin-panel-heading"><div><span class="admin-eyebrow">VOTRE CATALOGUE</span><h2>Les produits de votre boutique</h2></div><a href="#products" data-admin-nav="products">Tout le catalogue <i class="fa fa-arrow-right" aria-hidden="true"></i></a></div><div id="admin-featured-products" class="admin-featured-products"><p>Chargement du catalogue…</p></div></section>
                        <section class="bzz-admin-panel"><div class="admin-panel-heading"><div><span class="admin-eyebrow">COMMANDES</span><h2>Les dernières commandes</h2></div><a href="#orders" data-admin-nav="orders">Tout voir <i class="fa fa-arrow-right" aria-hidden="true"></i></a></div><div id="admin-recent-orders" class="admin-table-wrap"><p>Chargement des commandes…</p></div></section>
                        <p class="admin-data-note">Les compteurs reflètent les listes chargées depuis votre application. Commandes et paiements : jusqu’aux 250 dernières commandes. Audience : 30 derniers jours.</p>
                    </section>
                <section class="admin-view" data-admin-view="orders" hidden>
                    <section class="bzz-admin-panel bzz-admin-list">
                        <div class="bzz-admin-list-head">
                            <div><span class="bzz-kicker">Ventes</span><h2>Commandes clients</h2></div>
                        </div>
                        <div id="admin-orders" class="bzz-admin-products"></div>
                    </section>
                </section>
                <section class="admin-view" data-admin-view="testimonials" hidden>
                    <section class="bzz-admin-panel bzz-admin-list">
                        <div class="bzz-admin-list-head">
                            <div><span class="bzz-kicker">Validation</span><h2>Témoignages</h2></div>
                        </div>
                        <div id="admin-testimonials" class="bzz-admin-products"></div>
                    </section>
                </section>

                <section class="admin-view admin-catalog-view" data-admin-view="products" hidden>
                    <form id="product-form" class="bzz-admin-panel bzz-admin-form">
                        <div class="bzz-admin-form-head">
                            <div>
                                <span class="bzz-kicker">Edition</span>
                                <h2 id="product-form-title">Nouveau produit</h2>
                            </div>
                            <button id="product-reset" type="button">Nouveau</button>
                        </div>

                        <input id="product-original-id" type="hidden">

                        <div class="bzz-admin-field">
                            <label for="product-name">Nom du produit *</label>
                            <input id="product-name" name="name" type="text" required placeholder="Ex: Alpha Meta">
                        </div>

                        <div class="bzz-admin-two">
                            <div class="bzz-admin-field">
                                <label for="product-id">Identifiant</label>
                                <input id="product-id" name="id" type="text" placeholder="alpha-meta">
                            </div>
                            <div class="bzz-admin-field">
                                <label for="product-category">Categorie</label>
                                <select id="product-category" name="category"></select>
                            </div>
                        </div>

                        <div class="bzz-admin-two">
                            <div class="bzz-admin-field">
                                <label for="product-price">Prix RDC (USD)</label>
                                <input id="product-price" name="price" type="number" min="0" step="0.01" placeholder="65">
                            </div>
                            <div class="bzz-admin-field">
                                <label for="product-price-label">Libelle prix</label>
                                <input id="product-price-label" name="priceLabel" type="text" placeholder="Sur devis">
                            </div>
                        </div>

                        <div class="bzz-admin-three">
                            <div class="bzz-admin-field">
                                <label for="product-bv">BV</label>
                                <input id="product-bv" name="bv" type="number" min="0" step="1" placeholder="25">
                            </div>
                            <div class="bzz-admin-field">
                                <label for="product-quantity">Stock</label>
                                <input id="product-quantity" name="quantity" type="number" min="0" step="1" placeholder="12">
                            </div>
                            <div class="bzz-admin-field">
                                <label for="product-stock">Disponibilité</label>
                                <select id="product-stock" name="stock">
                                    <option value="En stock">En stock</option>
                                    <option value="Rupture de stock">Rupture de stock</option>
                                    <option value="Sur commande">Sur commande</option>
                                    <option value="A confirmer">A confirmer</option>
                                </select>
                            </div>
                        </div>

                        <div class="bzz-admin-field">
                            <label for="product-low-stock-threshold">Seuil d’alerte de stock</label>
                            <input id="product-low-stock-threshold" name="lowStockThreshold" type="number" min="0" step="1" value="5" required>
                        </div>

                        <div class="bzz-admin-field">
                            <label for="product-image">Image</label>
                            <input id="product-image" name="image" type="text" placeholder="img/products/mon-produit.jpg ou URL">
                        </div>

                        <div class="bzz-admin-two">
                            <div class="bzz-admin-field">
                                <label for="product-badge">Badge</label>
                                <input id="product-badge" name="badge" type="text" placeholder="Nutrition">
                            </div>
                            <div class="bzz-admin-field">
                                <label for="product-source">Lien source</label>
                                <input id="product-source" name="sourceUrl" type="url" placeholder="https://...">
                            </div>
                        </div>

                        <div class="bzz-admin-field">
                            <label for="product-short">Resume court</label>
                            <textarea id="product-short" name="short" rows="2" placeholder="Texte court pour les cartes produit"></textarea>
                        </div>

                        <div class="bzz-admin-field">
                            <label for="product-description">Description</label>
                            <textarea id="product-description" name="description" rows="4" placeholder="Description detaillee"></textarea>
                        </div>

                        <div class="bzz-admin-field">
                            <label for="product-highlights">Points cles</label>
                            <textarea id="product-highlights" name="highlights" rows="3" placeholder="Un point par ligne"></textarea>
                        </div>

                        <label class="bzz-admin-check">
                            <input id="product-active" name="active" type="checkbox" checked>
                            <span>Produit visible dans la boutique</span>
                        </label>

                        <button type="submit" class="site-btn">Enregistrer le produit</button>
                    </form>

                    <section class="bzz-admin-panel bzz-admin-list">
                        <div class="bzz-admin-list-head">
                            <div>
                                <span class="bzz-kicker">Catalogue</span>
                                <h2>Liste des produits</h2>
                            </div>
                            <label class="admin-sr-only" for="admin-search">Rechercher dans le catalogue</label><input id="admin-search" type="search" placeholder="Rechercher dans le catalogue…">
                        </div>

                        <div class="admin-catalog-filters"><label for="admin-stock-filter">Afficher</label><select id="admin-stock-filter"><option value="all">Tous les produits</option><option value="low">Alertes de stock</option><option value="active">Produits visibles</option><option value="hidden">Produits masqués</option></select><button type="button" data-admin-create class="admin-primary"><i class="fa fa-plus" aria-hidden="true"></i> Ajouter un produit</button></div><div class="bzz-admin-tools">
                            <button id="admin-export" type="button">Exporter catalogue JSON</button>
                            <label for="admin-import">Importer JSON</label>
                            <input id="admin-import" type="file" accept="application/json,.json">
                            <button id="admin-restore" type="button">Restaurer catalogue initial</button>
                        </div>

                        <div id="admin-products" class="bzz-admin-products"></div>
                    </section>
                </section>


                <section class="admin-view bzz-admin-grid bzz-admin-code-grid" data-admin-view="delivery" hidden>
                    <form id="delivery-rate-form" class="bzz-admin-panel bzz-admin-form">
                        <div class="bzz-admin-form-head"><div><span class="bzz-kicker">Kinshasa</span><h2>Frais de livraison par commune</h2></div></div>
                        <p>5 USD jusqu’à 10 km du point de référence à la Gombe ; 10 USD au-delà. Les distances Google Maps sont indicatives et les tarifs restent modifiables.</p>
                        <div class="bzz-admin-field"><label for="delivery-rate-id">Commune</label><select id="delivery-rate-id" required></select></div>
                        <div class="bzz-admin-field"><label for="delivery-rate-amount">Forfait par commande</label><select id="delivery-rate-amount" required><option value="5">Zone proche — 5 USD</option><option value="10">Zone éloignée — 10 USD</option></select></div>
                        <label class="bzz-admin-check"><input id="delivery-rate-active" type="checkbox" checked><span>Livraison disponible dans cette commune</span></label>
                        <button type="submit" class="site-btn">Enregistrer le tarif</button>
                        <p id="delivery-rate-feedback" role="status"></p>
                    </form>
                    <section class="bzz-admin-panel bzz-admin-list"><div class="bzz-admin-list-head"><h2>Les 24 communes</h2></div><div id="admin-delivery-rates" class="bzz-admin-products"></div></section>
                </section>

                <section class="admin-view bzz-admin-grid bzz-admin-code-grid" data-admin-view="discounts" hidden>
                    <form id="discount-form" class="bzz-admin-panel bzz-admin-form">
                        <div class="bzz-admin-form-head">
                            <div>
                                <span class="bzz-kicker">Codes</span>
                                <h2 id="discount-form-title">Nouveau code</h2>
                            </div>
                            <button id="discount-reset" type="button">Nouveau</button>
                        </div>

                        <input id="discount-original-code" type="hidden">
                        <div class="bzz-admin-check"><input id="discount-automatic" type="checkbox" checked><label for="discount-automatic">Appliquer automatiquement dès que les conditions sont remplies</label></div>
                        <div class="bzz-admin-field"><label for="discount-min-bv">Seuil BV (1 cadeau par tranche complète)</label><input id="discount-min-bv" type="number" min="0" step="0.01" value="0"></div>
                        <div class="bzz-admin-field"><label for="discount-countries">Pays de la promotion (codes ISO séparés par des virgules ; vide = tous)</label><input id="discount-countries" type="text" placeholder="CD,CI,ML,GN,SN,TG,BJ,GH"><small>CD = RDC, CG = Congo, GN = Guinée, BJ = Bénin. UG = Ouganda. L’heure locale du pays détermine la validité.</small></div>
                        <div class="bzz-admin-field"><label for="discount-start">Début inclus</label><input id="discount-start" type="date"></div>
                        <div class="bzz-admin-field"><label for="discount-end">Dernier jour inclus (désactivation à minuit)</label><input id="discount-end" type="date"></div>
                        <div class="bzz-admin-field"><label for="discount-gift">Cadeau offert par tranche de BV (si type cadeau)</label><input id="discount-gift" type="text" maxlength="255" placeholder="1 carton d’AlphaMeta"></div>


                        <div class="bzz-admin-field">
                            <label for="discount-code">Code *</label>
                            <input id="discount-code" name="code" type="text" required placeholder="Ex: E-DIGIT10">
                        </div>

                        <div class="bzz-admin-two">
                            <div class="bzz-admin-field">
                                <label for="discount-type">Type</label>
                                <select id="discount-type" name="type">
                                    <option value="percent">Pourcentage</option>
                                    <option value="gift">Cadeau offert</option>
                                    <option value="fixed">Montant fixe</option>
                                </select>
                            </div>
                            <div class="bzz-admin-field">
                                <label for="discount-value">Valeur *</label>
                                <input id="discount-value" name="value" type="number" min="0" step="0.01" required placeholder="10">
                            </div>
                        </div>

                        <div class="bzz-admin-field">
                            <label for="discount-note">Note</label>
                            <input id="discount-note" name="note" type="text" placeholder="Ex: Offre de lancement">
                        </div>

                        <label class="bzz-admin-check">
                            <input id="discount-active" name="active" type="checkbox" checked>
                            <span>Code actif dans le checkout</span>
                        </label>

                        <button type="submit" class="site-btn">Enregistrer le code</button>
                    </form>

                    <section class="bzz-admin-panel bzz-admin-list">
                        <div class="bzz-admin-list-head">
                            <div>
                                <span class="bzz-kicker">Promotions</span>
                                <h2>Codes disponibles</h2>
                            </div>
                        </div>

                        <div id="admin-discounts" class="bzz-admin-products"></div>
                    </section>
                </section>

                <section class="admin-view bzz-admin-grid bzz-admin-code-grid" data-admin-view="wellness-programs" hidden>
                    <form id="wellness-program-form" class="bzz-admin-panel bzz-admin-form" aria-labelledby="wellness-program-form-title">
                        <div class="bzz-admin-form-head">
                            <div>
                                <span class="bzz-kicker">Contenu du site</span>
                                <h2 id="wellness-program-form-title">Nouveau programme</h2>
                            </div>
                            <button id="wellness-program-reset" type="button">Nouveau</button>
                        </div>
                        <p>Les champs marqués d’un astérisque (*) sont obligatoires.</p>
                        <input id="wellness-program-id" type="hidden">
                        <div class="bzz-admin-field"><label for="wellness-program-name">Nom du programme <span aria-hidden="true">*</span></label><input id="wellness-program-name" type="text" maxlength="180" required></div>
                        <div class="bzz-admin-field"><label for="wellness-program-slug">URL permanente (slug) <span aria-hidden="true">*</span></label><input id="wellness-program-slug" type="text" maxlength="120" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" aria-describedby="wellness-program-slug-help" required><small id="wellness-program-slug-help">Minuscules et chiffres séparés par des traits d’union simples, sans trait initial ni final. Le slug est permanent et ne peut plus être modifié après la création.</small></div>
                        <div class="bzz-admin-field"><label for="wellness-program-duration">Durée <span aria-hidden="true">*</span></label><input id="wellness-program-duration" type="text" maxlength="80" placeholder="28 jours" required></div>
                        <div class="bzz-admin-field"><label for="wellness-program-description">Description courte <span aria-hidden="true">*</span></label><textarea id="wellness-program-description" maxlength="500" rows="3" required></textarea></div>
                        <div class="bzz-admin-field"><label for="wellness-program-presentation">Présentation détaillée <span aria-hidden="true">*</span></label><textarea id="wellness-program-presentation" maxlength="10000" rows="5" required></textarea></div>
                        <div class="bzz-admin-field"><label for="wellness-program-objectives">Objectifs et bénéfices annoncés (un par ligne)</label><textarea id="wellness-program-objectives" maxlength="10000" rows="5"></textarea></div>
                        <div class="bzz-admin-field"><label for="wellness-program-benefits">Bénéfices annoncés sur le support (un par ligne)</label><textarea id="wellness-program-benefits" maxlength="10000" rows="5"></textarea></div>
                        <div class="bzz-admin-field"><label for="wellness-program-steps">Déroulement (une étape par ligne : période | détail)</label><textarea id="wellness-program-steps" maxlength="10000" rows="5"></textarea></div>
                        <div class="bzz-admin-field"><label for="wellness-program-recommendations">Habitudes et recommandations (une par ligne)</label><textarea id="wellness-program-recommendations" maxlength="10000" rows="5"></textarea></div>
                        <div class="bzz-admin-field"><label for="wellness-program-products">Produits mentionnés (un par ligne)</label><textarea id="wellness-program-products" maxlength="5000" rows="3"></textarea></div>
                        <div class="bzz-admin-field"><label for="wellness-program-image">Chemin de l’image principale</label><input id="wellness-program-image" type="text" maxlength="255" placeholder="img/programmes/mon-programme.jpg"><small>Utilisez un chemin local du site. Vous pouvez aussi téléverser une image ci-dessous. Une image principale est requise pour publier.</small></div>
                        <div class="bzz-admin-field"><label for="wellness-program-image-alt">Description de l’image principale <span aria-hidden="true">*</span></label><input id="wellness-program-image-alt" type="text" maxlength="255" aria-describedby="wellness-program-image-alt-help" required><small id="wellness-program-image-alt-help">Décrivez brièvement l’affiche et ses informations visuelles essentielles. Les textes détaillés doivent aussi figurer dans la fiche.</small></div>
                        <div class="bzz-admin-field"><label for="wellness-program-image-file">Téléverser une image principale (JPEG, PNG ou WebP, 5 Mo max.)</label><input id="wellness-program-image-file" type="file" accept="image/jpeg,image/png,image/webp"></div>
                        <div class="bzz-admin-field"><label for="wellness-program-gallery">Galerie (un chemin local par ligne : chemin | description)</label><textarea id="wellness-program-gallery" maxlength="10000" rows="4"></textarea></div>
                        <div class="bzz-admin-field"><label for="wellness-program-order">Ordre d’affichage <span aria-hidden="true">*</span></label><input id="wellness-program-order" type="number" min="0" max="9999" value="0" required></div>
                        <label class="bzz-admin-check"><input id="wellness-program-published" type="checkbox"><span>Publier ce programme</span></label>
                        <button type="submit" class="site-btn">Enregistrer le programme</button>
                        <p id="wellness-program-feedback" role="status" aria-live="polite"></p>
                    </form>
                    <section class="bzz-admin-panel bzz-admin-list">
                        <div class="bzz-admin-list-head">
                            <div><span class="bzz-kicker">Pages dédiées</span><h2>Programmes bien-être</h2></div>
                            <button type="button" class="admin-primary" data-wellness-program-create><i class="fa fa-plus" aria-hidden="true"></i> Nouveau</button>
                        </div>
                        <p id="admin-wellness-program-status" role="status" aria-live="polite">Chargement des programmes…</p>
                        <div id="admin-wellness-programs" class="bzz-admin-products"></div>
                    </section>
                </section>

                <section class="admin-view" data-admin-view="formations" hidden>
                    <section class="bzz-admin-panel bzz-admin-list">
                        <div class="bzz-admin-list-head">
                            <div>
                                <span class="bzz-kicker">Formation</span>
                                <h2>Inscriptions Bzzworld</h2>
                            </div>
                        </div>
                        <div id="admin-formation-requests" class="bzz-admin-products"></div>
                    </section>
                </section>
                <section class="admin-view" data-admin-view="consultations" hidden>
                    <section class="bzz-admin-panel bzz-admin-list">
                        <div class="bzz-admin-list-head">
                            <div>
                                <span class="bzz-kicker">E-Aide</span>
                                <h2>Demandes de consultation</h2>
                            </div>
                        </div>
                        <div id="admin-consultations" class="bzz-admin-products"></div>
                    </section>
                </section>
<section class="admin-view" data-admin-view="analytics" hidden><section class="bzz-admin-panel" aria-labelledby="analytics-heading"><div class="admin-panel-heading"><div><span class="admin-eyebrow">STATISTIQUES</span><h2 id="analytics-heading">Audience du site</h2></div><button id="admin-analytics-refresh" type="button"><i class="fa fa-refresh" aria-hidden="true"></i> Actualiser</button></div><p>Pages vues sur 30 jours, regroupées par rubrique. Sans cookies de mesure ni identification des visiteurs. Les rechargements comptent comme de nouvelles vues.</p><div id="admin-analytics" aria-live="polite">Chargement des statistiques…</div></section></section>
                </div>
            </div>
        </section>
    </main>

    <script src="js/bzzworld-products.js?v=20261108-world1"></script>
    <script src="js/edigit-api.js?v=20260929-laravel1"></script>
    <script src="js/edigit-admin.js?v=20261216-wellness1"></script>
</body>

</html>
