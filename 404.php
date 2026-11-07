<?php
declare(strict_types=1);
http_response_code(404);
header('Cache-Control: no-store');
require_once __DIR__ . '/includes/seo.php';
$base = htmlspecialchars(edigit_url('/'), ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <base href="<?= $base ?>">
    <?php edigit_render_seo(['title' => 'Page introuvable | E-Digit Shop', 'description' => 'Cette page ou ce produit n’est plus disponible. Retrouvez le catalogue E-Digit Shop.', 'robots' => 'noindex,follow']); ?>
    <link rel="stylesheet" href="css/style.css?v=20261107-promotions2">
</head>
<body class="edigit-error-page">
    <main>
        <a href="./"><img src="img/brand/e-digit-logo-wide.png" width="240" alt="E-Digit Shop — accueil"></a>
        <p>Erreur 404</p>
        <h1>Cette page est introuvable</h1>
        <p>Le lien a peut-être changé ou le produit n’est plus disponible.</p>
        <a class="site-btn" href="shop.php">Découvrir la boutique</a>
        <p><a href="./">Revenir à l’accueil</a> · <a href="contact.php">Nous contacter</a></p>
    </main>
</body>
</html>
