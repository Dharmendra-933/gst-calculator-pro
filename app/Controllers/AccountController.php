<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\EmailVerification;

/** Account preferences and email verification. */
final class AccountController extends Controller
{
    public function notifications(Request $request): Response
    {
        $on = !empty($request->input('notify_gst_reminders'));
        Database::update('users', ['notify_gst_reminders' => $on ? 1 : 0], 'id = :id', ['id' => Auth::id()]);
        Audit::log('account.notifications_changed', 'user', Auth::id(), null, ['notify_gst_reminders' => $on]);
        return $this->back('/account/password', 'success', $on ? 'GST reminder emails are on.' : 'GST reminder emails are off.');
    }

    public function verifyNotice(Request $request): Response
    {
        $user = Auth::user();
        if (!empty($user['email_verified_at']) || !EmailVerification::isEnforced()) {
            return Response::redirect('/dashboard');
        }
        return $this->view('auth/verify_notice', ['title' => 'Confirm your email', 'email' => $user['email']], 'layouts/auth');
    }

    public function resendVerification(Request $request): Response
    {
        $user = Auth::user();
        if (!empty($user['email_verified_at'])) {
            return Response::redirect('/dashboard');
        }
        if (!RateLimiter::hit('verify-resend:' . Auth::id(), 3, 3600)) {
            return $this->back('/verify-email', 'error', 'Too many emails requested. Please wait an hour and check your spam folder.');
        }
        $ok = EmailVerification::send($user);
        return $this->back('/verify-email', $ok ? 'success' : 'error',
            $ok ? 'We sent a new link to ' . $user['email'] . '.' : 'The email could not be sent right now. Please try again later.');
    }

    public function verify(Request $request, string $token): Response
    {
        $userId = EmailVerification::verify($token);
        if ($userId === null) {
            Session::flash('error', 'This confirmation link is invalid or has expired. Log in and request a new one.');
            return Response::redirect(Auth::check() ? '/verify-email' : '/login');
        }
        Audit::log('auth.email_verified', 'user', $userId);
        Session::flash('success', 'Thank you, your email address is confirmed.');
        return Response::redirect(Auth::check() ? '/dashboard' : '/login');
    }
}
