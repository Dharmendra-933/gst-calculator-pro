<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Models\GstRate;
use App\Services\Tools\Documents;
use App\Services\Tools\Input;
use App\Services\Tools\ToolRegistry;

/** Free public business tools (no login, nothing stored). */
final class FreeToolsController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('site/tools_index', [
            'title' => 'Free Business Tools for India',
            'groups' => ToolRegistry::grouped(),
            'loggedIn' => Auth::check(),
        ], 'layouts/site');
    }

    public function show(Request $request, string $slug): Response
    {
        $meta = ToolRegistry::find($slug);
        if ($meta === null) {
            throw new HttpException(404);
        }
        if ($meta['kind'] === 'link') {
            return Response::redirect($meta['link'], 301);
        }
        $data = ['title' => $meta['title'], 'tool' => $meta, 'loggedIn' => Auth::check(), 'currentTool' => $slug];
        switch ($meta['kind']) {
            case 'calc':
                $tool = ToolRegistry::tool($slug);
                return $this->view('site/tool_calc', $data + ['fields' => $tool->fields(), 'about' => $tool->about(), 'scripts' => ['tool-calc.js']], 'layouts/site');
            case 'doc':
                $rates = array_map(static fn ($r) => ['rate' => $r['rate'], 'legacy' => $r['is_legacy']], GstRate::active());
                $doc = Documents::config($slug) + ['gst_rates' => $rates];
                $scripts = !empty($doc['barcode']) ? ['vendor/JsBarcode.all.min.js', 'doc-builder.js'] : ['doc-builder.js'];
                return $this->view('site/tool_doc', $data + ['doc' => $doc, 'scripts' => $scripts], 'layouts/site');
            case 'barcode':
                return $this->view('site/tool_barcode', $data + ['scripts' => ['vendor/JsBarcode.all.min.js', 'barcode.js']], 'layouts/site');
        }
        throw new HttpException(404);
    }

    /** POST /api/public/tools/{slug} */
    public function compute(Request $request, string $slug): Response
    {
        $tool = ToolRegistry::tool($slug);
        if ($tool === null) {
            throw new HttpException(404);
        }
        $in = Input::clean($tool->fields(), $request->all());
        try {
            return $this->ok(['result' => $tool->compute($in)]);
        } catch (\InvalidArgumentException) {
            throw new ValidationException(['_' => 'These numbers are too large to calculate. Please use smaller values.']);
        }
    }

    /** POST /api/public/doc/{slug} */
    public function docTotals(Request $request, string $slug): Response
    {
        if (Documents::config($slug) === null) {
            throw new HttpException(404);
        }
        try {
            return $this->ok(['result' => Documents::totals($slug, $request->all())]);
        } catch (\InvalidArgumentException) {
            throw new ValidationException(['_' => 'These numbers are too large to calculate. Please use smaller values.']);
        }
    }
}
