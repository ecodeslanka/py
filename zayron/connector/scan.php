<?php
/** Virus and file-change scan. Run daily from cron:  php /path/to/zayron/scan.php */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/src/bootstrap.php';
try {
    $r = (new Zayron\Connector(require __DIR__ . '/config.php'))->scanFiles();
    echo $r ? "Files checked: {$r['files']}, findings: " . count($r['findings']) . "\n" : "A scan is already running\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
