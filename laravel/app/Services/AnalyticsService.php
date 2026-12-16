<?php

namespace App\Services;

final class AnalyticsService
{
    private const PAGES = [
        'accueil' => 'Accueil', 'boutique' => 'Boutique', 'produits' => 'Fiches produits',
        'formations' => 'Formations', 'consultations' => 'Consultations',
        'ebooks' => 'Livres et eBooks', 'programme-bien-etre' => 'Programme Bien-être', 'annonces' => 'Programme Bien-être', 'contact' => 'Contact',
        'a-propos' => 'À propos', 'livraison' => 'Livraison et retours',
    ];

    public function record(string $page): void
    {
        if (! array_key_exists($page, self::PAGES)) {
            ApiSupport::fail(400, 'Page invalide.');
        }
        $directory = $this->directory();
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            ApiSupport::fail(503, 'Statistiques indisponibles.');
        }
        $file = $directory.'/'.gmdate('Y-m-d').'.json';
        $handle = fopen($file, 'c+');
        if (! $handle) {
            ApiSupport::fail(503, 'Statistiques indisponibles.');
        }
        try {
            if (! flock($handle, LOCK_EX)) {
                ApiSupport::fail(503, 'Statistiques indisponibles.');
            }
            $counts = json_decode(stream_get_contents($handle) ?: '{}', true);
            if (! is_array($counts)) {
                ApiSupport::fail(503, 'Statistiques indisponibles.');
            }
            $counts[$page] = (int) ($counts[$page] ?? 0) + 1;
            $encoded = json_encode($counts, JSON_THROW_ON_ERROR);
            if (! ftruncate($handle, 0) || ! rewind($handle) || fwrite($handle, $encoded) !== strlen($encoded) || ! fflush($handle)) {
                ApiSupport::fail(503, 'Statistiques indisponibles.');
            }
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
        $cutoff = gmdate('Y-m-d', strtotime('-89 days'));
        foreach (glob($directory.'/*.json') ?: [] as $old) {
            $date = basename($old, '.json');
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) && $date < $cutoff) {
                unlink($old);
            }
        }
    }

    public function summary(): array
    {
        $daily = [];
        $totals = array_fill_keys(array_keys(self::PAGES), 0);
        $directory = $this->directory();
        for ($day = 29; $day >= 0; $day--) {
            $date = gmdate('Y-m-d', strtotime('-'.$day.' days'));
            $file = $directory.'/'.$date.'.json';
            $counts = [];
            if (is_file($file)) {
                $handle = fopen($file, 'r');
                if (! $handle) {
                    ApiSupport::fail(503, 'Statistiques indisponibles.');
                }
                try {
                    if (! flock($handle, LOCK_SH)) {
                        ApiSupport::fail(503, 'Statistiques indisponibles.');
                    }
                    $counts = json_decode((string) stream_get_contents($handle), true);
                } finally {
                    flock($handle, LOCK_UN);
                    fclose($handle);
                }
            }
            if (! is_array($counts)) {
                ApiSupport::fail(503, 'Statistiques indisponibles.');
            }
            $views = 0;
            foreach ($totals as $page => $total) {
                $count = max(0, (int) ($counts[$page] ?? 0));
                $totals[$page] += $count;
                $views += $count;
            }
            $daily[] = ['date' => $date, 'views' => $views];
        }
        arsort($totals);
        $pages = [];
        foreach ($totals as $page => $count) {
            $pages[] = ['label' => self::PAGES[$page], 'views' => $count];
        }

        return [
            'total' => array_sum($totals), 'today' => $daily[29]['views'],
            'daily' => $daily, 'pages' => $pages, 'retentionDays' => 90, 'timezone' => 'UTC',
        ];
    }

    private function directory(): string
    {
        return (string) env('ANALYTICS_DIR', storage_path('app/private/analytics'));
    }
}
