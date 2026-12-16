<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

/** Requires a logged-in, active user. */
final class Authenticate
{
    public function handle(Request $request, callable $next, ?string $arg = null): Response
    {
        if (Auth::user() === null) {
            if ($request->wantsJson()) {
                throw new HttpException(401);
            }
            $_SESSION['_intended'] = $request->path;
            return Response::redirect('/login');
        }
        // Private pages and API responses must never be indexed by search engines.
        return $next($request)->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
