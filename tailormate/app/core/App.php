<?php
declare(strict_types=1);

final class App
{
    private const CONTROLLERS = [
        'auth' => 'AuthController',
        'dashboard' => 'DashboardController',
        'customers' => 'CustomersController',
        'invoices' => 'InvoicesController',
        'production' => 'ProductionController',
        'inventory' => 'InventoryController',
        'rentals' => 'RentalsController',
        'accounts' => 'AccountsController',
        'reports' => 'ReportsController',
        'masters' => 'MastersController',
        'staff' => 'StaffController',
        'roles' => 'RolesController',
        'settings' => 'SettingsController',
        'profile' => 'ProfileController',
        'context' => 'ContextController',
        'file' => 'FileController',
        'help' => 'HelpController',
        'admin' => 'AdminController',
        'updates' => 'UpdatesController',
    ];

    public static function run(): void
    {
        $route = (string)($_GET['r'] ?? 'dashboard');
        if (!preg_match('#^[a-z_]+(/[a-z_]+)?$#', $route)) {
            View::abort(404);
        }
        [$name, $action] = array_pad(explode('/', $route, 2), 2, 'index');
        $class = self::CONTROLLERS[$name] ?? null;
        if (!$class) {
            View::abort(404);
        }
        $method = lcfirst(str_replace('_', '', ucwords($action, '_')));

        try {
            /** @var Controller $controller */
            $controller = new $class();
            $ref = method_exists($controller, $method) ? new ReflectionMethod($controller, $method) : null;
            if (!$ref || !$ref->isPublic() || $ref->isStatic() || $ref->getDeclaringClass()->getName() !== $class
                || $method === '__construct') {
                View::abort(404);
            }

            if (is_post() && !verify_csrf()) {
                View::abort(419, 'Your form expired. Please go back, refresh the page and try again.');
            }

            if (is_file(STORAGE_PATH . '/maintenance.flag') && !Auth::isSuperadmin() && $name !== 'auth') {
                View::abort(503, 'TailorMate is being updated. Please try again in a few minutes.');
            }

            if (!$controller->isPublic($action)) {
                if (!Auth::user()) {
                    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                        json_out(['error' => 'Not signed in'], 401);
                    }
                    redirect(url('auth/login'));
                }
                if ($controller->needsShop()) {
                    if (!Tenant::shopId()) {
                        if (Auth::isSuperadmin()) {
                            redirect(url('admin'));
                        }
                        Auth::logout();
                        flash('error', 'Your shop access is no longer available.');
                        redirect(url('auth/login'));
                    }
                    $state = Tenant::subscriptionState();
                    if (in_array($state, ['expired', 'disabled'], true) && !Auth::isSuperadmin()) {
                        View::render('errors/subscription', ['state' => $state, 'shop' => Tenant::shop()], 'blank');
                        return;
                    }
                }
            }

            $controller->$method();
        } catch (DomainException $e) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                json_out(['error' => $e->getMessage()], 422);
            }
            flash('error', $e->getMessage());
            $_SESSION['_old'] = $_POST;
            unset($_SESSION['_old']['_csrf']);
            back();
        } catch (Throwable $e) {
            error_log('[' . date('c') . '] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            View::abort(500, config('debug') ? $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')' : 'An unexpected error occurred. The error has been logged.');
        }
    }
}
