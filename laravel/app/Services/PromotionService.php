<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../Support/promotion-functions.php';

final class PromotionService
{
    public function rules(mixed $rules): array
    {
        try {
            return promotion_normalize_rules($rules ?? []);
        } catch (\InvalidArgumentException $exception) {
            ApiSupport::fail(400, $exception->getMessage());
        }
    }

    public function pricing(array $input, string $market, float $bv, float $subtotal, bool $containsQuote): array
    {
        $country = strtoupper(ApiSupport::text($input, 'promotionCountry'));
        $context = ['country' => $country, 'market' => $market, 'bv' => $bv,
            'containsQuote' => $containsQuote];
        $offers = DB::table('discounts')->where('active', 1)->orderBy('code')->get()->map(fn (object $row): array => (array) $row)->all();
        $pricing = promotion_pricing($offers, $context, $subtotal,
            ApiSupport::code(ApiSupport::text($input, 'discountCode')), now()->toDateTimeImmutable());
        $pricing['snapshot'] = ['gifts' => $pricing['gifts'], 'country' => $country];

        return $pricing;
    }
}
