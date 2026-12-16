<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Centralized error handling. Errors become exceptions; uncaught exceptions are
 * logged and rendered as a generic page (or JSON for API calls). Details are only
 * shown when app.debug is true.
 */
final class ErrorHandler
{
    public static function register(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            if (in_array($severity, [E_DEPRECATED, E_USER_DEPRECATED, E_NOTICE, E_USER_NOTICE], true)) {
                Logger::warning($message, ['file' => $file . ':' . $line]);
                return true;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler([self::class, 'handle']);

        register_shutdown_function(static function (): void {
            $error = error_get_last();
            if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                self::handle(new \ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
            }
        });
    }

    public static function handle(\Throwable $e): void
    {
        $status = $e instanceof HttpException ? $e->getStatus() : 500;
        if ($status >= 500) {
            Logger::error($e->getMessage(), [
                'type' => get_class($e),
                'file' => $e->getFile() . ':' . $e->getLine(),
                'trace' => substr($e->getTraceAsString(), 0, 4000),
                'uri' => $_SERVER['REQUEST_URI'] ?? 'cli',
            ]);
        }

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, '[' . get_class($e) . '] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL);
            exit(1);
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $debug = (bool) Config::get('app.debug', false);
        $publicMessage = $e instanceof HttpException ? $e->getMessage() : 'An unexpected error occurred. It has been logged.';
        if ($debug && !($e instanceof HttpException)) {
            $publicMessage = get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine();
        }

        if (!headers_sent()) {
            http_response_code($status);
        }

        $isApi = str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
        if ($isApi) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            $body = ['ok' => false, 'error' => $publicMessage];
            if ($e instanceof ValidationException) {
                $body['errors'] = $e->getErrors();
            }
            echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        try {
            echo View::render('errors/error', ['status' => $status, 'message' => $publicMessage], 'layouts/plain');
        } catch (\Throwable) {
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Error</title></head><body><h1>Error '
                . (int) $status . '</h1><p>' . htmlspecialchars($publicMessage, ENT_QUOTES, 'UTF-8') . '</p></body></html>';
        }
    }
}
