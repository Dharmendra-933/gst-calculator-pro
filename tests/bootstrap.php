<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
// The PHPUnit-free runner (tests/run.php) provides a minimal TestCase shim.
if (defined('GST_MINI_TESTS') || !class_exists(\PHPUnit\Framework\TestCase::class)) {
    require __DIR__ . '/Support/MiniTestCase.php';
}
