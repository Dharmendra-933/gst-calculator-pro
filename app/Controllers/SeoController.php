<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Services\Tools\ToolRegistry;

/** robots.txt and sitemap.xml for the public pages. Private areas are disallowed and also send X-Robots-Tag: noindex. */
final class SeoController extends Controller
{
    public function robots(Request $request): Response
    {
        $base = base_path_prefix();
        $lines = ['User-agent: *'];
        foreach (['/dashboard', '/calculator', '/history', '/account', '/admin', '/api/', '/verify-email', '/reset-password', '/install', '/sales', '/purchases', '/receipts', '/payments', '/expenses', '/customers', '/suppliers', '/products', '/inventory', '/accounting', '/reports', '/gst/', '/company'] as $p) {
            $lines[] = 'Disallow: ' . $base . $p;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: ' . self::origin() . $base . '/sitemap.xml';
        return (new Response(implode("\n", $lines) . "\n"))->header('Content-Type', 'text/plain; charset=utf-8');
    }

    public function sitemap(Request $request): Response
    {
        $urls = ['/', '/free-gst-calculator', '/free-tools'];
        foreach (ToolRegistry::grouped() as $tools) {
            foreach ($tools as $t) {
                if ($t['kind'] !== 'link') {
                    $urls[] = $t['url'];
                }
            }
        }
        $origin = self::origin() . base_path_prefix();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (array_unique($urls) as $u) {
            $xml .= '  <url><loc>' . htmlspecialchars($origin . $u, ENT_XML1) . '</loc></url>' . "\n";
        }
        $xml .= "</urlset>\n";
        return (new Response($xml))->header('Content-Type', 'application/xml; charset=utf-8');
    }

    private static function origin(): string
    {
        $url = rtrim((string) Config::get('app.url'), '/');
        if ($url !== '' && preg_match('#^(https?://[^/]+)#i', $url, $m)) {
            return $m[1];
        }
        return (is_https() ? 'https' : 'http') . '://' . preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    }
}
