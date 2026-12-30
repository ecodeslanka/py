<?php
/** The robot check script: shared proof-of-work code plus the widget. */
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: public, max-age=3600');
header('X-Content-Type-Options: nosniff');
echo "(function(){\n";
readfile(__DIR__ . '/connector/src/pow.js');
readfile(__DIR__ . '/assets/robot.js');
echo "\n})();";
