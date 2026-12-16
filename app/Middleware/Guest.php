<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

/** Only for visitors who are not logged in (login, forgot password). */
final class Guest
{
    public function handle(Request $request, callable $next, ?string $arg = null): Response
    {
        if (Auth::user() !== null) {
            return Response::redirect('/dashboard');
        }
        return $next($request);
    }
}
