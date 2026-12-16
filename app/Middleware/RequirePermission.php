<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

/** Usage in routes: 'RequirePermission:calculator.use' */
final class RequirePermission
{
    public function handle(Request $request, callable $next, ?string $permission = null): Response
    {
        if ($permission === null || !Auth::can($permission)) {
            throw new HttpException(403);
        }
        return $next($request);
    }
}
