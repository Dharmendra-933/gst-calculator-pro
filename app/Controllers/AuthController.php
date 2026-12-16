<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\ValidationException;
use App\Core\RateLimiter;
use App\Services\Mailer;

final class AuthController extends Controller
{
    public function home(Request $request): Response
    {
        return Response::redirect(Auth::check() ? '/dashboard' : '/');
    }

    public function loginForm(Request $request): Response
    {
        return $this->view('auth/login', ['title' => 'Log in'], 'layouts/auth');
    }

    public function login(Request $request): Response
    {
        $data = Validator::validate($request->all(), ['email' => 'required|email', 'password' => 'required|max:200']);
        $result = Auth::attempt($data['email'], (string) $request->input('password'), $request->ip(), $request->userAgent());
        if (!$result['ok']) {
            Session::flashInput(['email' => $data['email']]);
            Session::flash('error', $result['error']);
            return Response::redirect('/login');
        }
        Auth::login($result['user'], $request->ip());
        $intended = (string) Session::get('_intended', '/dashboard');
        Session::forget('_intended');
        // Only allow internal paths as redirect targets.
        if (!preg_match('#^/[A-Za-z0-9/_-]*$#', $intended) || str_starts_with($intended, '/api/')) {
            $intended = '/dashboard';
        }
        return Response::redirect($intended);
    }

    public function logout(Request $request): Response
    {
        Auth::logout();
        Session::start();
        Session::flash('success', 'You have been logged out.');
        return Response::redirect('/login');
    }

    public function forgotForm(Request $request): Response
    {
        return $this->view('auth/forgot', ['title' => 'Forgot password', 'mailReady' => Mailer::isConfigured()], 'layouts/auth');
    }

    public function forgot(Request $request): Response
    {
        $data = Validator::validate($request->all(), ['email' => 'required|email']);
        $email = strtolower($data['email']);
        $generic = 'If an account exists for that email, a reset link has been sent. The link is valid for '
            . (int) (Config::get('security.reset_token_ttl', 3600) / 60) . ' minutes.';

        if (!RateLimiter::hit('reset:' . $request->ip(), 5, 3600) || !RateLimiter::hit('reset:' . $email, 3, 3600)) {
            Session::flash('success', $generic);
            return Response::redirect('/login');
        }
        $user = Database::fetch("SELECT id, name, email FROM users WHERE email = ? AND status = 'active'", [$email]);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            Database::query('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$user['id']]);
            Database::insert('password_resets', [
                'user_id' => $user['id'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + (int) Config::get('security.reset_token_ttl', 3600)),
            ]);
            $link = rtrim((string) Config::get('app.url'), '/') . '/reset-password/' . $token;
            Mailer::send($user['email'], $user['name'], 'Password reset - ' . brand(),
                "Hello {$user['name']},\n\nUse this link to reset your password:\n$link\n\n"
                . "If you did not request this, ignore this email. Your password will not change.\n");
            Audit::log('auth.reset_requested', 'user', (int) $user['id'], null, null, null);
        }
        Session::flash('success', $generic);
        return Response::redirect('/login');
    }

    public function resetForm(Request $request, string $token): Response
    {
        if (!$this->findReset($token)) {
            Session::flash('error', 'This reset link is invalid or has expired. Request a new one.');
            return Response::redirect('/forgot-password');
        }
        return $this->view('auth/reset', ['title' => 'Reset password', 'token' => $token], 'layouts/auth');
    }

    public function reset(Request $request): Response
    {
        $in = $request->all();
        $data = Validator::validate($in, [
            'token' => 'required|regex:/^[a-f0-9]{64}$/',
            'password' => 'required|password',
            'password_confirmation' => 'required|same:password',
        ], ['password_confirmation' => 'Password confirmation']);
        $reset = $this->findReset($data['token']);
        if (!$reset) {
            Session::flash('error', 'This reset link is invalid or has expired.');
            return Response::redirect('/forgot-password');
        }
        Database::transaction(static function () use ($reset, $in): void {
            Database::update('users', ['password_hash' => Auth::hashPassword((string) $in['password']),
                'password_changed_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $reset['user_id']]);
            Database::query('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$reset['user_id']]);
        });
        Audit::log('auth.password_reset', 'user', (int) $reset['user_id'], null, null, null);
        Session::flash('success', 'Password updated. You can log in now.');
        return Response::redirect('/login');
    }

    private function findReset(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Database::fetch('SELECT id, user_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()',
            [hash('sha256', $token)]);
    }

    public function passwordForm(Request $request): Response
    {
        return $this->view('auth/change_password', ['title' => 'Change password']);
    }

    public function changePassword(Request $request): Response
    {
        $in = $request->all();
        Validator::validate($in, [
            'current_password' => 'required|max:200',
            'password' => 'required|password',
            'password_confirmation' => 'required|same:password',
        ], ['password' => 'New password', 'password_confirmation' => 'Password confirmation']);
        $hash = (string) Database::value('SELECT password_hash FROM users WHERE id = ?', [Auth::id()]);
        if (!password_verify((string) $in['current_password'], $hash)) {
            throw new ValidationException(['current_password' => 'Current password is incorrect.']);
        }
        Database::update('users', ['password_hash' => Auth::hashPassword((string) $in['password']),
            'password_changed_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => Auth::id()]);
        Session::regenerate();
        Audit::log('auth.password_changed', 'user', Auth::id());
        return $this->back('/account/password', 'success', 'Password changed.');
    }
}
