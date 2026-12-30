<?php
namespace SecurityAgent;

spl_autoload_register(static function ($class) {
    if (strncmp($class, __NAMESPACE__ . '\\', 14) === 0) {
        $file = __DIR__ . '/' . substr($class, 14) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

function load_config(): array
{
    $file = getenv('SECURITY_AGENT_CONFIG') ?: dirname(__DIR__) . '/config.php';
    if (!is_file($file)) {
        throw new \RuntimeException('config.php not found. Copy config.sample.php to config.php first.');
    }
    return array_merge(require dirname(__DIR__) . '/config.sample.php', require $file);
}
