<?php
/** SaaS subscription lifecycle: Trial -> Active -> Renewal Due -> Grace -> Past Due/Suspended -> Cancelled/Expired (spec 11.3). */
class SubscriptionService
{
    public static function start(int $tenantId, array $plan, string $cycle = 'monthly'): int
    {
        $now = now_utc();
        if ((int) $plan['trial_days'] > 0) {
            $subId = insert('subscriptions', [
                'tenant_id' => $tenantId, 'plan_id' => $plan['id'], 'status' => 'trial', 'billing_cycle' => $cycle,
                'price' => $cycle === 'annual' ? $plan['annual_price'] : $plan['monthly_price'], 'currency' => $plan['currency'],
                'trial_ends_at' => gmdate('Y-m-d H:i:s', strtotime("+{$plan['trial_days']} days")),
            ]);
            update('tenants', ['status' => 'trial'], 'id=?', [$tenantId]);
            return $subId;
        }
        return self::changePlan($tenantId, $plan, $cycle, null);
    }

    /** Assign a plan (upgrade/downgrade/custom). Creates the invoices required for the commercial model. */
    public static function changePlan(int $tenantId, array $plan, string $cycle, ?string $customPrice, array $customLimits = [], bool $markActive = false): int
    {
        return self::wrap(function () use ($tenantId, $plan, $cycle, $customPrice, $customLimits, $markActive) {
            q('UPDATE subscriptions SET status="cancelled", cancelled_at=? WHERE tenant_id=? AND status NOT IN ("cancelled","expired")', [now_utc(), $tenantId]);
            $price = $customPrice !== null && $customPrice !== '' ? (float) $customPrice : match ($cycle) {
                'annual' => (float) $plan['annual_price'], 'onetime' => (float) $plan['onetime_price'], default => (float) $plan['monthly_price'],
            };
            $free = $price <= 0 && (float) $plan['setup_fee'] <= 0;
            $periodEnd = match ($cycle) { 'annual' => '+1 year', 'monthly' => '+1 month', default => null };
            $subId = insert('subscriptions', [
                'tenant_id' => $tenantId, 'plan_id' => $plan['id'], 'billing_cycle' => $cycle, 'price' => $price, 'currency' => $plan['currency'],
                'status' => ($free || $markActive) ? 'active' : 'renewal_due',
                'custom_limits' => $customLimits ? jenc($customLimits) : null,
                'current_period_start' => now_utc(),
                'current_period_end' => $periodEnd ? gmdate('Y-m-d H:i:s', strtotime($periodEnd)) : null,
                'grace_ends_at' => gmdate('Y-m-d H:i:s', strtotime('+' . (int) $plan['grace_days'] . ' days')),
            ]);
            $items = [];
            $setupPaid = (int) val('SELECT COUNT(*) FROM invoices WHERE tenant_id=? AND type="setup_fee" AND status="paid"', [$tenantId]);
            if ((float) $plan['setup_fee'] > 0 && !$setupPaid) self::invoice($tenantId, $subId, 'setup_fee', [['One-time setup fee – ' . $plan['name'], 1, $plan['setup_fee']]], $plan['currency']);
            if ($price > 0) {
                $label = $plan['name'] . ' – ' . ($cycle === 'onetime' ? 'one-time licence' : ucfirst($cycle) . ' subscription');
                self::invoice($tenantId, $subId, $cycle === 'onetime' ? 'onetime' : 'subscription', [[$label, 1, $price]], $plan['currency']);
            }
            update('tenants', ['status' => 'active'], 'id=?', [$tenantId]);
            EntitlementService::flush();
            audit('subscription.plan_changed', 'subscription', $subId, ['plan' => $plan['code'], 'cycle' => $cycle, 'price' => $price], $tenantId);
            return $subId;
        });
    }

    private static function wrap(callable $fn) { return db()->inTransaction() ? $fn() : transaction($fn); }

    public static function invoice(int $tenantId, ?int $subId, string $type, array $lines, string $currency, ?string $due = null): int
    {
        $subtotal = 0;
        foreach ($lines as $l) $subtotal += $l[1] * $l[2];
        $taxPct = (float) setting('platform_tax_pct', 0);
        $tax = round($subtotal * $taxPct / 100, 2);
        $number = 'INV-' . gmdate('Ym') . '-' . str_pad((string) ((int) val('SELECT COUNT(*) FROM invoices') + 1), 5, '0', STR_PAD_LEFT);
        $id = insert('invoices', [
            'tenant_id' => $tenantId, 'subscription_id' => $subId, 'number' => $number, 'type' => $type, 'status' => 'open', 'currency' => $currency,
            'subtotal' => $subtotal, 'tax' => $tax, 'total' => $subtotal + $tax, 'due_date' => $due ?? gmdate('Y-m-d', strtotime('+7 days')),
        ]);
        foreach ($lines as $l) insert('invoice_items', ['invoice_id' => $id, 'description' => $l[0], 'qty' => $l[1], 'unit_price' => $l[2], 'total' => $l[1] * $l[2]]);
        return $id;
    }

    /** Record a manual (bank/cash) or online payment against a platform invoice. */
    public static function recordPayment(int $invoiceId, float $amount, string $method, ?string $reference): void
    {
        transaction(function () use ($invoiceId, $amount, $method, $reference) {
            $inv = row('SELECT * FROM invoices WHERE id=? FOR UPDATE', [$invoiceId]);
            insert('platform_payments', ['tenant_id' => $inv['tenant_id'], 'invoice_id' => $invoiceId, 'amount' => $amount, 'currency' => $inv['currency'],
                'method' => $method, 'reference' => $reference, 'recorded_by' => current_user()['id'] ?? null]);
            $paid = (float) $inv['amount_paid'] + $amount;
            $status = $paid + 0.001 >= (float) $inv['total'] ? 'paid' : $inv['status'];
            update('invoices', ['amount_paid' => $paid, 'status' => $status, 'paid_at' => $status === 'paid' ? now_utc() : null], 'id=?', [$invoiceId]);
            if ($status === 'paid' && $inv['subscription_id']) {
                $sub = row('SELECT * FROM subscriptions WHERE id=?', [$inv['subscription_id']]);
                $open = (int) val('SELECT COUNT(*) FROM invoices WHERE subscription_id=? AND status IN ("open","overdue")', [$sub['id']]);
                if (!$open && $sub['status'] !== 'cancelled') {
                    $data = ['status' => 'active'];
                    // A renewal invoice is created days after the period started; paying it extends the period.
                    $isRenewal = $inv['type'] === 'subscription' && $sub['current_period_end']
                        && strtotime($inv['created_at'] . ' UTC') > strtotime($sub['current_period_start'] . ' UTC') + 86400;
                    if ($isRenewal) {
                        $step = $sub['billing_cycle'] === 'annual' ? '+1 year' : '+1 month';
                        $data['current_period_start'] = $sub['current_period_end'];
                        $data['current_period_end'] = gmdate('Y-m-d H:i:s', strtotime($step, strtotime($sub['current_period_end'] . ' UTC')));
                    }
                    update('subscriptions', $data, 'id=?', [$sub['id']]);
                    update('tenants', ['status' => 'active'], 'id=? AND status<>"archived"', [$inv['tenant_id']]);
                }
            }
            audit('platform.payment_recorded', 'invoice', $invoiceId, ['amount' => $amount, 'method' => $method], (int) $inv['tenant_id']);
        });
        EntitlementService::flush();
    }

    /** Daily lifecycle job (cron). */
    public static function runDaily(): array
    {
        $log = [];
        $now = time();
        foreach (rows('SELECT s.*, p.expiry_mode, p.grace_days, p.name plan_name, p.currency pcur, t.name tname, t.email temail, t.status tstatus
                       FROM subscriptions s JOIN plans p ON p.id=s.plan_id JOIN tenants t ON t.id=s.tenant_id
                       WHERE s.status NOT IN ("cancelled","expired") AND t.deleted_at IS NULL') as $s) {
            $tenantMode = $s['expiry_mode'] === 'suspended' ? 'suspended' : 'read_only';
            if ($s['status'] === 'trial' && $s['trial_ends_at']) {
                $end = strtotime($s['trial_ends_at'] . ' UTC');
                $daysLeft = (int) ceil(($end - $now) / 86400);
                if (in_array($daysLeft, [3, 1], true)) {
                    NotificationService::platformEmail($s['temail'], "Your MyTask trial ends in $daysLeft day(s)",
                        "Hi {$s['tname']},\n\nYour free trial ends in $daysLeft day(s). Choose a plan to keep accepting bookings without interruption: " . url('/app/billing') . "\n\nYour data is never deleted.", 'trial_ending:' . $s['id'] . ':' . $daysLeft, (int) $s['tenant_id']);
                }
                if ($end < $now) {
                    update('subscriptions', ['status' => 'expired'], 'id=?', [$s['id']]);
                    update('tenants', ['status' => $tenantMode], 'id=?', [$s['tenant_id']]);
                    audit('subscription.trial_expired', 'subscription', (int) $s['id'], ['mode' => $tenantMode], (int) $s['tenant_id']);
                    $log[] = "trial expired: tenant {$s['tenant_id']}";
                }
                continue;
            }
            if (in_array($s['billing_cycle'], ['onetime', 'custom'], true) || !$s['current_period_end']) continue;
            $end = strtotime($s['current_period_end'] . ' UTC');
            // Renewal invoice 7 days before period end (idempotent)
            if ($s['status'] === 'active' && $end - $now < 7 * 86400) {
                $exists = val('SELECT id FROM invoices WHERE subscription_id=? AND type="subscription" AND created_at>=?', [$s['id'], gmdate('Y-m-d H:i:s', $end - 10 * 86400)]);
                if (!$exists && (float) $s['price'] > 0) {
                    self::invoice((int) $s['tenant_id'], (int) $s['id'], 'subscription', [[$s['plan_name'] . ' – renewal ' . gmdate('M Y', $end), 1, $s['price']]], $s['currency'], gmdate('Y-m-d', $end));
                    update('subscriptions', ['status' => 'renewal_due'], 'id=?', [$s['id']]);
                    NotificationService::platformEmail($s['temail'], 'Your MyTask renewal is due', "Hi {$s['tname']},\n\nYour {$s['plan_name']} plan renews on " . gmdate('j M Y', $end) . ". View your invoice: " . url('/app/billing'), 'renewal:' . $s['id'] . ':' . $end, (int) $s['tenant_id']);
                    $log[] = "renewal invoice: tenant {$s['tenant_id']}";
                } elseif ((float) $s['price'] <= 0 && $end < $now) {
                    update('subscriptions', ['current_period_start' => $s['current_period_end'], 'current_period_end' => gmdate('Y-m-d H:i:s', strtotime($s['billing_cycle'] === 'annual' ? '+1 year' : '+1 month', $end))], 'id=?', [$s['id']]);
                }
            }
            $open = (int) val('SELECT COUNT(*) FROM invoices WHERE subscription_id=? AND status IN ("open","overdue")', [$s['id']]);
            if ($s['status'] === 'renewal_due' && $end < $now && $open) {
                update('subscriptions', ['status' => 'grace', 'grace_ends_at' => gmdate('Y-m-d H:i:s', $end + (int) $s['grace_days'] * 86400)], 'id=?', [$s['id']]);
                q('UPDATE invoices SET status="overdue" WHERE subscription_id=? AND status="open" AND due_date<?', [$s['id'], gmdate('Y-m-d')]);
                $log[] = "grace: tenant {$s['tenant_id']}";
            }
            if ($s['status'] === 'grace' && $s['grace_ends_at'] && strtotime($s['grace_ends_at'] . ' UTC') < $now && $open) {
                update('subscriptions', ['status' => $tenantMode === 'suspended' ? 'suspended' : 'past_due'], 'id=?', [$s['id']]);
                update('tenants', ['status' => $tenantMode], 'id=?', [$s['tenant_id']]);
                audit('subscription.past_due', 'subscription', (int) $s['id'], ['mode' => $tenantMode], (int) $s['tenant_id']);
                $log[] = "past due: tenant {$s['tenant_id']}";
            }
        }
        EntitlementService::flush();
        return $log;
    }

    public static function trialDaysLeft(array $tenant): ?int
    {
        $s = EntitlementService::subscription($tenant);
        if (!$s || $s['status'] !== 'trial' || !$s['trial_ends_at']) return null;
        return max(0, (int) ceil((strtotime($s['trial_ends_at'] . ' UTC') - time()) / 86400));
    }
}
