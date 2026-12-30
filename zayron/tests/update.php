<?php
/** php tests/update.php — works on a small copy in the temp folder. */
require dirname(__DIR__) . '/app/bootstrap.php';
use Zayron\{App, Updater};
App::$lang = 'en';
$t = sys_get_temp_dir() . '/zyu' . bin2hex(random_bytes(5));
$fail = $n = 0;
$ok = function (string $name, bool $c, string $got = '') use (&$fail, &$n) { $n++; if (!$c) { $fail++; echo "FAIL $name $got\n"; } };
$base = fn (string $v) => ['app/version.php' => "<?php return ['version' => '$v', 'php' => '8.1.0'];", 'app/bootstrap.php' => "<?php //$v", 'app/Updater.php' => '<?php', 'index.php' => "<?php //$v", 'api.php' => '<?php', 'schema.sql' => '', 'vendor/autoload.php' => '<?php', 'app/.htaccess' => 'deny'];
$zip = function (array $files, string $prefix = 'zayron/', ?callable $extra = null) use ($t) { $p = "$t/" . bin2hex(random_bytes(4)) . '.zip'; $z = new ZipArchive(); $z->open($p, ZipArchive::CREATE); foreach ($files as $f => $c) { $z->addFromString($prefix . $f, $c); } $extra && $extra($z); $z->close(); return $p; };
$root = "$t/site";
foreach ($base('1.0.0') + ['config.php' => 'SECRET', 'mine.txt' => 'x'] as $f => $c) { @mkdir(dirname("$root/$f"), 0755, true); file_put_contents("$root/$f", $c); }
$tree = function () use ($root) { $o = []; foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $x) { if (!str_contains($x, '/app/storage/')) { $o[substr($x, strlen($root))] = file_get_contents($x); } } ksort($o); return $o; };
$before = $tree();
$u = new Updater($root);
$refused = function (string $name, string $z) use ($u, $ok, $tree, $before) { try { $u->apply($z); $ok($name, false, 'accepted'); } catch (RuntimeException $e) { $ok($name, $tree() === $before, 'files changed'); } };
file_put_contents("$t/x.zip", 'hello'); $refused('not a zip', "$t/x.zip");
$refused('incomplete', $zip(array_diff_key($base('2.0.0'), ['vendor/autoload.php' => 1])));
$refused('older', $zip($base('0.9.0')));
$refused('needs newer PHP', $zip(['app/version.php' => "<?php return ['version' => '2.0.0', 'php' => '99.0.0'];"] + $base('2.0.0')));
$refused('syntax error', $zip(['index.php' => '<?php if ('] + $base('2.0.0')));
foreach (['../evil.php', 'a/../../evil.php', '/etc/evil', 'a\\..\\evil.php', "a\nb"] as $p) { $refused('path ' . json_encode($p), $zip($base('2.0.0'), 'zayron/', fn ($z) => $z->addFromString($p, 'x'))); }
$refused('symlink', $zip($base('2.0.0'), 'zayron/', function ($z) { $z->addFromString('zayron/link', '/etc'); $z->setExternalAttributesName('zayron/link', ZipArchive::OPSYS_UNIX, 0120777 << 16); }));
$c = $zip($base('2.0.0')); $raw = file_get_contents($c); $at = strpos($raw, 'zayron/index.php') + 16; $raw[$at] = chr(ord($raw[$at]) ^ 255); file_put_contents($c, $raw); $refused('damaged', $c);
mkdir("$root/zdir.php"); $before = $tree(); $refused('target is a folder', $zip($base('2.0.0') + ['zdir.php' => '<?php'])); rmdir("$root/zdir.php");
$ok('no leftovers', !glob("$root/app/storage/{new,backup}-*", GLOB_BRACE));
$v = $u->apply($zip($base('2.0.0') + ['config.php' => 'HACK', 'install.php' => '<?php', 'app/storage/x.php' => '<?php', 'app/New.php' => '<?php'], 'some/folder/'));
$ok('updated', $v === '2.0.0' && $u->version() === '2.0.0' && is_file("$root/app/New.php"));
$ok('own files kept', file_get_contents("$root/config.php") === 'SECRET' && !is_file("$root/install.php") && !is_file("$root/app/storage/x.php") && is_file("$root/mine.txt"));
$ok('protected storage, new tables flagged', is_file("$root/app/storage/.htaccess") && is_file("$root/app/storage/migrate") && !is_file("$root/app/storage/maintenance"));
$ok('rollback', $u->rollback() === '1.0.0' && $tree() === $before);
foreach (['2.1.0', '2.2.0', '2.3.0', '2.4.0'] as $v) { $u->apply($zip($base($v), '')); }
$ok('three backups kept', count(glob("$root/app/storage/backup-*")) === 3);
echo $fail ? "$fail of $n failed\n" : "All $n update tests passed\n";
exit($fail ? 1 : 0);
