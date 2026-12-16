<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\ValidationException;
use App\Services\Gstin;
use App\Services\IndianStates;
use App\Services\Installer;

/**
 * Browser installation wizard. Routes exist only while the app is NOT installed
 * (see routes.php); once storage/installed.lock exists the wizard is unreachable.
 */
final class InstallController extends Controller
{
    private function guard(): void
    {
        if (Config::isInstalled()) {
            throw new HttpException(404);
        }
    }

    public function requirements(Request $request): Response
    {
        $this->guard();
        return $this->view('install/requirements', [
            'title' => 'Install - Requirements',
            'checks' => Installer::requirements(),
            'canContinue' => Installer::requirementsMet(),
        ], 'layouts/plain');
    }

    public function databaseForm(Request $request): Response
    {
        $this->guard();
        if (!Installer::requirementsMet()) {
            return Response::redirect('/install');
        }
        return $this->view('install/database', ['title' => 'Install - Database', 'db' => Session::get('_install_db', [])], 'layouts/plain');
    }

    public function saveDatabase(Request $request): Response
    {
        $this->guard();
        $data = Validator::validate($request->all(), [
            'db_host' => 'required|max:190|regex:/^[A-Za-z0-9._-]+$/',
            'db_port' => 'required|int',
            'db_name' => 'required|max:64|regex:/^[A-Za-z0-9_]+$/',
            'db_user' => 'required|max:80',
            'db_pass' => 'nullable|max:200',
        ], ['db_host' => 'Database host', 'db_port' => 'Port', 'db_name' => 'Database name', 'db_user' => 'Database user', 'db_pass' => 'Database password']);

        $db = ['host' => $data['db_host'], 'port' => (int) $data['db_port'], 'name' => $data['db_name'],
            'user' => $data['db_user'], 'pass' => (string) ($request->input('db_pass') ?? '')];
        $result = Installer::testConnection($db);
        if (!$result['ok']) {
            throw new ValidationException(['db_host' => $result['error']], 'Could not connect to the database.');
        }
        if (!empty($result['has_tables'])) {
            throw new ValidationException(['db_name' => 'This database already contains a GST Calculator Pro installation. Use an empty database.'],
                'Database is not empty.');
        }
        Session::set('_install_db', $db);
        Session::flash('success', 'Connected to ' . $result['version'] . '.');
        return Response::redirect('/install/setup');
    }

    public function setupForm(Request $request): Response
    {
        $this->guard();
        if (!Session::get('_install_db')) {
            return Response::redirect('/install/database');
        }
        $scheme = is_https() ? 'https' : 'http';
        $host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        return $this->view('install/setup', [
            'title' => 'Install - Setup',
            'detectedUrl' => $scheme . '://' . $host . base_path_prefix(),
            'states' => IndianStates::all(),
            'https' => is_https(),
        ], 'layouts/plain');
    }

    public function run(Request $request): Response
    {
        $this->guard();
        $db = Session::get('_install_db');
        if (!$db) {
            return Response::redirect('/install/database');
        }
        $in = $request->all();
        $data = Validator::validate($in, [
            'app_url' => 'required|url|max:255',
            'company_name' => 'required|max:190',
            'legal_name' => 'nullable|max:190',
            'state_code' => 'required|state_code',
            'gstin' => 'nullable|gstin',
            'pan' => 'nullable|pan',
            'address_line1' => 'nullable|max:190',
            'city' => 'nullable|max:100',
            'pincode' => 'nullable|regex:/^[1-9][0-9]{5}$/',
            'phone' => 'nullable|max:20|regex:/^[0-9+ -]{6,20}$/',
            'company_email' => 'nullable|email',
            'admin_name' => 'required|max:120',
            'admin_email' => 'required|email',
            'password' => 'required|password',
            'password_confirmation' => 'required|same:password',
        ], ['state_code' => 'State', 'gstin' => 'GSTIN', 'pan' => 'PAN', 'password_confirmation' => 'Password confirmation']);

        $gstin = $data['gstin'] ? Gstin::normalize($data['gstin']) : null;
        if ($gstin !== null && substr($gstin, 0, 2) !== $data['state_code']) {
            throw new ValidationException(['gstin' => 'GSTIN state code (' . substr($gstin, 0, 2) . ') does not match the selected state.']);
        }

        Installer::install([
            'db' => $db,
            'app_url' => $data['app_url'],
            'force_https' => !empty($in['force_https']),
            'admin_name' => $data['admin_name'],
            'admin_email' => $data['admin_email'],
            'admin_password' => (string) $in['password'],
            'demo' => !empty($in['demo']),
            'company' => [
                'name' => $data['company_name'], 'legal_name' => $data['legal_name'], 'gstin' => $gstin,
                'pan' => $data['pan'] ? strtoupper($data['pan']) : null, 'state_code' => $data['state_code'],
                'address_line1' => $data['address_line1'], 'city' => $data['city'], 'pincode' => $data['pincode'],
                'phone' => $data['phone'], 'email' => $data['company_email'],
            ],
        ]);
        Session::forget('_install_db');
        Session::regenerate();

        return $this->view('install/done', [
            'title' => 'Installation complete',
            'basePath' => BASE_PATH,
        ], 'layouts/plain');
    }
}
