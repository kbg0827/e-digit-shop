<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class OrderService
{
    public const STATUSES = [
        'nouvelle' => 'Nouvelle',
        'confirmee' => 'Confirmée',
        'en_preparation' => 'En préparation',
        'en_livraison' => 'En livraison',
        'livree' => 'Livrée',
        'annulee' => 'Annulée',
    ];

    private const TRANSITIONS = [
        'nouvelle' => ['confirmee', 'annulee'],
        'confirmee' => ['en_preparation', 'annulee'],
        'en_preparation' => ['en_livraison', 'annulee'],
        'en_livraison' => ['livree'],
        'livree' => [],
        'annulee' => [],
    ];

    public function __construct(
        public CatalogService $catalog,
        public AccountService $accounts,
        public NotificationService $notifications,
        public InventoryService $inventory,
    ) {}

    public function customerOrders(int $customerId): array
    {
        return $this->ordersFor(DB::table('orders')->where('customer_id', $customerId)->orderByDesc('id')->get()->all());
    }

    public function adminOrders(int $limit = 250): array
    {
        return $this->ordersFor(DB::table('orders')->orderByDesc('id')->limit(max(1, min($limit, 500)))->get()->all(), true);
    }

    public function updateStatus(int $id, array $input, ?int $adminId = null): array
    {
        $status = ApiSupport::text($input, 'status');
        if (! array_key_exists($status, self::STATUSES)) {
            ApiSupport::fail(400, 'Statut de commande invalide.');
        }

        $note = ApiSupport::limited(ApiSupport::text($input, 'note'), 500, 'La note de suivi');
        $carrier = array_key_exists('carrier', $input)
            ? ApiSupport::limited(ApiSupport::text($input, 'carrier'), 120, 'Le transporteur') : null;
        $trackingNumber = array_key_exists('trackingNumber', $input)
            ? ApiSupport::limited(ApiSupport::text($input, 'trackingNumber'), 120, 'Le numéro de suivi') : null;

        return DB::transaction(function () use ($id, $status, $note, $carrier, $trackingNumber, $adminId, $input): array {
            $order = DB::table('orders')->where('id', $id)->lockForUpdate()->first();
            if (! $order) {
                ApiSupport::fail(404, 'Commande introuvable.');
            }
            if ($status !== $order->status && ! in_array($status, self::TRANSITIONS[$order->status] ?? [], true)) {
                ApiSupport::fail(409, 'Cette transition de commande n’est pas autorisée.');
            }
            $newCarrier = $carrier ?? ($order->carrier ?? '');
            $newTrackingNumber = $trackingNumber ?? ($order->tracking_number ?? '');
            $updates = ['status' => $status, 'carrier' => $newCarrier ?: null, 'tracking_number' => $newTrackingNumber ?: null];
            if ($status === 'annulee' && $order->status !== 'annulee' && $order->stock_released_at === null) {
                $this->inventory->releaseOrder($id);
                $updates['stock_released_at'] = ApiSupport::isoNow();
            }
            DB::table('orders')->where('id', $id)->update($updates);
            if ($status !== $order->status || $note !== '' || $newCarrier !== ($order->carrier ?? '') || $newTrackingNumber !== ($order->tracking_number ?? '')) {
                $this->recordHistory($id, $order->status, $status, $note, $newCarrier, $newTrackingNumber, $adminId);
            }
            if ($order->customer_id && $status !== $order->status) {
                $this->accounts->activity((int) $order->customer_id, 'order_status',
                    sprintf('Commande %s : %s', $order->order_number, self::STATUSES[$status]));
            }

            if (($input['confirmPayment'] ?? false) === true) {
                $this->confirmPayment(DB::table('orders')->where('id', $id)->first(), $input, $adminId);
            }

            return $this->payload(DB::table('orders')->where('id', $id)->first(), true);
        });
    }

    public function create(Request $request): array
    {
        ApiSupport::throttle($request, 'orders', (int) env('RATE_LIMIT_ORDER_MAX', 15));
        $input = ApiSupport::jsonInput($request);
        ApiSupport::legal($input);
        $cart = $input['items'] ?? null;
        if (! is_array($cart) || ! array_is_list($cart) || count($cart) < 1 || count($cart) > 50) {
            ApiSupport::fail(400, 'Le panier est vide.');
        }
        $currentCustomer = $this->accounts->customer($request);
        $customerInput = is_array($input['customer'] ?? null) ? $input['customer'] : [];
        $field = fn (string $key, string $column = ''): string => ApiSupport::text($customerInput, $key, (string) ($currentCustomer?->{$column ?: $key} ?? ''));
        $firstName = ApiSupport::limited($field('firstName', 'first_name'), 120, 'Le nom');
        $lastName = ApiSupport::limited($field('lastName', 'last_name'), 120, 'Le post-nom');
        $email = ApiSupport::email($field('email'));
        $phone = ApiSupport::phone($field('phone'), true);
        $address1 = ApiSupport::limited($field('address1'), 255, 'L’adresse');
        $address2 = ApiSupport::limited($field('address2'), 255, 'L’adresse');
        $city = ApiSupport::limited($field('city'), 120, 'La ville');
        $country = ApiSupport::limited($field('country'), 120, 'Le pays');
        $notes = ApiSupport::limited(ApiSupport::text($input, 'notes', ApiSupport::text($customerInput, 'notes')), 2000, 'Les notes');
        if ($firstName === '' || $address1 === '' || ! empty($input['honeypot']) || ! empty($input['website'])) {
            ApiSupport::fail(400, 'Nom, téléphone et adresse sont obligatoires.');
        }
        $settings = $this->catalog->settings();
        $marketId = ApiSupport::text($input, 'market', (string) ($settings['defaultMarket'] ?? 'rdc'));
        if (! DB::table('markets')->where('id', $marketId)->exists()) {
            $marketId = 'rdc';
        }
        $products = collect($this->catalog->products())->keyBy('id');
        $normalized = [];
        $subtotal = 0.0;
        $totalBv = 0.0;
        $containsQuote = false;
        foreach ($cart as $line) {
            if (! is_array($line)) {
                ApiSupport::fail(400, 'Ligne de panier invalide.');
            }
            $productId = ApiSupport::limited(ApiSupport::text($line, 'id'), 180, 'Le produit');
            $quantity = $line['quantity'] ?? null;
            if (! is_int($quantity) || $quantity < 1 || $quantity > 99) {
                ApiSupport::fail(400, 'Quantité invalide.');
            }
            $product = $products->get($productId);
            if (! $product) {
                ApiSupport::fail(400, 'Produit de panier invalide.');
            }
            if ($product['quantity'] !== null && $product['quantity'] < $quantity) {
                ApiSupport::fail(409, 'Stock insuffisant pour '.$product['name'].'.');
            }
            $price = $product['prices'][$marketId] ?? ($marketId === 'rdc' ? $product['price'] : null);
            $price = ApiSupport::number($price);
            $lineTotal = $price === null ? null : $price * $quantity;
            $bv = ApiSupport::number($product['bv']);
            $lineBv = $bv === null ? null : $bv * $quantity;
            if ($lineTotal === null) {
                $containsQuote = true;
            } else {
                $subtotal += $lineTotal;
            }
            $totalBv += $lineBv ?? 0;
            $normalized[] = compact('product', 'quantity', 'price', 'lineTotal', 'bv', 'lineBv');
        }
        $pricing = app(PromotionService::class)->pricing($input, $marketId, $totalBv, $subtotal, $containsQuote);
        $discountCode = $pricing['code'] ?: ($pricing['gifts'][0]['code'] ?? '');
        $discountAmount = $pricing['amount'];
        $promotionSnapshot = json_encode($pricing['snapshot'], JSON_UNESCAPED_UNICODE);
        $delivery = app(DeliveryService::class)->quote($input, $marketId);
        if ($delivery['included']) {
            if ($city !== '' && mb_strtolower(trim($city)) !== 'kinshasa') {
                ApiSupport::fail(400, 'Le tarif par commune concerne uniquement une livraison à Kinshasa.');
            }
            $city = 'Kinshasa';
        }
        $deliverySnapshot = json_encode($delivery, JSON_UNESCAPED_UNICODE);
        $total = max(0, $subtotal - $discountAmount + $delivery['fee']);

        return DB::transaction(function () use ($currentCustomer, $firstName, $lastName, $email, $phone, $address1, $address2, $city, $country, $notes, $marketId, $discountCode, $discountAmount, $subtotal, $totalBv, $total, $containsQuote, $normalized, $promotionSnapshot, $deliverySnapshot): array {
            $timestamp = ApiSupport::isoNow();
            if ($currentCustomer) {
                DB::table('customers')->where('id', $currentCustomer->id)->update([
                    'first_name' => $firstName, 'last_name' => $lastName, 'phone' => $phone,
                    'address1' => $address1, 'address2' => $address2, 'city' => $city, 'country' => $country,
                    'updated_at' => $timestamp,
                ]);
            }
            $id = DB::table('orders')->insertGetId([
                'customer_id' => $currentCustomer?->id, 'first_name' => $firstName,
                'last_name' => $lastName, 'email' => $email ?: null, 'phone' => $phone,
                'address1' => $address1, 'address2' => $address2, 'city' => $city, 'country' => $country,
                'market_id' => $marketId, 'discount_code' => $discountCode ?: null,
                'discount_amount' => $discountAmount, 'subtotal' => $subtotal, 'total_bv' => $totalBv,
                'total' => $total, 'contains_quote' => $containsQuote, 'status' => 'nouvelle',
                'notes' => $notes, 'created_at' => $timestamp, 'promotion_snapshot' => $promotionSnapshot, 'delivery_snapshot' => $deliverySnapshot,
            ]);
            $number = 'ED'.gmdate('Ymd').'-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
            DB::table('orders')->where('id', $id)->update(['order_number' => $number]);
            usort($normalized, fn (array $left, array $right): int => strcmp($left['product']['id'], $right['product']['id']));
            foreach ($normalized as $line) {
                $product = $line['product'];
                DB::table('order_items')->insert([
                    'order_id' => $id, 'product_id' => $product['id'], 'product_name' => $product['name'],
                    'quantity' => $line['quantity'], 'unit_price' => $line['price'],
                    'line_total' => $line['lineTotal'], 'bv' => $line['bv'], 'line_bv' => $line['lineBv'],
                ]);
                $this->inventory->reserve($product['id'], $line['quantity'], $id);
            }
            $this->recordHistory($id, null, 'nouvelle', 'Commande enregistrée.');
            if ($currentCustomer) {
                $this->accounts->activity((int) $currentCustomer->id, 'order_created',
                    sprintf('Commande %s créée, montant %.2f', $number, $total));
            }
            $order = DB::table('orders')->where('id', $id)->first();
            $payload = $this->payload($order);
            $this->notifications->enqueue('order', $payload + ['customer' => [
                'firstName' => $firstName, 'lastName' => $lastName,
                'email' => $email, 'phone' => $phone,
            ]]);

            return $payload;
        });
    }

    private function confirmPayment(object $order, array $input, ?int $adminId): void
    {
        if (DB::table('order_payment_receipts')->where('order_id', $order->id)->exists()) {
            return;
        }
        if ($order->status === 'annulee' || $order->contains_quote || (float) $order->total <= 0) {
            ApiSupport::fail(409, 'Le paiement ne peut pas être confirmé pour cette commande.');
        }
        $amount = ApiSupport::number($input['paymentAmount'] ?? null);
        if ($amount === null || (int) round($amount * 100) !== (int) round((float) $order->total * 100)) {
            ApiSupport::fail(400, 'Le montant reçu doit correspondre au total de la commande en USD.');
        }
        $method = ApiSupport::limited(ApiSupport::text($input, 'paymentMethod'), 80, 'Le moyen de paiement');
        $reference = ApiSupport::limited(ApiSupport::text($input, 'paymentReference'), 160, 'La référence de paiement');
        if (! in_array($method, ['Mobile Money', 'Virement bancaire', 'Espèces', 'Autre'], true) || $reference === '') {
            ApiSupport::fail(400, 'Précisez le moyen de paiement et sa référence.');
        }
        $recipient = filter_var($order->email, FILTER_VALIDATE_EMAIL) ? (string) $order->email : '';
        $number = 'RECU-'.$order->order_number;
        $confirmedAt = ApiSupport::isoNow();
        DB::table('order_payment_receipts')->insert([
            'order_id' => $order->id, 'receipt_number' => $number, 'amount' => $amount,
            'currency' => 'USD', 'method' => $method, 'reference' => $reference,
            'recipient' => $recipient, 'confirmed_by_admin_id' => $adminId, 'confirmed_at' => $confirmedAt,
        ]);
        if ($recipient !== '') {
            $this->notifications->enqueue('payment_receipt', $this->payload($order) + [
                'recipient' => $recipient, 'receiptNumber' => $number, 'paidAmount' => $amount,
                'paymentMethod' => $method, 'paymentReference' => $reference, 'paidAt' => $confirmedAt,
                'customerName' => trim($order->first_name.' '.($order->last_name ?? '')),
            ], deferWhenDisabled: true);
        }
        $this->recordHistory((int) $order->id, $order->status, $order->status, 'Paiement vérifié manuellement : '.$number, adminId: $adminId);
    }

    private function receiptEmailStatus(object $receipt): string
    {
        if (! filter_var($receipt->recipient, FILTER_VALIDATE_EMAIL)) {
            return 'missing_email';
        }
        $status = DB::table('notification_outbox')->where('type', 'payment_receipt')
            ->where('payload->receiptNumber', $receipt->receipt_number)->orderByDesc('id')->value('status');
        if ($status === 'sent' || $status === 'failed') {
            return $status;
        }
        if ($status === null) {
            return 'unknown';
        }

        return $this->notifications->enabled() ? 'pending' : 'paused';
    }

    private function ordersFor(array $rows, bool $admin = false): array
    {
        if ($rows === []) {
            return [];
        }
        $items = [];
        $history = [];
        foreach (array_chunk(array_map(fn (object $row): int => (int) $row->id, $rows), 500) as $ids) {
            foreach (DB::table('order_items')->whereIn('order_id', $ids)->orderBy('id')->get() as $item) {
                $items[$item->order_id][] = $item;
            }
            foreach (DB::table('order_status_history')->whereIn('order_id', $ids)->orderBy('id')->get() as $event) {
                $history[$event->order_id][] = $this->historyPayload($event);
            }
        }

        return array_map(fn (object $row): array => $this->payload($row, $admin, $items[$row->id] ?? [], $history[$row->id] ?? []), $rows);
    }

    private function payload(object $row, bool $admin = false, ?array $preloadedItems = null, ?array $history = null): array
    {
        $items = $preloadedItems ?? DB::table('order_items')->where('order_id', $row->id)->orderBy('id')->get()->all();
        $payload = [
            'id' => (int) $row->id, 'number' => $row->order_number, 'status' => $row->status,
            'market' => $row->market_id, 'subtotal' => (float) $row->subtotal,
            'promotions' => json_decode($row->promotion_snapshot ?? '{}', true) ?: [],
            'delivery' => json_decode($row->delivery_snapshot ?? '{}', true) ?: [],
            'discountCode' => $row->discount_code, 'discountAmount' => (float) $row->discount_amount,
            'totalBv' => (float) $row->total_bv, 'total' => (float) $row->total,
            'containsQuote' => (bool) $row->contains_quote, 'createdAt' => $row->created_at,
            'carrier' => $row->carrier ?? '', 'trackingNumber' => $row->tracking_number ?? '',
            'history' => $history ?? DB::table('order_status_history')->where('order_id', $row->id)->orderBy('id')
                ->get()->map(fn (object $event): array => $this->historyPayload($event))->all(),
            'items' => array_map(fn (object $item): array => [
                'productId' => $item->product_id, 'name' => $item->product_name,
                'quantity' => (int) $item->quantity,
                'unitPrice' => $item->unit_price === null ? null : (float) $item->unit_price,
                'lineTotal' => $item->line_total === null ? null : (float) $item->line_total,
                'bv' => $item->bv === null ? null : (float) $item->bv,
                'lineBv' => $item->line_bv === null ? null : (float) $item->line_bv,
            ], $items),
        ];
        $receipt = DB::table('order_payment_receipts')->where('order_id', $row->id)->first();
        $payload['paymentReceipt'] = $receipt ? [
            'number' => $receipt->receipt_number, 'amount' => (float) $receipt->amount,
            'currency' => $receipt->currency, 'method' => $receipt->method,
            'reference' => $receipt->reference, 'confirmedAt' => $receipt->confirmed_at,
        ] : null;
        if ($admin) {
            $payload['paymentEmailEnabled'] = $this->notifications->enabled();
            if ($receipt) {
                $payload['paymentReceipt']['emailStatus'] = $this->receiptEmailStatus($receipt);
            }
            $payload['allowedStatuses'] = array_merge([$row->status], self::TRANSITIONS[$row->status] ?? []);
            $payload['customerId'] = $row->customer_id === null ? null : (int) $row->customer_id;
            $payload['customer'] = [
                'firstName' => $row->first_name ?? '', 'lastName' => $row->last_name ?? '',
                'email' => $row->email ?? '', 'phone' => $row->phone ?? '',
                'address1' => $row->address1 ?? '', 'address2' => $row->address2 ?? '',
                'city' => $row->city ?? '', 'country' => $row->country ?? '',
            ];
            $payload['notes'] = $row->notes ?? '';
        }

        return $payload;
    }

    private function recordHistory(int $orderId, ?string $from, string $to, string $note = '', string $carrier = '', string $trackingNumber = '', ?int $adminId = null): void
    {
        DB::table('order_status_history')->insert([
            'order_id' => $orderId, 'from_status' => $from, 'to_status' => $to,
            'note' => $note ?: null, 'carrier' => $carrier ?: null, 'tracking_number' => $trackingNumber ?: null,
            'changed_by_admin_id' => $adminId, 'created_at' => ApiSupport::isoNow(),
        ]);
    }

    private function historyPayload(object $event): array
    {
        return [
            'id' => (int) $event->id, 'fromStatus' => $event->from_status, 'toStatus' => $event->to_status,
            'note' => $event->note ?? '', 'carrier' => $event->carrier ?? '',
            'trackingNumber' => $event->tracking_number ?? '', 'createdAt' => $event->created_at,
        ];
    }
}
