<?php
declare(strict_types=1);

namespace PHPUnit\Framework;

/**
 * Tiny subset of PHPUnit's TestCase so the suite can run on hosts where
 * PHPUnit is not installed (php tests/run.php). With Composer, real PHPUnit is used.
 */
abstract class TestCase
{
    public static int $assertions = 0;

    protected function setUp(): void
    {
    }

    public static function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        self::$assertions++;
        if ($expected !== $actual) {
            throw new AssertionFailedError(($message ? $message . ': ' : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
        }
    }

    public static function assertTrue(mixed $c, string $message = ''): void
    {
        self::assertSame(true, $c, $message);
    }

    public static function assertFalse(mixed $c, string $message = ''): void
    {
        self::assertSame(false, $c, $message);
    }

    public static function assertNull(mixed $c, string $message = ''): void
    {
        self::assertSame(null, $c, $message);
    }

    public static function assertNotNull(mixed $c, string $message = ''): void
    {
        self::$assertions++;
        if ($c === null) {
            throw new AssertionFailedError($message ?: 'expected non-null');
        }
    }

    public static function assertCount(int $n, array $a, string $message = ''): void
    {
        self::assertSame($n, count($a), $message);
    }

    public static function assertArrayHasKey(string|int $k, array $a, string $message = ''): void
    {
        self::assertTrue(array_key_exists($k, $a), $message ?: "missing key $k");
    }

    private ?string $expectedException = null;

    public function expectException(string $class): void
    {
        $this->expectedException = $class;
    }

    public function runTest(string $method): void
    {
        $this->expectedException = null;
        $this->setUp();
        try {
            $this->$method();
        } catch (\Throwable $e) {
            if ($this->expectedException !== null && $e instanceof $this->expectedException) {
                self::$assertions++;
                return;
            }
            throw $e;
        }
        if ($this->expectedException !== null) {
            throw new AssertionFailedError('Expected exception ' . $this->expectedException);
        }
    }
}

final class AssertionFailedError extends \Exception
{
}
