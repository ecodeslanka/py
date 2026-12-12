<?php
/** Calculates service/package totals, discounts, promo codes, deposits and taxes. Money is rounded to 2 decimals. */
class PricingService
{
    public static function linePrice(array $s, array $opt = []): float
    {
        $p = (float) $s['price'];
        $line = match ($s['price_type']) {
            'hourly' => $p * max(0.25, (float) ($opt['hours'] ?? ((int) $s['duration_min'] / 60))),
            'per_person' => $p * max(1, (int) ($opt['guests'] ?? 1)),
            'quote', 'free' => 0.0,
            default => $p,
        };
        return round(max(0, $line - (float) $s['discount']), 2);
    }

    public static function deposit(array $s, float $line): float
    {
        return round(match ($s['deposit_type']) {
            'fixed' => min($line > 0 ? $line : (float) $s['deposit_value'], (float) $s['deposit_value']),
            'percent' => $line * (float) $s['deposit_value'] / 100,
            default => 0.0,
        }, 2);
    }

    public static function findPromo(array $tenant, ?string $code): ?array
    {
        if (!$code) return null;
        return row('SELECT * FROM offers WHERE tenant_id=? AND code=? AND is_active=1 AND type IN ("promo_code","voucher")
                    AND (valid_from IS NULL OR valid_from<=CURDATE()) AND (valid_until IS NULL OR valid_until>=CURDATE())', [$tenant['id'], strtoupper(trim($code))]);
    }

    public static function quote(array $tenant, array $services, array $opt = []): array
    {
        $subtotal = 0; $deposit = 0; $hasQuote = false;
        foreach ($services as $s) {
            $line = self::linePrice($s, $opt);
            $subtotal += $line;
            $deposit += self::deposit($s, $line);
            if ($s['price_type'] === 'quote') $hasQuote = true;
        }
        $discount = max(0, (float) ($opt['discount'] ?? 0));
        $offerId = null;
        if ($promo = self::findPromo($tenant, $opt['promo_code'] ?? null)) {
            $discount += $promo['discount_type'] === 'percent' ? $subtotal * (float) $promo['discount_value'] / 100 : (float) $promo['discount_value'];
            $offerId = (int) $promo['id'];
        }
        $discount = round(min($discount, $subtotal), 2);
        $travel = round(max(0, (float) ($opt['travel_fee'] ?? 0)), 2);
        $taxPct = (float) tcfg('booking.default_tax_pct', 0, $tenant);
        $tax = round(($subtotal - $discount + $travel) * $taxPct / 100, 2);
        $total = round($subtotal - $discount + $travel + $tax, 2);
        return ['subtotal' => round($subtotal, 2), 'discount' => $discount, 'travel_fee' => $travel, 'tax' => $tax, 'tax_pct' => $taxPct,
            'total' => $total, 'deposit' => round(min($deposit, $total > 0 ? $total : $deposit), 2), 'has_quote' => $hasQuote, 'offer_id' => $offerId];
    }

    public static function display(array $s, ?string $currency = null): string
    {
        return match ($s['price_type']) {
            'quote' => 'Quote on request',
            'free' => 'Free',
            'starting_from' => 'From ' . money($s['price'], $currency),
            'hourly' => money($s['price'], $currency) . ' / hour',
            'per_person' => money($s['price'], $currency) . ' / person',
            default => money((float) $s['price'] - (float) $s['discount'], $currency),
        };
    }
}
