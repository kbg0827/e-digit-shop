<?php

namespace App\Console\Commands;

use App\Services\NotificationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('edigit:notifications-process {--limit=20 : Nombre maximal de notifications à traiter}')]
#[Description('Traiter les notifications de commandes et de demandes en attente')]
class ProcessNotifications extends Command
{
    public function handle(NotificationService $notifications): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);
        if ($limit === false || $limit < 1 || $limit > 100) {
            $this->components->error('La limite doit être comprise entre 1 et 100.');

            return self::FAILURE;
        }
        try {
            $result = $notifications->process($limit);
        } catch (\Throwable) {
            $this->components->error('Traitement impossible. Vérifiez la base de données et la configuration des notifications.');

            return self::FAILURE;
        }
        $this->components->info(sprintf(
            'Traitées : %d ; échecs : %d%s',
            $result['processed'],
            $result['failed'],
            ($result['disabled'] ?? false) ? ' ; notifications désactivées' : '',
        ));

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
