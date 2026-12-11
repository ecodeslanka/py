<?php
declare(strict_types=1);

final class ContextController extends Controller
{
    protected bool $needsShop = false;

    public function branch(): void
    {
        $this->requirePost();
        if (!Tenant::setBranch(input_int('branch_id'))) {
            flash('error', 'You are not assigned to that branch.');
        }
        back();
    }

    public function shop(): void
    {
        $this->requirePost();
        $shopId = input_int('shop_id');
        if (Auth::isSuperadmin()) {
            if (!DB::value('SELECT id FROM shops WHERE id = ?', [$shopId])) {
                View::abort(404);
            }
            Tenant::setShop($shopId);
            Audit::log('superadmin.enter_shop', 'shop', $shopId, [], $shopId);
            redirect(url('dashboard'));
        }
        $ok = DB::value('SELECT id FROM shop_users WHERE user_id = ? AND shop_id = ? AND status = "active" AND can_login = 1', [Auth::id(), $shopId]);
        if (!$ok) {
            View::abort(403);
        }
        Tenant::setShop($shopId);
        redirect(url('dashboard'));
    }

    public function exit(): void
    {
        $this->requirePost();
        if (Auth::isSuperadmin()) {
            Tenant::setShop(null);
        }
        redirect(url('admin'));
    }
}
