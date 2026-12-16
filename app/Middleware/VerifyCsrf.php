<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

/** Rejects state-changing requests without a valid CSRF token. */
final class VerifyCsrf
{
    public function handle(Request $request, callable $next, ?string $arg = null): Response
    {
        if (!in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true) && !Csrf::verify($request)) {
            throw new HttpException(419);
        }
        return $next($request);
    }
}
