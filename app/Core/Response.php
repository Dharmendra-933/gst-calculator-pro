<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    private array $headers = [];
    private ?string $filePath = null;

    public function __construct(private string $body = '', private int $status = 200)
    {
    }

    public static function html(string $body, int $status = 200): self
    {
        return (new self($body, $status))->header('Content-Type', 'text/html; charset=utf-8');
    }

    public static function json(mixed $data, int $status = 200): self
    {
        $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        return (new self($body, $status))
            ->header('Content-Type', 'application/json; charset=utf-8')
            ->header('Cache-Control', 'no-store');
    }

    public static function redirect(string $path, int $status = 302): self
    {
        $target = preg_match('#^https?://#i', $path) ? $path : url($path);
        return (new self('', $status))->header('Location', $target);
    }

    public static function download(string $content, string $filename, string $mime): self
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);
        return (new self($content))
            ->header('Content-Type', $mime)
            ->header('Content-Disposition', 'attachment; filename="' . $safe . '"')
            ->header('Cache-Control', 'no-store');
    }

    /** Stream a file from disk as a download (no full read into memory). */
    public static function file(string $path, string $filename, string $mime): self
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);
        $r = (new self(''))
            ->header('Content-Type', $mime)
            ->header('Content-Disposition', 'attachment; filename="' . $safe . '"')
            ->header('Content-Length', (string) filesize($path))
            ->header('Cache-Control', 'no-store');
        $r->filePath = $path;
        return $r;
    }

    public function header(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach (self::securityHeaders() as $name => $value) {
                header($name . ': ' . $value);
            }
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }
        if ($this->filePath !== null) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            readfile($this->filePath);
            return;
        }
        echo $this->body;
    }

    public static function securityHeaders(): array
    {
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; connect-src 'self'; frame-ancestors 'self'; form-action 'self'; base-uri 'self'",
        ];
        if (is_https()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }
        return $headers;
    }
}
