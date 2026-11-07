<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

final class NotificationService
{
    public function enqueue(string $type, array $payload, bool $deferWhenDisabled = false): void
    {
        if (! $this->enabled() && ! $deferWhenDisabled) {
            return;
        }
        DB::table('notification_outbox')->insert([
            'type' => $type,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => time(),
            'created_at' => ApiSupport::isoNow(),
        ]);
    }

    public function process(int $limit = 20): array
    {
        if (! $this->enabled()) {
            return ['processed' => 0, 'failed' => 0, 'disabled' => true];
        }
        $processed = 0;
        $failed = 0;
        $rows = DB::table('notification_outbox')->whereIn('status', ['pending', 'retry', 'processing'])
            ->where('available_at', '<=', time())->orderBy('id')->limit(max(1, min($limit, 100)))->get();
        foreach ($rows as $row) {
            $claimed = DB::table('notification_outbox')->where('id', $row->id)
                ->whereIn('status', ['pending', 'retry', 'processing'])->where('available_at', '<=', time())
                ->update(['status' => 'processing', 'attempts' => (int) $row->attempts + 1, 'available_at' => time() + 900]);
            if ($claimed !== 1) {
                continue;
            }
            try {
                $payload = json_decode((string) $row->payload, true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($payload)) {
                    throw new \RuntimeException('Notification invalide.');
                }
                [$subject, $body, $replyEmail] = $this->message((string) $row->type, is_array($payload) ? $payload : []);
                $isReceipt = $row->type === 'payment_receipt';
                $to = $isReceipt ? trim((string) ($payload['recipient'] ?? ''))
                    : trim((string) config('services.edigit.mail_to', env('MAIL_TO', '')));
                $phone = preg_replace('/\D+/', '', (string) config('services.edigit.whatsapp_number', env('WHATSAPP_ADMIN_NUMBER', ''))) ?? '';
                $key = trim((string) config('services.edigit.callmebot_api_key', env('CALLMEBOT_API_KEY', '')));
                $emailConfigured = $to !== '' && filter_var($to, FILTER_VALIDATE_EMAIL) !== false;
                $whatsappConfigured = ! $isReceipt && $phone !== '' && $key !== '';
                if (! $emailConfigured && ! $whatsappConfigured) {
                    throw new \RuntimeException('Aucun canal configuré.');
                }
                if ($emailConfigured) {
                    $sentMessage = Mail::raw($body, function ($message) use ($to, $subject, $replyEmail): void {
                        $message->to($to)->subject($subject);
                        if ($replyEmail !== '' && filter_var($replyEmail, FILTER_VALIDATE_EMAIL)) {
                            $message->replyTo($replyEmail);
                        }
                    });
                    if ($sentMessage === null) {
                        throw new \RuntimeException('Notification email non envoyée.');
                    }
                }
                if ($whatsappConfigured) {
                    $response = Http::timeout(10)->withoutRedirecting()->get('https://api.callmebot.com/whatsapp.php', [
                        'phone' => $phone, 'text' => $subject."\n".$body, 'apikey' => $key,
                    ]);
                    if (! $response->successful()) {
                        throw new \RuntimeException('Échec de notification WhatsApp.');
                    }
                }
                DB::table('notification_outbox')->where('id', $row->id)->update([
                    'status' => 'sent', 'processed_at' => ApiSupport::isoNow(), 'last_error' => null,
                ]);
                $processed++;
            } catch (\Throwable) {
                $attempts = (int) $row->attempts + 1;
                DB::table('notification_outbox')->where('id', $row->id)->update([
                    'status' => $attempts >= 5 ? 'failed' : 'retry',
                    'available_at' => time() + min(3600, 60 * (2 ** max(0, $attempts - 1))),
                    'last_error' => 'Notification non envoyée. Vérifiez les canaux et leur configuration.',
                ]);
                $failed++;
            }
        }

        return ['processed' => $processed, 'failed' => $failed, 'disabled' => false];
    }

    public function enabled(): bool
    {
        return filter_var(config('services.edigit.notifications_enabled', env('NOTIFICATIONS_ENABLED', false)), FILTER_VALIDATE_BOOLEAN);
    }

    private function message(string $type, array $payload): array
    {
        if ($type === 'payment_receipt') {
            $items = array_map(fn (array $item): string => ($item['name'] ?? 'Article').' x'.($item['quantity'] ?? 0).' : '.number_format((float) ($item['lineTotal'] ?? 0), 2, '.', '').' USD', $payload['items'] ?? []);
            $body = "E-DIGIT SHOP — REÇU DE PAIEMENT\n\nBonjour ".($payload['customerName'] ?? '').",\n\nNous confirmons la réception de votre paiement, vérifié manuellement par notre équipe.\n\nReçu : ".($payload['receiptNumber'] ?? '')."\nCommande : ".($payload['number'] ?? '')."\nDate de validation : ".($payload['paidAt'] ?? '')."\nMontant reçu : ".number_format((float) ($payload['paidAmount'] ?? 0), 2, '.', '')." USD\nMoyen de paiement : ".($payload['paymentMethod'] ?? '')."\nRéférence : ".($payload['paymentReference'] ?? '')."\n\nArticles :\n".implode("\n", $items)."\n\nSous-total : ".number_format((float) ($payload['subtotal'] ?? 0), 2, '.', '')." USD\nRemise : ".number_format((float) ($payload['discountAmount'] ?? 0), 2, '.', '')." USD\nTotal réglé : ".number_format((float) ($payload['paidAmount'] ?? 0), 2, '.', '')." USD\n\nConservez cet email comme justificatif de paiement. Pour toute question : support@e-digitshop.com\nhttps://e-digitshop.com/";

            $deliveryLine = ! empty($payload['delivery']['included']) ? 'Livraison à '.$payload['delivery']['commune'].' : '.number_format((float) $payload['delivery']['fee'], 2, '.', '').' USD inclus' : 'Livraison non incluse';
            $body = str_replace("\nTotal réglé : ", "\n".$deliveryLine."\nTotal réglé : ", $body);

            return ['Reçu de paiement '.($payload['receiptNumber'] ?? ''), $body, 'support@e-digitshop.com'];
        }
        $createdAt = (string) ($payload['createdAt'] ?? ApiSupport::isoNow());
        if ($type === 'order') {
            $customer = is_array($payload['customer'] ?? null) ? $payload['customer'] : [];
            $name = trim(($customer['firstName'] ?? '').' '.($customer['lastName'] ?? '')) ?: 'Client';
            $items = array_map(fn (array $item): string => ($item['name'] ?? 'Produit').' x'.($item['quantity'] ?? 0), $payload['items'] ?? []);
            $items[] = ! empty($payload['delivery']['included']) ? 'Livraison à '.$payload['delivery']['commune'].' : '.$payload['delivery']['fee'].' USD inclus' : 'Livraison non incluse — à confirmer';
            foreach ($payload['promotions']['gifts'] ?? [] as $gift) {
                $items[] = 'Cadeau : '.$gift['label'].' ('.$gift['code'].')';
            }

            return [
                'Nouvelle commande '.($payload['number'] ?? ''),
                'Commande : '.($payload['number'] ?? '')."\nClient : {$name}\nTéléphone : ".($customer['phone'] ?? '')."\nEmail : ".($customer['email'] ?? '')."\nArticles : ".implode(', ', $items)."\nTotal : ".($payload['total'] ?? 0)." USD\nDate : {$createdAt}",
                (string) ($customer['email'] ?? ''),
            ];
        }
        $name = (string) ($payload['fullName'] ?? trim(($payload['firstName'] ?? '').' '.($payload['lastName'] ?? '')) ?: 'Client');
        $email = (string) ($payload['email'] ?? '');
        $phone = (string) ($payload['phone'] ?? '');
        $message = (string) ($payload['message'] ?? '');
        if ($type === 'formation') {
            $service = (string) ($payload['trainingType'] ?? 'Formation');
            $requestedItem = (string) ($payload['requestedItem'] ?? '');
            $price = (string) ($payload['priceUsd'] ?? '');
            if ($requestedItem === '' && preg_match('/Formation, livre ou ebook souhaité\s*:\s*(.+)/iu', $message, $parts)) {
                $requestedItem = trim($parts[1]);
            }
            if ($price === '' && preg_match('/Prix\s*:\s*\$?\s*([0-9]+(?:[.,][0-9]+)?)/iu', $message, $parts)) {
                $price = str_replace(',', '.', $parts[1]);
            }

            return ['Nouvelle demande de formation', "Nom : {$name}\nTéléphone : {$phone}\nEmail : {$email}\nType de demande : {$service}\nFormation / ebook : {$requestedItem}\nPrix : {$price}\nMessage : {$message}\nDate : {$createdAt}", $email];
        }
        $service = $type === 'register' ? 'Inscription compte client' : (string) ($payload['subject'] ?? $type);
        if ($type === 'register') {
            $message = 'Création de compte client';
        }
        if ($type === 'consultation') {
            foreach (['preferredDate' => 'Date souhaitée', 'preferredFormat' => 'Format'] as $key => $label) {
                if (! empty($payload[$key])) {
                    $message .= ($message !== '' ? ' | ' : '').$label.': '.$payload[$key];
                }
            }
        }
        $body = "Nom : {$name}\nEmail : {$email}\nTéléphone : {$phone}\nService demandé : {$service}\nMessage : {$message}\nDate : {$createdAt}";

        return ['Nouveau message de '.$name, $body, $email];
    }
}
