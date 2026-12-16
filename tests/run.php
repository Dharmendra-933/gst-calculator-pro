<?php
/**
 * Run unit tests without Composer/PHPUnit:  php tests/run.php
 * (With Composer installed: vendor/bin/phpunit)
 */
declare(strict_types=1);

define('GST_MINI_TESTS', true);
require __DIR__ . '/bootstrap.php';

$failures = 0;
$tests = 0;
foreach (glob(__DIR__ . '/Unit/*Test.php') as $file) {
    require_once $file;
    $class = 'Tests\\Unit\\' . basename($file, '.php');
    foreach (get_class_methods($class) as $method) {
        if (!str_starts_with($method, 'test')) {
            continue;
        }
        $tests++;
        try {
            (new $class())->runTest($method);
            echo '.';
        } catch (Throwable $e) {
            $failures++;
            echo "\nFAIL $class::$method - " . get_class($e) . ': ' . $e->getMessage() . "\n";
        }
    }
}
echo "\n$tests tests, " . PHPUnit\Framework\TestCase::$assertions . ' assertions, ' . $failures . " failures\n";
exit($failures > 0 ? 1 : 0);
