<?php
declare(strict_types=1);

abstract class Controller
{
    /** Routes that do not need a signed-in user. */
    protected array $public = [];
    /** Routes that do not need an active shop context (e.g. superadmin area). */
    protected bool $needsShop = true;

    public function isPublic(string $action): bool
    {
        return in_array($action, $this->public, true);
    }

    public function needsShop(): bool
    {
        return $this->needsShop;
    }

    protected function render(string $template, array $data = [], string $layout = 'app'): void
    {
        View::render($template, $data, $layout);
    }

    protected function authorize(string ...$permissions): void
    {
        foreach ($permissions as $p) {
            if (Auth::can($p)) {
                return;
            }
        }
        View::abort(403, 'You do not have permission to perform this action.');
    }

    protected function requirePost(): void
    {
        if (!is_post()) {
            View::abort(404, 'Invalid request method.');
        }
    }

    protected function shopId(): int
    {
        return (int)Tenant::shopId();
    }

    /** Redirect to a same-site "back" URL from the form, else the referer. */
    protected function goBack(): never
    {
        $back = (string)input('back', '');
        if ($back !== '' && str_starts_with($back, base_uri() . '/') && !str_contains($back, '//') && !str_contains($back, '\\')) {
            redirect($back);
        }
        back();
    }
}
