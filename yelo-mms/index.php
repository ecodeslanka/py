<?php
declare(strict_types=1);

/**
 * Yelo Marketing Management System - front controller.
 * Every page goes through here: index.php?r=module/action
 */
require __DIR__ . '/app/core/bootstrap.php';

if (!config('db_name')) {
    header('Location: install/index.php');
    exit;
}

$route = trim((string)($_GET['r'] ?? 'dashboard'), '/');
if (!preg_match('#^[a-z0-9_-]+(/[a-z0-9_-]+)?$#i', $route)) {
    abort(404);
}
[$module, $action] = array_pad(explode('/', $route, 2), 2, 'index');

// Maintenance mode (during a system update) - only the Super Admin can continue.
if (Updater::inMaintenance() && !Auth::isSuperAdmin() && $module !== 'auth') {
    http_response_code(503);
    view('errors/maintenance', ['msg' => (string)file_get_contents(STORAGE_PATH . '/maintenance.flag')], 'blank');
    exit;
}

$public = ['auth/login', 'auth/logout'];
if (!in_array("$module/$action", $public, true)) {
    if (!Auth::touch()) {
        flash('warning', 'Your session expired after 30 minutes without activity. Please sign in again.');
        redirect('auth/login');
    }
    if (!Auth::check()) {
        if (is_ajax()) {
            json_out(['ok' => false, 'message' => 'Please sign in again.'], 401);
        }
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? null;
        redirect('auth/login');
    }
    $u = Auth::user();
    if ((int)$u['must_change_password'] === 1 && !in_array("$module/$action", ['auth/password', 'auth/logout'], true)) {
        flash('warning', 'Please set a new password before you continue.');
        redirect('auth/password');
    }
}

if (is_post()) {
    csrf_check();
}

$class = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $module))) . 'Controller';
$method = lcfirst(str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $action))));

if (!class_exists($class) || !method_exists($class, $method) || str_starts_with($method, '_')) {
    abort(404);
}
$ref = new ReflectionMethod($class, $method);
if (!$ref->isPublic() || $ref->isStatic() || $ref->getNumberOfRequiredParameters() > 0) {
    abort(404);
}

// Actions that change data must be POST (never a GET link).
$postOnly = ['save', 'delete', 'destroy', 'approve', 'process', 'reverse', 'cancel', 'post', 'apply', 'rollback', 'toggle',
    'resetPassword', 'remove', 'complete', 'stockOut', 'saveUnload', 'backup', 'upload', 'lock', 'unlock', 'allocate',
    'updateStatus', 'reverseStatus', 'bulkRemove', 'savePermissions', 'applyRange', 'applyBulk', 'deleteBackup', 'saveSettings',
    'bulkCreate', 'bulkAdd', 'check', 'run', 'discard', 'start', 'step', 'undo', 'restore', 'fixRefNames', 'duplicate', 'reopen', 'approvePrice', 'rejectPrice', 'savePrice', 'createPo', 'blockBatch'];
if (in_array($method, $postOnly, true) && !is_post()) {
    abort(404);
}

try {
    (new $class())->$method();
} catch (UserError $e) {
    DB::rollBack();
    if (is_ajax()) {
        json_out(['ok' => false, 'message' => $e->getMessage()], 422);
    }
    keep_old();
    flash('error', $e->getMessage());
    back();
}
