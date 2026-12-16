<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\EmailVerification;

/** Sends users whose email is not yet confirmed to the verification notice (only while verification is enforced). */
final class EnsureEmailVerified
{
    public function handle(Request $request, callable $next, ?string $arg = null): Response
    {
        $user = Auth::user();
        if ($user !== null && empty($user['email_verified_at']) && empty($user['is_super_admin']) && EmailVerification::isEnforced()) {
            if ($request->wantsJson()) {
                throw new HttpException(403, 'Please confirm your email address first.');
            }
            return Response::redirect('/verify-email');
        }
        return $next($request);
    }
}
