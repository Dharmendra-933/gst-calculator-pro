<?php
declare(strict_types=1);

namespace App\Core;

final class ValidationException extends HttpException
{
    /** @param array<string,string> $errors */
    public function __construct(private array $errors, string $message = 'Please correct the highlighted fields.')
    {
        parent::__construct(422, $message);
    }

    /** @return array<string,string> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
