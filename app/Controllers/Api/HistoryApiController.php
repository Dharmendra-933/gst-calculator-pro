<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Models\CalculationHistory;
use App\Services\GstCalculator;

final class HistoryApiController extends Controller
{
    public function index(Request $request): Response
    {
        [$page, $perPage, $offset] = $this->paging($request, 20);
        $data = CalculationHistory::paginate($perPage, $offset, $request->query('type'), $request->query('q'));
        return $this->ok($data + ['page' => $page, 'per_page' => $perPage]);
    }

    /**
     * Save a calculation. The client sends only the INPUT; the server recomputes the
     * result so stored history can never contain client-manipulated figures.
     */
    public function store(Request $request): Response
    {
        $in = $request->all();
        $type = (string) ($in['type'] ?? '');
        $input = $in['input'] ?? null;
        if (!is_array($input)) {
            throw new ValidationException(['input' => 'Calculation input is required.']);
        }
        $title = isset($in['title']) ? trim((string) $in['title']) : null;
        $calc = new GstCalculator();

        switch ($type) {
            case 'gst_line':
                $result = $calc->calculateLine($input);
                $id = CalculationHistory::create($type, $title, $input, $result, $result['taxable_value'], $result['total_tax'], $result['total']);
                break;
            case 'gst_invoice':
                $supply = (string) ($input['supply_type'] ?? '');
                if (!in_array($supply, ['intra', 'inter'], true) || !is_array($input['items'] ?? null)) {
                    throw new ValidationException(['input' => 'Invalid multi-item input.']);
                }
                $result = $calc->calculateInvoice($input['items'], $supply,
                    filter_var($input['ut'] ?? false, FILTER_VALIDATE_BOOLEAN), filter_var($input['round_off'] ?? true, FILTER_VALIDATE_BOOLEAN));
                $t = $result['totals'];
                $id = CalculationHistory::create($type, $title, $input, $result, $t['taxable_value'], $t['total_tax'], $t['grand_total']);
                break;
            case 'gst_reverse':
                $result = $calc->taxableFromTax($input['gst_amount'] ?? null, $input['rate'] ?? null);
                $id = CalculationHistory::create($type, $title, $input, $result, $result['taxable_value'], $result['gst_amount'], $result['total']);
                break;
            default:
                throw new ValidationException(['type' => 'Unknown calculation type.']);
        }
        return $this->ok(['id' => $id, 'result' => $result], 201);
    }

    public function destroy(Request $request, string $id): Response
    {
        $row = CalculationHistory::find((int) $id);
        if (!$row || !CalculationHistory::delete((int) $id)) {
            throw new HttpException(404);
        }
        Audit::log('calculation.deleted', 'calculation_history', (int) $id, ['title' => $row['title'], 'total' => $row['total_amount']]);
        return $this->ok();
    }
}
