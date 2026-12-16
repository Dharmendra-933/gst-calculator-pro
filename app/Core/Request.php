<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    private ?array $json = null;
    public array $params = [];

    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private array $query,
        private array $post,
        private array $server,
        private array $files = [],
    ) {
    }

    public static function capture(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper((string) $_POST['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = $override;
            }
        }
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = base_path_prefix();
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $path = '/' . trim(rawurldecode($uri), '/');
        return new self($method, $path, $_GET, $_POST, $_SERVER, $_FILES);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $data = $this->all();
        return $data[$key] ?? $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /** Merged body input (JSON body for API calls, else form POST). */
    public function all(): array
    {
        if ($this->isJson()) {
            if ($this->json === null) {
                $raw = file_get_contents('php://input') ?: '';
                if (strlen($raw) > 2_000_000) {
                    throw new HttpException(413, 'Request body too large.');
                }
                $decoded = $raw === '' ? [] : json_decode($raw, true);
                if (!is_array($decoded)) {
                    throw new HttpException(400, 'Invalid JSON body.');
                }
                $this->json = $decoded;
            }
            return $this->json;
        }
        return $this->post;
    }

    public function only(array $keys): array
    {
        $all = $this->all();
        return array_intersect_key($all, array_flip($keys));
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($this->server[$key]) ? (string) $this->server[$key] : null;
    }

    public function isJson(): bool
    {
        return str_contains((string) ($this->server['CONTENT_TYPE'] ?? ''), 'application/json');
    }

    public function wantsJson(): bool
    {
        return str_starts_with($this->path, '/api/')
            || str_contains((string) ($this->server['HTTP_ACCEPT'] ?? ''), 'application/json');
    }

    public function ip(): string
    {
        // REMOTE_ADDR only: forwarded headers are client-controlled on shared hosting.
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function userAgent(): string
    {
        return substr((string) ($this->server['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function isSecure(): bool
    {
        return is_https();
    }
}
