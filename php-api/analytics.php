<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';

function analytics_pages(): array
{
    return ['accueil' => 'Accueil', 'boutique' => 'Boutique', 'produits' => 'Fiches produits', 'formations' => 'Formations', 'consultations' => 'Consultations', 'ebooks' => 'Livres et eBooks', 'annonces' => 'Annonces', 'contact' => 'Contact', 'a-propos' => 'À propos', 'livraison' => 'Livraison et retours'];
}
function analytics_directory(): string
{
    return (string) env_value('ANALYTICS_DIR', dirname(__DIR__) . '/var/analytics');
}
function analytics_record_pageview(string $page): void
{
    if (!isset(analytics_pages()[$page])) fail(400, 'Page invalide.');
    $directory = analytics_directory();
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) fail(503, 'Statistiques indisponibles.');
    $file = $directory . '/' . gmdate('Y-m-d') . '.json';
    $handle = @fopen($file, 'c+');
    if (!$handle) fail(503, 'Statistiques indisponibles.');
    try {
        if (!flock($handle, LOCK_EX)) fail(503, 'Statistiques indisponibles.');
        $counts = json_decode(stream_get_contents($handle) ?: '{}', true);
        if (!is_array($counts)) fail(503, 'Statistiques indisponibles.');
        $counts[$page] = (int) ($counts[$page] ?? 0) + 1;
        $json = json_encode($counts, JSON_THROW_ON_ERROR);
        if (!ftruncate($handle, 0) || !rewind($handle) || fwrite($handle, $json) !== strlen($json) || !fflush($handle)) fail(503, 'Statistiques indisponibles.');
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
    // Only this tool's aggregated daily counters are retained, for 90 UTC days.
    $cutoff = gmdate('Y-m-d', strtotime('-89 days'));
    foreach (glob($directory . '/*.json') ?: [] as $old) {
        $name = basename($old, '.json');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $name) && $name < $cutoff) @unlink($old);
    }
}
function analytics_summary(): array
{
    $daily = [];
    $totals = array_fill_keys(array_keys(analytics_pages()), 0);
    $directory = analytics_directory();
    if (is_dir($directory) && !is_readable($directory)) fail(503, 'Statistiques indisponibles.');
    for ($i = 29; $i >= 0; $i--) {
        $date = gmdate('Y-m-d', strtotime('-' . $i . ' days'));
        $file = $directory . '/' . $date . '.json';
        $counts = [];
        if (is_file($file)) {
            $handle = @fopen($file, 'r');
            if (!$handle) fail(503, 'Statistiques indisponibles.');
            try {
                if (!flock($handle, LOCK_SH)) fail(503, 'Statistiques indisponibles.');
                $counts = json_decode(stream_get_contents($handle), true);
                if (!is_array($counts)) fail(503, 'Statistiques indisponibles.');
            } finally { flock($handle, LOCK_UN); fclose($handle); }
        }
        $total = 0;
        foreach ($totals as $page => $_) {
            $count = max(0, (int) ($counts[$page] ?? 0));
            $totals[$page] += $count;
            $total += $count;
        }
        $daily[] = ['date' => $date, 'views' => $total];
    }
    arsort($totals);
    $pages = [];
    foreach ($totals as $page => $views) $pages[] = ['label' => analytics_pages()[$page], 'views' => $views];
    return ['total' => array_sum($totals), 'today' => $daily[29]['views'], 'daily' => $daily, 'pages' => $pages, 'retentionDays' => 90, 'timezone' => 'UTC'];
}
