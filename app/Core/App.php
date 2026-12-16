<?php
declare(strict_types=1);

namespace App\Core;

/** HTTP kernel: session, installer gate, HTTPS enforcement, routing, form-error handling. */
final class App
{
    public static function run(): void
    {
        $request = Request::capture();

        // HTTPS enforcement (enabled by the installer when it was run over HTTPS).
        if (Config::get('app.force_https') && !is_https()) {
            $host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
            (new Response('', 301))->header('Location', 'https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'))->send();
            return;
        }

        Session::start();
        $GLOBALS['__old_input'] = Session::pullOld();
        $GLOBALS['__errors'] = $_SESSION['_errors'] ?? [];
        unset($_SESSION['_errors']);

        $installed = Config::isInstalled();
        if (!$installed && !str_starts_with($request->path, '/install')) {
            Response::redirect('/install')->send();
            return;
        }

        $router = new Router();
        (require BASE_PATH . '/app/routes.php')($router, $installed);

        try {
            $response = $router->dispatch($request);
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                throw $e;
            }
            // Classic form post: keep input + errors, go back.
            $_SESSION['_errors'] = $e->getErrors();
            Session::flashInput($request->all());
            Session::flash('error', $e->getMessage());
            $response = Response::redirect(self::backPath($request));
        }
        $response->send();
    }

    private static function backPath(Request $request): string
    {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === parse_url('//' . $host, PHP_URL_HOST)) {
            $path = (string) parse_url($ref, PHP_URL_PATH);
            $base = base_path_prefix();
            if ($base !== '' && str_starts_with($path, $base)) {
                $path = substr($path, strlen($base));
            }
            $q = parse_url($ref, PHP_URL_QUERY);
            return ($path ?: '/') . ($q ? '?' . $q : '');
        }
        return $request->path;
    }
}
