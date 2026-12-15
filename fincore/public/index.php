<?php
/**
 * FINCORE front controller - single central URL for every company and user.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Lang;
use App\Core\View;

// Security headers
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');
if (config('force_https')) {
    if (($_SERVER['HTTPS'] ?? '') !== 'on' && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') !== 'https') {
        header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
        exit;
    }
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// First run: send the browser to the setup wizard until FINCORE is installed.
if (!\App\Core\Installer::isInstalled()) {
    header('Location: install.php');
    exit;
}

// FINCORE Field phone app API: device token sign-in, no browser session (see AppApiController).
$route = (string)($_GET['r'] ?? '');
if (str_starts_with($route, 'mapi/')) {
    (new \App\Controllers\AppApiController())->dispatch(substr($route, 5));
    exit;
}
// Own addresses for the website / system / phone app (Platform admin > Domains).
\App\Services\DomainService::route($route);

Auth::startSession();

$routes = [
    // auth
    'login' => ['AuthController', 'login'],
    'login/totp' => ['AuthController', 'totp'],
    'logout' => ['AuthController', 'logout'],
    'password/forgot' => ['AuthController', 'forgot'],
    'password/reset' => ['AuthController', 'reset'],
    'account' => ['AuthController', 'account'],
    'account/password' => ['AuthController', 'changePassword'],
    'account/totp' => ['AuthController', 'setupTotp'],
    'lang' => ['AuthController', 'lang'],
    // dashboard
    'dashboard' => ['DashboardController', 'index'],
    // super admin
    'admin' => ['AdminController', 'dashboard'],
    'admin/tenants' => ['AdminController', 'tenants'],
    'admin/tenant' => ['AdminController', 'tenant'],
    'admin/tenant_new' => ['AdminController', 'tenantNew'],
    'admin/tenant_status' => ['AdminController', 'tenantStatus'],
    'admin/plans' => ['AdminController', 'plans'],
    'admin/invoice' => ['AdminController', 'invoice'],
    'admin/invoices' => ['AdminController', 'invoices'],
    'admin/announcements' => ['AdminController', 'announcements'],
    'admin/support' => ['AdminController', 'support'],
    'admin/support_access' => ['AdminController', 'supportAccess'],
    'admin/audit' => ['AdminController', 'audit'],
    'admin/settings' => ['AdminController', 'settings'],
    'admin/health' => ['AdminController', 'health'],
    'admin/updates' => ['AdminController', 'updates'],
    'admin/update_finish' => ['AdminController', 'updateFinish'],
    'admin/update_email' => ['AdminController', 'updateEmail'],
    'admin/migrate' => ['AdminController', 'migrate'],
    'admin/email' => ['AdminController', 'email'],
    'admin/demo' => ['AdminController', 'demo'],
    'admin/website' => ['WebsiteController', 'index'],
    'admin/cdn' => ['CdnController', 'index'],
    'admin/domains' => ['DomainController', 'index'],
    'admin/cdn_step' => ['CdnController', 'step'],
    'whats-new' => ['AuthController', 'whatsNew'],
    'help' => ['HelpController', 'index'],
    'settings/email' => ['OrgController', 'email'],
    // customers
    'customers' => ['CustomerController', 'index'],
    'customers/new' => ['CustomerController', 'create'],
    'customers/edit' => ['CustomerController', 'edit'],
    'customers/view' => ['CustomerController', 'view'],
    'customers/upload' => ['CustomerController', 'upload'],
    'customers/doc' => ['CustomerController', 'doc'],
    'customers/verify_doc' => ['CustomerController', 'verifyDoc'],
    'customers/note' => ['CustomerController', 'note'],
    'customers/geo' => ['CustomerController', 'geo'],
    'customers/map' => ['CustomerController', 'map'],
    'customers/dupcheck' => ['CustomerController', 'dupCheck'],
    'customers/search' => ['CustomerController', 'search'],
    // products
    'products' => ['ProductController', 'index'],
    'products/new' => ['ProductController', 'create'],
    'products/edit' => ['ProductController', 'edit'],
    'products/view' => ['ProductController', 'view'],
    'products/status' => ['ProductController', 'status'],
    // applications
    'applications' => ['ApplicationController', 'index'],
    'applications/new' => ['ApplicationController', 'create'],
    'applications/edit' => ['ApplicationController', 'edit'],
    'applications/view' => ['ApplicationController', 'view'],
    'applications/action' => ['ApplicationController', 'action'],
    'applications/guarantor' => ['ApplicationController', 'guarantor'],
    'applications/collateral' => ['ApplicationController', 'collateral'],
    'applications/upload' => ['ApplicationController', 'upload'],
    'applications/preview' => ['ApplicationController', 'preview'],
    'calculator' => ['ApplicationController', 'calculator'],
    // loans
    'loans' => ['LoanController', 'index'],
    'loans/view' => ['LoanController', 'view'],
    'loans/disburse' => ['LoanController', 'disburse'],
    'loans/pay' => ['LoanController', 'pay'],
    'loans/receipt' => ['LoanController', 'receipt'],
    'loans/settle' => ['LoanController', 'settle'],
    'loans/reschedule' => ['LoanController', 'reschedule'],
    'loans/writeoff' => ['LoanController', 'writeoff'],
    'loans/statement' => ['LoanController', 'statement'],
    'loans/agreement' => ['LoanController', 'agreement'],
    'loans/voucher' => ['LoanController', 'voucher'],
    'loans/reverse' => ['LoanController', 'reverse'],
    'reversals' => ['LoanController', 'reversals'],
    'payments' => ['LoanController', 'paymentSearch'],
    // savings
    'savings' => ['SavingsController', 'index'],
    'savings/view' => ['SavingsController', 'view'],
    'savings/open' => ['SavingsController', 'open'],
    'savings/receipt' => ['SavingsController', 'receipt'],
    // collections
    'collections' => ['CollectionController', 'index'],
    'collections/field' => ['CollectionController', 'field'],
    'collections/routes' => ['CollectionController', 'routes'],
    'collections/route' => ['CollectionController', 'route'],
    'collections/reconcile' => ['CollectionController', 'reconcile'],
    'collections/sync_log' => ['CollectionController', 'syncLog'],
    'api/field_data' => ['CollectionController', 'apiFieldData'],
    'api/sync' => ['CollectionController', 'apiSync'],
    // centers & groups
    'centers' => ['CenterController', 'index'],
    'centers/edit' => ['CenterController', 'edit'],
    'centers/view' => ['CenterController', 'show'],
    'centers/group' => ['CenterController', 'group'],
    'centers/member' => ['CenterController', 'member'],
    'centers/meetings' => ['CenterController', 'meetings'],
    'centers/collect' => ['CenterController', 'collect'],
    'centers/batch' => ['CenterController', 'batch'],
    'centers/sheet' => ['CenterController', 'sheet'],
    'api/center_groups' => ['CenterController', 'apiGroups'],
    // recovery
    'recovery' => ['RecoveryController', 'index'],
    'recovery/case' => ['RecoveryController', 'caseView'],
    'recovery/open' => ['RecoveryController', 'open'],
    'recovery/action' => ['RecoveryController', 'action'],
    'recovery/update' => ['RecoveryController', 'update'],
    // accounting
    'accounting' => ['AccountingController', 'accounts'],
    'accounting/account_save' => ['AccountingController', 'accountSave'],
    'accounting/journals' => ['AccountingController', 'journals'],
    'accounting/journal' => ['AccountingController', 'journal'],
    'accounting/journal_new' => ['AccountingController', 'journalNew'],
    'accounting/journal_reverse' => ['AccountingController', 'journalReverse'],
    'accounting/expenses' => ['AccountingController', 'expenses'],
    'accounting/transfer' => ['AccountingController', 'transfer'],
    'accounting/periods' => ['AccountingController', 'periods'],
    'accounting/ledger' => ['AccountingController', 'ledger'],
    'accounting/trial_balance' => ['AccountingController', 'trialBalance'],
    'accounting/pl' => ['AccountingController', 'profitLoss'],
    'accounting/balance_sheet' => ['AccountingController', 'balanceSheet'],
    'accounting/bank_recon' => ['AccountingController', 'bankRecon'],
    'accounting/reconcile_loans' => ['AccountingController', 'reconcileLoans'],
    // reports
    'reports' => ['ReportController', 'index'],
    'reports/view' => ['ReportController', 'show'],
    // organisation
    'branches' => ['OrgController', 'branches'],
    'users' => ['OrgController', 'users'],
    'users/edit' => ['OrgController', 'userEdit'],
    'roles' => ['OrgController', 'roles'],
    'roles/edit' => ['OrgController', 'roleEdit'],
    'settings' => ['OrgController', 'settings'],
    'audit' => ['OrgController', 'audit'],
    'billing' => ['OrgController', 'billing'],
    'billing/invoice' => ['OrgController', 'billingInvoice'],
    'support' => ['OrgController', 'support'],
    'support/access' => ['OrgController', 'supportAccess'],
    'support/exit' => ['OrgController', 'exitSupport'],
    // sms
    'sms' => ['SmsController', 'index'],
    'sms/templates' => ['SmsController', 'templates'],
    'sms/send' => ['SmsController', 'send'],
    'sms/settings' => ['SmsController', 'settings'],
    'sms/retry' => ['SmsController', 'retry'],
    'sms/status' => ['SmsController', 'status'],
];

$route = (string)($_GET['r'] ?? '');
if ($route === '') {
    // Visitors who are not signed in can see the product website first (Platform admin > Website).
    if (!Auth::check() && \App\Services\SiteService::enabled() && \App\Services\SiteService::setting('site_home') === '1') {
        header('Location: site/');
        exit;
    }
    $route = Auth::check() ? (Auth::isSuper() ? 'admin' : 'dashboard') : 'login';
}

// Language: user preference, else session choice, else English
$u = Auth::user();
Lang::set($_SESSION['lang'] ?? ($u['language'] ?? 'en'));

// Maintenance mode while a system update is being installed: only platform admins get through.
if (\App\Services\UpdateService::inMaintenance() && !Auth::isSuper() && !in_array($route, ['login', 'login/totp', 'logout'], true)) {
    http_response_code(503);
    header('Retry-After: 120');
    if (str_starts_with($route, 'api/')) {
        json_response(['ok' => false, 'error' => 'FINCORE is being updated. Please try again in a few minutes.'], 503);
    }
    View::render('errors/maintenance', [], 'auth_layout');
    exit;
}

$public = ['login', 'login/totp', 'password/forgot', 'password/reset', 'lang'];
if (!isset($routes[$route])) {
    http_response_code(404);
    View::render('errors/404', [], Auth::check() ? 'layout' : 'auth_layout');
    exit;
}
if (!in_array($route, $public, true) && !Auth::check()) {
    if (str_starts_with($route, 'api/')) {
        json_response(['ok' => false, 'error' => 'Not authenticated'], 401);
    }
    redirect('login');
}
// A POST larger than post_max_size arrives with empty $_POST/$_FILES: say so instead of "form expired".
if (is_post() && !$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $lim = ini_get('post_max_size');
    if (str_starts_with($route, 'api/')) {
        json_response(['ok' => false, 'error' => 'Request too large (server limit ' . $lim . ')'], 413);
    }
    http_response_code(413);
    flash('danger', 'The file is too large for this server (limit ' . $lim . ', upload ' . ini_get('upload_max_filesize') . '). '
        . ($route === 'admin/updates' ? 'Copy the ZIP into storage/updates/inbox with your hosting File Manager or FTP and pick it below, or raise the PHP limits.' : 'Use a smaller file.'));
    redirect_back($route === 'admin/updates' ? 'admin/updates' : 'dashboard');
}
if (is_post() && !Csrf::verify()) {
    if (str_starts_with($route, 'api/')) {
        json_response(['ok' => false, 'error' => 'Invalid CSRF token'], 419);
    }
    http_response_code(419);
    flash('danger', 'Your form expired. Please try again.');
    redirect_back();
}

// Platform admins only reach admin routes (unless in approved support mode); tenants never reach admin routes.
if (Auth::check()) {
    $isAdminRoute = str_starts_with($route, 'admin');
    if ($isAdminRoute && !Auth::isSuper()) {
        http_response_code(403);
        View::render('errors/403', ['perm' => 'platform admin']);
        exit;
    }
    $shared = ['logout', 'account', 'account/password', 'account/totp', 'lang', 'whats-new', 'help'];
    if (Auth::isSuper() && !$isAdminRoute && !in_array($route, $shared, true)) {
        redirect('admin');
    }
    // Forced password change
    if (($u['must_change_password'] ?? 0) && !in_array($route, ['account', 'account/password', 'logout', 'lang'], true)) {
        flash('warning', 'Please set a new password before continuing.');
        redirect('account');
    }
    // Suspended tenants: only billing/support/account
    if (!Auth::isSuper() && Auth::tenantAccess() === 'blocked' && !in_array($route, ['billing', 'support', 'logout', 'account', 'account/password', 'lang', 'help'], true)) {
        redirect('billing');
    }
}

// Every page a platform admin opens in (read-only) support mode is recorded in the company's audit trail.
if (Auth::inSupportMode() && !is_post()) {
    \App\Core\Audit::log('support_view', $route, isset($_GET['id']) ? (int)$_GET['id'] : null, null, ['query' => array_diff_key($_GET, ['r' => 1])]);
}

[$class, $method] = $routes[$route];
$fqcn = 'App\\Controllers\\' . $class;
try {
    (new $fqcn())->$method();
} catch (\Throwable $e) {
    error_log('[' . $route . '] ' . $e->getMessage() . "\n" . $e->getTraceAsString());
    if (str_starts_with($route, 'api/')) {
        json_response(['ok' => false, 'error' => config('env') === 'development' ? $e->getMessage() : 'Server error'], 500);
    }
    http_response_code(500);
    View::render('errors/500', ['error' => config('env') === 'development' ? $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() : null], Auth::check() ? 'layout' : 'auth_layout');
}
