<?php
/**
 * Kept for older scripts: creates the demo companies. Use database/demo.php or
 * Platform admin > Demo data instead.
 */
declare(strict_types=1);

\App\Services\DemoService::createAll(fn($m) => print("  - $m\n"));
