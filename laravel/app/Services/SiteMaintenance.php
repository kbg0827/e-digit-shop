<?php

namespace App\Services;

final class SiteMaintenance
{
    public function enabled(): bool
    {
        $path = $this->path();
        clearstatcache(true, $path);
        if (! file_exists($path)) {
            return false;
        }
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return true;
        }
        try {
            if (! flock($handle, LOCK_SH)) {
                return true;
            }

            return $this->readState($handle);
        } finally {
            fclose($handle);
        }
    }

    public function update(bool $enabled, bool $expectedEnabled): bool
    {
        $path = $this->path();
        $existed = file_exists($path);
        $handle = @fopen($path, 'c+b');
        if ($handle === false) {
            ApiSupport::fail(503, 'Le réglage de maintenance ne peut pas être enregistré. Réessayez plus tard.');
        }
        try {
            if (! flock($handle, LOCK_EX)) {
                ApiSupport::fail(503, 'Le réglage de maintenance est occupé. Réessayez.');
            }
            $size = fstat($handle)['size'];
            $current = $size === 0 && ! $existed ? false : $this->readState($handle);
            if ($current !== $expectedEnabled) {
                ApiSupport::fail(409, 'Le mode maintenance a changé dans une autre session. Son état a été actualisé ; réessayez.');
            }
            $content = json_encode(['enabled' => $enabled], JSON_THROW_ON_ERROR);
            if (! rewind($handle) || fwrite($handle, $content) !== strlen($content) || ! ftruncate($handle, strlen($content)) || ! fflush($handle)) {
                ApiSupport::fail(503, 'Le réglage de maintenance ne peut pas être enregistré. Vérifiez son état avant de réessayer.');
            }

            return $enabled;
        } finally {
            fclose($handle);
        }
    }

    /** @param resource $handle */
    private function readState($handle): bool
    {
        $state = json_decode(stream_get_contents($handle) ?: '', true);

        return ! is_array($state) || ($state['enabled'] ?? null) !== false;
    }

    private function path(): string
    {
        return (string) config('app.site_maintenance_file', storage_path('framework/site-maintenance.json'));
    }
}
