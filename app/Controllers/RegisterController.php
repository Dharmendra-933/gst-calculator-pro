<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\IndianStates;
use App\Services\EmailVerification;
use App\Services\Mailer;
use App\Services\Registration;

/** Public sign-up: anyone can create an account with their own business. */
final class RegisterController extends Controller
{
    public function form(Request $request): Response
    {
        $this->ensureEnabled();
        return $this->view('auth/register', [
            'title' => 'Create your free account',
            'states' => IndianStates::all(),
            'authMode' => 'register',
            'wide' => true,
            'formToken' => self::formToken(time()),
        ], 'layouts/auth');
    }

    public function store(Request $request): Response
    {
        $this->ensureEnabled();
        $in = $request->all();

        // Honeypot: real people never see or fill this field.
        if (trim((string) ($in['website'] ?? '')) !== '') {
            return Response::redirect('/');
        }
        // Time trap: the signed timestamp must be genuine, at least 3 seconds old (bots post instantly)
        // and at most 3 hours old.
        $age = self::formAge((string) ($in['_ft'] ?? ''));
        if ($age === null || $age < 3) {
            Session::flashInput($in);
            Session::flash('error', 'Please check your details and submit the form again.');
            return Response::redirect('/register');
        }
        if ($age > 3 * 3600) {
            Session::flashInput($in);
            Session::flash('error', 'The form expired. Please submit it again.');
            return Response::redirect('/register');
        }

        $data = Validator::validate($in, [
            'name' => 'required|string|minlen:2|max:120',
            'email' => 'required|email',
            'password' => 'required|password',
            'password_confirmation' => 'required|same:password',
            'company_name' => 'required|string|minlen:2|max:190',
            'state_code' => 'required|state_code',
            'gstin' => 'nullable|gstin',
            'terms' => 'required|in:1',
        ], [
            'name' => 'Your name',
            'company_name' => 'Business name',
            'state_code' => 'State',
            'gstin' => 'GSTIN',
            'password_confirmation' => 'Password confirmation',
            'terms' => 'Agreement to the terms',
        ]);

        if (!RateLimiter::hit('register:' . $request->ip(), 5, 3600)) {
            Session::flashInput($in);
            Session::flash('error', 'Too many sign-ups from your network. Please try again in an hour.');
            return Response::redirect('/register');
        }

        $ids = Registration::register([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => (string) $in['password'],
            'company_name' => $data['company_name'],
            'state_code' => (string) $data['state_code'],
            'gstin' => $data['gstin'] !== null ? strtoupper((string) $data['gstin']) : null,
        ]);

        $user = Database::fetch('SELECT * FROM users WHERE id = ?', [$ids['user_id']]);
        Auth::login($user, $request->ip());
        Audit::log('auth.registered', 'user', $ids['user_id'], null, ['company_id' => $ids['company_id']], $ids['company_id']);
        if (Mailer::isConfigured()) {
            $sent = EmailVerification::send($user);
            if (EmailVerification::isEnforced()) {
                Session::flash($sent ? 'success' : 'error', $sent
                    ? 'Welcome, ' . $data['name'] . '! Please confirm your email address to finish.'
                    : 'Your account is ready, but the confirmation email could not be sent. Use "Send the link again".');
                return Response::redirect('/verify-email');
            }
        }
        Session::flash('success', 'Welcome, ' . $data['name'] . '! Your account and business are ready.');
        return Response::redirect('/dashboard');
    }

    /** Signed form timestamp: "<unix time>.<hmac>". */
    public static function formToken(int $time): string
    {
        return $time . '.' . hash_hmac('sha256', 'register|' . $time, self::key());
    }

    /** Seconds since the form was rendered, or null if the token is missing or forged. */
    public static function formAge(string $token, ?int $now = null): ?int
    {
        if (!preg_match('/^(\d{9,11})\.([a-f0-9]{64})$/', $token, $m)) {
            return null;
        }
        if (!hash_equals(hash_hmac('sha256', 'register|' . $m[1], self::key()), $m[2])) {
            return null;
        }
        return ($now ?? time()) - (int) $m[1];
    }

    private static function key(): string
    {
        $k = (string) Config::get('app.key');
        return $k !== '' ? $k : hash('sha256', (string) Config::get('db.pass') . '|' . BASE_PATH);
    }

    private function ensureEnabled(): void
    {
        if (!registration_open()) {
            throw new HttpException(404);
        }
    }
}
