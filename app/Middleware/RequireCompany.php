<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

/** Ensures a company (tenant) is selected for tenant-scoped pages. */
final class RequireCompany
{
    public function handle(Request $request, callable $next, ?string $arg = null): Response
    {
        if (Auth::companyId() === null) {
            throw new HttpException(403, 'No active company is available for your account. Ask an administrator to add you to a company.');
        }
        return $next($request);
    }
}
