<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../Support/delivery-functions.php';

final class DeliveryService
{
    public function rates(bool $includeInactive = false): array
    {
        return DB::table('delivery_rates')->when(! $includeInactive, fn ($query) => $query->where('active', 1))
            ->orderBy('commune')->get()->map(fn (object $row): array => delivery_rate_payload((array) $row))->all();
    }

    public function save(array $input): array
    {
        try {
            $rate = delivery_normalize_rate($input);
        } catch (\InvalidArgumentException $exception) {
            ApiSupport::fail(400, $exception->getMessage());
        }
        DB::table('delivery_rates')->updateOrInsert(['id' => $rate['id']], [
            'commune' => $rate['commune'], 'amount' => $rate['amount'], 'active' => $rate['active'],
            'updated_at' => ApiSupport::isoNow(),
        ]);

        return collect($this->rates(true))->firstWhere('id', $rate['id']);
    }

    public function quote(array $input, string $market): array
    {
        try {
            return delivery_quote($this->rates(), $input, $market);
        } catch (\InvalidArgumentException $exception) {
            ApiSupport::fail(400, $exception->getMessage());
        }
    }
}
