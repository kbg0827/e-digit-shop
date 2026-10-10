<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <title>Une courte pause | E-Digit Shop</title>
    <link rel="stylesheet" href="{{ asset('css/fonts-local.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=20261005-maintenance1">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
</head>
<body class="admin-maintenance-page">
    <main class="admin-maintenance-card">
        <img src="{{ asset('img/brand/e-digit-logo-wide.png') }}" alt="E-Digit Shop" width="210" height="64">
        <span class="admin-maintenance-symbol" aria-hidden="true">↻</span>
        <span class="admin-eyebrow">NOUS REVENONS BIENTÔT</span>
        <h1>Une courte pause,<br>pour mieux vous retrouver.</h1>
        <p>Votre boutique E-Digit Shop est en cours de maintenance. Les commandes et les formulaires sont momentanément suspendus.</p>
        <p>Merci pour votre patience. Réessayez dans quelques instants.</p>
        <a class="site-btn" href="{{ route('home') }}">Réessayer</a>
        <a class="admin-maintenance-access" href="{{ route('admin') }}">Accès administrateur</a>
    </main>
</body>
</html>
