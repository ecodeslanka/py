<?php
// Scheduler – run every 5 minutes, e.g. crontab line:
//   */5 * * * * php /path/to/mytask/cron/run.php >> /path/to/mytask/storage/logs/cron.log 2>&1
// (or call https://your-site/cron?key=CRON_KEY from a web-cron service)
if (PHP_SAPI !== 'cli' && !defined('WEB_CRON')) exit;
if (!defined('BASE_PATH')) require __DIR__ . '/../app/bootstrap.php';

$out = [];
$out[] = 'holds released: ' . BookingService::expireHolds();
$out[] = 'reminders scheduled: ' . NotificationService::scheduleReminders();
$out[] = 'messages delivered: ' . NotificationService::processQueue();
// daily tasks once per day
$flag = BASE_PATH . '/storage/cache/daily-' . gmdate('Y-m-d');
if (!file_exists($flag)) {
    $out[] = 'subscriptions: ' . implode('; ', SubscriptionService::runDaily() ?: ['ok']);
    q('DELETE FROM rate_limits WHERE window_start < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)');
    q('UPDATE review_invitations SET status="expired" WHERE status IN ("pending","sent") AND expires_at<UTC_TIMESTAMP()');
    q('UPDATE quotations SET status="expired" WHERE status="sent" AND valid_until < CURDATE()');
    foreach (glob(BASE_PATH . '/storage/cache/daily-*') as $f) @unlink($f);
    touch($flag);
    $out[] = 'daily done';
}
echo '[' . gmdate('Y-m-d H:i:s') . '] ' . implode(' | ', $out) . PHP_EOL;
