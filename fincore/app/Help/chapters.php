<?php
/**
 * Structure of the user manual (Help). Text for each language is in app/Help/{en,si,ta}.php.
 *
 * for:      'company' = staff of a lending company, 'platform' = platform admin.
 * perm:     permission needed to see the chapter (null = everyone in that group).
 * sections: id => [shot, routes]. shot = screenshot file name in public/assets/help/<lang>/
 *           (English is used when a language has none); routes = pages whose ? button opens this section.
 * Reports are added from ReportController::REPORTS (one section each, screenshot rep-<key>).
 */
return [
    'start' => ['icon' => 'bi-rocket-takeoff', 'for' => 'company', 'perm' => null, 'sections' => [
        'login' => ['login', ['login', 'login/totp', 'password/forgot', 'password/reset']],
        'dashboard' => ['dashboard', ['dashboard']],
        'menu' => ['topbar', ['whats-new']],
        'account' => ['account', ['account', 'account/password', 'account/totp']],
    ]],
    'customers' => ['icon' => 'bi-people', 'for' => 'company', 'perm' => 'customers.view', 'sections' => [
        'register' => ['customer-new', ['customers/new']],
        'list' => ['customers', ['customers']],
        'profile' => ['customer-view', ['customers/view', 'customers/edit', 'customers/note']],
        'score' => ['customer-score', []],
        'location' => ['customer-geo', ['customers/map', 'customers/geo']],
        'documents' => ['customer-docs', ['customers/upload', 'customers/doc', 'customers/verify_doc']],
    ]],
    'centers' => ['icon' => 'bi-houses', 'for' => 'company', 'perm' => 'centers.view', 'sections' => [
        'create' => ['center-edit', ['centers', 'centers/edit']],
        'groups' => ['center-view', ['centers/view', 'centers/group', 'centers/member']],
        'meetings' => ['center-meetings', ['centers/meetings']],
        'collect' => ['center-collect', ['centers/collect', 'centers/sheet', 'centers/batch']],
    ]],
    'products' => ['icon' => 'bi-sliders', 'for' => 'company', 'perm' => 'products.view', 'sections' => [
        'list' => ['products', ['products', 'products/view', 'products/status']],
        'create' => ['product-form', ['products/new', 'products/edit']],
    ]],
    'applications' => ['icon' => 'bi-file-earmark-text', 'for' => 'company', 'perm' => 'applications.view', 'sections' => [
        'new' => ['app-new', ['applications/new', 'applications/edit', 'applications/preview']],
        'custom' => ['app-custom', []],
        'calculator' => ['calculator', ['calculator']],
        'review' => ['app-view', ['applications/view', 'applications/guarantor', 'applications/collateral', 'applications/upload']],
        'approve' => ['approvals', ['applications', 'applications/action']],
    ]],
    'loans' => ['icon' => 'bi-cash-stack', 'for' => 'company', 'perm' => 'loans.view', 'sections' => [
        'disburse' => ['disburse', ['loans/disburse']],
        'list' => ['loans', ['loans']],
        'view' => ['loan-view', ['loans/view']],
        'documents' => ['loan-statement', ['loans/statement', 'loans/agreement', 'loans/voucher']],
        'change' => ['loan-settle', ['loans/settle', 'loans/reschedule', 'loans/writeoff']],
        'topup' => ['loan-topup', []],
    ]],
    'payments' => ['icon' => 'bi-wallet2', 'for' => 'company', 'perm' => 'payments.create', 'sections' => [
        'pay' => ['pay', ['payments', 'loans/pay']],
        'receipt' => ['receipt', ['loans/receipt']],
        'reverse' => ['reversals', ['loans/reverse', 'reversals']],
    ]],
    'savings' => ['icon' => 'bi-piggy-bank', 'for' => 'company', 'perm' => 'savings.view', 'sections' => [
        'setup' => ['sav-settings', []],
        'accounts' => ['sav-list', ['savings', 'savings/open']],
        'deposit' => ['sav-view', ['savings/view']],
        'receipt' => ['sav-receipt', ['savings/receipt']],
        'loan' => ['sav-product', []],
        'field' => ['field-savings', []],
    ]],
    'field' => ['icon' => 'bi-phone', 'for' => 'company', 'perm' => 'loans.view', 'sections' => [
        'due' => ['due-today', ['collections']],
        'app' => ['field', ['collections/field']],
        'collect' => ['field-collect', []],
        'center' => ['field-center', []],
        'register' => ['field-register', []],
        'customer' => ['field-customer', []],
        'offline' => ['field-sync', []],
        'print' => ['field-print', []],
        'routes' => ['routes', ['collections/routes', 'collections/route']],
        'reconcile' => ['reconcile', ['collections/reconcile']],
        'sync' => ['sync-log', ['collections/sync_log']],
    ]],
    'recovery' => ['icon' => 'bi-exclamation-triangle', 'for' => 'company', 'perm' => 'recovery.view', 'sections' => [
        'list' => ['recovery', ['recovery']],
        'case' => ['recovery-case', ['recovery/case', 'recovery/open', 'recovery/action', 'recovery/update']],
    ]],
    'accounting' => ['icon' => 'bi-journal-bookmark', 'for' => 'company', 'perm' => 'accounting.view', 'sections' => [
        'coa' => ['coa', ['accounting', 'accounting/account_save']],
        'journals' => ['journal-new', ['accounting/journals', 'accounting/journal', 'accounting/journal_new', 'accounting/journal_reverse']],
        'expenses' => ['expenses', ['accounting/expenses']],
        'transfer' => ['transfer', ['accounting/transfer']],
        'books' => ['trial-balance', ['accounting/ledger', 'accounting/trial_balance']],
        'statements' => ['pl', ['accounting/pl', 'accounting/balance_sheet']],
        'bank' => ['bank-recon', ['accounting/bank_recon', 'accounting/reconcile_loans']],
        'periods' => ['periods', ['accounting/periods']],
    ]],
    'reports' => ['icon' => 'bi-bar-chart-line', 'for' => 'company', 'perm' => 'reports.view', 'sections' => [
        'overview' => ['reports', ['reports']],
        // + one section per report (see HelpService::chapters)
    ]],
    'sms' => ['icon' => 'bi-chat-dots', 'for' => 'company', 'perm' => 'sms.manage', 'sections' => [
        'settings' => ['sms-settings', ['sms/settings']],
        'templates' => ['sms-templates', ['sms/templates']],
        'log' => ['sms-log', ['sms', 'sms/send', 'sms/retry', 'sms/status']],
    ]],
    'company' => ['icon' => 'bi-building-gear', 'for' => 'company', 'perm' => null, 'sections' => [
        'branches' => ['branches', ['branches']],
        'users' => ['user-edit', ['users', 'users/edit']],
        'roles' => ['role-edit', ['roles', 'roles/edit']],
        'settings' => ['settings', ['settings']],
        'email' => ['company-email', ['settings/email']],
        'audit' => ['audit', ['audit']],
        'billing' => ['billing', ['billing']],
        'support' => ['support', ['support', 'support/access', 'support/exit']],
    ]],

    // ---- platform admin
    'platform' => ['icon' => 'bi-buildings', 'for' => 'platform', 'perm' => null, 'sections' => [
        'dashboard' => ['p-dashboard', ['admin']],
        'companies' => ['p-tenant-new', ['admin/tenants', 'admin/tenant', 'admin/tenant_new', 'admin/tenant_status']],
        'plans' => ['p-plans', ['admin/plans', 'admin/invoices']],
        'support' => ['p-support', ['admin/support', 'admin/support_access', 'admin/announcements']],
        'modules' => ['p-modules', []],
    ]],
    'website' => ['icon' => 'bi-globe2', 'for' => 'platform', 'perm' => null, 'sections' => [
        'requests' => ['p-web-requests', ['admin/website']],
        'content' => ['p-web-shots', []],
    ]],
    'system' => ['icon' => 'bi-cloud-arrow-down', 'for' => 'platform', 'perm' => null, 'sections' => [
        'updates' => ['p-updates', ['admin/updates', 'admin/update_finish', 'admin/migrate']],
        'email' => ['p-email', ['admin/email']],
        'settings' => ['p-settings', ['admin/settings']],
        'health' => ['p-health', ['admin/health', 'admin/audit', 'admin/demo']],
    ]],
    'cdn' => ['icon' => 'bi-cloud-haze2', 'for' => 'platform', 'perm' => null, 'sections' => [
        'setup' => ['', []],
        'connect' => ['p-cdn', ['admin/cdn']],
        'publish' => ['p-cdn-files', []],
        'move' => ['p-cdn-move', []],
    ]],
];
