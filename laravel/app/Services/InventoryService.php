<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class InventoryService
{
    public function reserve(string $productId, int $quantity, int $orderId): void
    {
        $product = DB::table('products')->where('id', $productId)->lockForUpdate()->first();
        if (! $product || ! $product->active) {
            ApiSupport::fail(409, 'Le produit n’est plus disponible.');
        }
        if ($product->quantity === null) {
            return;
        }
        $before = (int) $product->quantity;
        if ($before < $quantity) {
            ApiSupport::fail(409, 'Stock insuffisant pour '.$product->name.'.');
        }
        $after = $before - $quantity;
        DB::table('products')->where('id', $productId)->update([
            'quantity' => $after, 'updated_at' => ApiSupport::isoNow(),
        ]);
        $this->record($productId, -$quantity, $before, $after, 'order_reserved', $orderId);
    }

    public function releaseOrder(int $orderId): void
    {
        $reservations = DB::table('inventory_movements')->where('order_id', $orderId)
            ->where('reason', 'order_reserved')->select('product_id')
            ->selectRaw('SUM(-'.DB::connection()->getQueryGrammar()->wrap('change').') AS reserved_quantity')
            ->groupBy('product_id')->orderBy('product_id')->get();

        foreach ($reservations as $reservation) {
            $product = DB::table('products')->where('id', $reservation->product_id)->lockForUpdate()->first();
            if (! $product || $product->quantity === null) {
                ApiSupport::fail(409, 'Rétablissez le suivi du stock du produit avant d’annuler cette commande.');
            }
            $quantity = (int) $reservation->reserved_quantity;
            $before = (int) $product->quantity;
            $after = $before + $quantity;
            DB::table('products')->where('id', $product->id)->update([
                'quantity' => $after, 'updated_at' => ApiSupport::isoNow(),
            ]);
            $this->record($product->id, $quantity, $before, $after, 'order_cancelled', $orderId);
        }
    }

    public function adjust(string $productId, array $input, ?int $adminId): array
    {
        $quantity = $input['quantity'] ?? null;
        if (! is_int($quantity) || $quantity < 0 || $quantity > 100000000) {
            ApiSupport::fail(400, 'La quantité doit être un entier positif ou nul.');
        }
        $note = ApiSupport::limited(ApiSupport::text($input, 'reason'), 200, 'Le motif');
        if (mb_strlen($note) < 3) {
            ApiSupport::fail(400, 'Indiquez un motif de correction du stock.');
        }

        return DB::transaction(function () use ($productId, $quantity, $note, $adminId): array {
            $product = DB::table('products')->where('id', $productId)->lockForUpdate()->first();
            if (! $product) {
                ApiSupport::fail(404, 'Produit introuvable.');
            }
            $before = $product->quantity === null ? null : (int) $product->quantity;
            DB::table('products')->where('id', $productId)->update([
                'quantity' => $quantity, 'updated_at' => ApiSupport::isoNow(),
            ]);
            $id = $this->record($productId, $quantity - ($before ?? 0), $before, $quantity, 'manual_adjustment', null, $note, $adminId);

            return $this->payload(DB::table('inventory_movements')->where('id', $id)->first());
        });
    }

    public function record(string $productId, int $change, ?int $before, ?int $after, string $reason, ?int $orderId = null, ?string $note = null, ?int $adminId = null): int
    {
        return DB::table('inventory_movements')->insertGetId([
            'product_id' => $productId, 'order_id' => $orderId, 'change' => $change,
            'quantity_before' => $before, 'quantity_after' => $after, 'reason' => $reason,
            'note' => $note, 'admin_user_id' => $adminId, 'created_at' => ApiSupport::isoNow(),
        ]);
    }

    public function movements(string $productId): array
    {
        if (! DB::table('products')->where('id', $productId)->exists()) {
            ApiSupport::fail(404, 'Produit introuvable.');
        }

        return DB::table('inventory_movements')->where('product_id', $productId)->orderByDesc('id')->limit(100)
            ->get()->map(fn (object $row): array => $this->payload($row))->all();
    }

    private function payload(object $row): array
    {
        return [
            'id' => (int) $row->id, 'productId' => $row->product_id,
            'orderId' => $row->order_id === null ? null : (int) $row->order_id,
            'change' => (int) $row->change,
            'quantityBefore' => $row->quantity_before === null ? null : (int) $row->quantity_before,
            'quantityAfter' => $row->quantity_after === null ? null : (int) $row->quantity_after,
            'reason' => $row->reason, 'note' => $row->note ?? '', 'createdAt' => $row->created_at,
        ];
    }
}
