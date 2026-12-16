<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

abstract class Controller
{
    protected function view(string $template, array $data = [], ?string $layout = 'layouts/app', int $status = 200): Response
    {
        $shared = [
            'authUser' => Auth::user(),
            'companies' => Auth::check() ? Auth::companies() : [],
            'currentCompanyId' => Auth::companyId(),
            'currentRole' => $_SESSION['_role'] ?? null,
            'flash' => Session::pullFlash(),
            'errors' => $GLOBALS['__errors'] ?? [],
            'title' => $data['title'] ?? brand(),
        ];
        return Response::html(View::render($template, array_merge($shared, $data), $layout), $status);
    }

    protected function ok(array $data = [], int $status = 200): Response
    {
        return Response::json(['ok' => true] + $data, $status);
    }

    protected function back(string $fallback, string $type = '', string $message = ''): Response
    {
        if ($message !== '') {
            Session::flash($type ?: 'success', $message);
        }
        return Response::redirect($fallback);
    }

    /** Server-side pagination parameters. */
    protected function paging(\App\Core\Request $request, int $perPage = 25): array
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(5, (int) $request->query('per_page', $perPage)));
        return [$page, $perPage, ($page - 1) * $perPage];
    }
}
