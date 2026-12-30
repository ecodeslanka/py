<?php
/**
 * ZAYRON website protection. First line of your site:
 *     require_once __DIR__ . '/zayron/agent.php';
 */
require_once __DIR__ . '/src/bootstrap.php';

/** The running connector, or null when it cannot start (your site keeps working). */
function zayron(): ?Zayron\Connector
{
    static $z = false;
    if ($z === false) {
        $z = null;
        try {
            $z = new Zayron\Connector(require __DIR__ . '/config.php');
        } catch (Throwable $e) {
            error_log('zayron: NOT PROTECTING: ' . $e->getMessage());
        }
    }
    return $z;
}

/** Put inside a <form>: a spam trap that people never see. */
function zayron_form_fields(): string
{
    return ($z = zayron()) ? Zayron\Spam::fields($z->o['secret']) : '';
}

/** True if the posted form is spam. Only for forms that contain zayron_form_fields(). */
function zayron_is_spam(): bool
{
    $z = zayron();
    try {
        return $z && $z->active() && $z->checkSpam(Zayron\Request::fromGlobals($z->o), true)[0] === 'block';
    } catch (Throwable $e) {
        error_log('zayron: ' . $e->getMessage());
        return false;
    }
}

/** Put inside a <form>: the "I am not a robot" box. */
function zayron_robot_widget(): string
{
    $z = zayron();
    if (!$z) {
        return '';
    }
    $src = htmlspecialchars(preg_replace('~api\.php$~', 'robot.php', $z->c['api']), ENT_QUOTES);
    $site = htmlspecialchars($z->c['site'], ENT_QUOTES);
    return "<div class=\"zayron-robot\" data-site=\"$site\"></div><script src=\"$src\" async defer></script>";
}

/** True if the visitor passed the robot check. Also true when ZAYRON cannot be reached, so forms keep working. */
function zayron_robot_ok(): bool
{
    $z = zayron();
    if (!$z) {
        return true;
    }
    $token = $_POST['zayron-robot'] ?? '';
    if (!is_string($token) || $token === '') {
        return false;
    }
    $r = $z->call('siteverify', ['token' => $token]);
    return $r === null || !empty($r['success']);
}

/** Call after a wrong password. Repeated failures lead to an IP block. */
function zayron_login_failed(): void
{
    $z = zayron();
    try {
        if ($z && $z->active()) {
            $r = Zayron\Request::fromGlobals($z->o);
            if ($z->store->hit('failed', Zayron\Ip::subject($r->ip), 900) % 5 === 0) {
                $z->verdict($r, 'login', 'wrong-password', '5 failed logins');
            }
        }
    } catch (Throwable $e) {
        error_log('zayron: ' . $e->getMessage());
    }
}

(static function () {
    if (PHP_SAPI === 'cli' || !($z = zayron())) {
        return;
    }
    // Registered from inside a shutdown function so it runs after the site's own shutdown work.
    register_shutdown_function(static function () use ($z) {
        register_shutdown_function(static function () use ($z) {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } elseif (function_exists('litespeed_finish_request')) {
                litespeed_finish_request();
            }
            try {
                $z->afterRequest();
            } catch (Throwable $e) {
                error_log('zayron: ' . $e->getMessage());
            }
        });
    });
    if (!$z->active()) {
        return;
    }
    try {
        if ($z->o['security_headers'] && !headers_sent()) {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: SAMEORIGIN');
            header('Referrer-Policy: strict-origin-when-cross-origin');
        }
        $r = Zayron\Request::fromGlobals($z->o);
        $d = $z->inspect($r);
    } catch (Throwable $e) {
        error_log('zayron: request not checked: ' . $e->getMessage());
        return;
    }
    if ($d[0] === 'block') {
        Zayron\Connector::refuse($d[1]);
    }
    if ($d[0] === 'challenge') {
        $z->showChallenge($r);
    }
})();
