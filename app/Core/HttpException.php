<?php
declare(strict_types=1);

namespace App\Core;

class HttpException extends \RuntimeException
{
    public function __construct(private int $status, string $message = '')
    {
        $defaults = [400 => 'Bad request', 401 => 'Please log in to continue.', 403 => 'You do not have permission to do this.',
            404 => 'Page not found.', 405 => 'Method not allowed.', 419 => 'Your session expired or the form token is invalid. Reload the page and try again.',
            422 => 'The submitted data is invalid.', 429 => 'Too many requests. Please wait and try again.'];
        parent::__construct($message !== '' ? $message : ($defaults[$status] ?? 'Error'));
    }

    public function getStatus(): int
    {
        return $this->status;
    }
}
