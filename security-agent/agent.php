<?php
/**
 * Website Security Agent. Add this as the first line of your site:
 *     require_once __DIR__ . '/security-agent/agent.php';
 */
require_once __DIR__ . '/src/bootstrap.php';

/** The running agent, or null when it could not start (the site keeps working). */
function sa_agent(): ?SecurityAgent\Agent
{
    static $agent = false;
    if ($agent === false) {
        $agent = null;
        try {
            $c = SecurityAgent\load_config();
            $agent = new SecurityAgent\Agent($c, new SecurityAgent\Db($c));
        } catch (Throwable $e) {
            error_log('security-agent: NOT PROTECTING: ' . $e->getMessage());
        }
    }
    return $agent;
}

/** Print this inside a <form> to add the spam trap. */
function sa_form_fields(): string
{
    $a = sa_agent();
    return $a ? SecurityAgent\Spam::fields($a->c['secret']) : '';
}

/** True if the posted form is spam. Only for forms that contain sa_form_fields(). */
function sa_is_spam(): bool
{
    $a = sa_agent();
    if (!$a) {
        return false;
    }
    try {
        return $a->checkSpam(SecurityAgent\Request::fromGlobals($a->c), true)['action'] === 'block';
    } catch (Throwable $e) {
        error_log('security-agent: ' . $e->getMessage());
        return false;
    }
}

/** Call after a wrong password. Repeated failures lead to an IP block. */
function sa_login_failed(): void
{
    $a = sa_agent();
    if (!$a) {
        return;
    }
    try {
        $r = SecurityAgent\Request::fromGlobals($a->c);
        if ($a->db->hit('failed', SecurityAgent\Ip::subject($r->ip), 900) % 5 === 0) {
            $a->verdict($r, 'login', 'wrong-password', '5 failed logins');
        }
    } catch (Throwable $e) {
        error_log('security-agent: ' . $e->getMessage());
    }
}

(static function () {
    // Skip the command line, and the agent's own pages so an admin can always log in to unblock.
    $script = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '';
    if (PHP_SAPI === 'cli' || strpos($script, __DIR__ . DIRECTORY_SEPARATOR) === 0 || !($a = sa_agent())) {
        return;
    }
    try {
        if ($a->c['security_headers'] && !headers_sent()) {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: SAMEORIGIN');
            header('Referrer-Policy: strict-origin-when-cross-origin');
        }
        $d = $a->inspect(SecurityAgent\Request::fromGlobals($a->c));
        if (random_int(1, 500) === 1) {
            $a->cleanup();
        }
    } catch (Throwable $e) {
        error_log('security-agent: request not checked: ' . $e->getMessage());
        return;
    }
    if ($d['action'] === 'block') {
        SecurityAgent\Agent::refuse($d['status']);
    }
})();
