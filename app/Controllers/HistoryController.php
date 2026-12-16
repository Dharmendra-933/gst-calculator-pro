<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\CalculationHistory;

final class HistoryController extends Controller
{
    public function index(Request $request): Response
    {
        [$page, $perPage, $offset] = $this->paging($request, 25);
        $type = $request->query('type');
        $q = $request->query('q');
        $data = CalculationHistory::paginate($perPage, $offset, is_string($type) ? $type : null, is_string($q) ? $q : null);
        return $this->view('history/index', [
            'title' => 'Calculation history',
            'rows' => $data['rows'],
            'total' => $data['total'],
            'page' => $page,
            'perPage' => $perPage,
            'type' => is_string($type) ? $type : '',
            'q' => is_string($q) ? $q : '',
            'types' => CalculationHistory::TYPES,
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $row = CalculationHistory::find((int) $id);
        if (!$row) {
            throw new HttpException(404);
        }
        return $this->view('history/show', ['title' => 'Calculation #' . (int) $id, 'row' => $row, 'types' => CalculationHistory::TYPES]);
    }

    public function destroy(Request $request, string $id): Response
    {
        $row = CalculationHistory::find((int) $id);
        if (!$row) {
            throw new HttpException(404);
        }
        CalculationHistory::delete((int) $id);
        Audit::log('calculation.deleted', 'calculation_history', (int) $id, ['title' => $row['title'], 'total' => $row['total_amount']]);
        return $this->back('/history', 'success', 'Calculation deleted.');
    }

    /** Memory-efficient CSV export (streams in chunks). */
    public function exportCsv(Request $request): Response
    {
        $type = $request->query('type');
        $q = $request->query('q');
        $fh = fopen('php://temp', 'w+');
        fwrite($fh, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens it correctly
        fputcsv($fh, ['ID', 'Date', 'Type', 'Title', 'Taxable value', 'Tax', 'Total', 'User'], ',', '"', '\\');
        CalculationHistory::eachChunk(static function (array $rows) use ($fh): void {
            foreach ($rows as $r) {
                fputcsv($fh, [$r['id'], $r['created_at'], CalculationHistory::TYPES[$r['calc_type']] ?? $r['calc_type'],
                    self::csvSafe((string) $r['title']), $r['taxable_value'], $r['tax_amount'], $r['total_amount'], self::csvSafe((string) $r['user_name'])],
                    ',', '"', '\\');
            }
        }, is_string($type) ? $type : null, is_string($q) ? $q : null);
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);
        return Response::download($csv, 'calculation-history-' . date('Ymd-His') . '.csv', 'text/csv; charset=utf-8');
    }

    /** Neutralise spreadsheet formula injection. */
    private static function csvSafe(string $v): string
    {
        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }
}
