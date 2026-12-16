<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\GstRate;
use App\Services\GstCalculator;
use App\Services\Gstin;
use App\Services\IndianStates;

/** JSON endpoints for GST calculations. All maths happens here, on the server. */
final class GstApiController extends Controller
{
    public function rates(Request $request): Response
    {
        return $this->ok(['rates' => GstRate::active()]);
    }

    public function states(Request $request): Response
    {
        $out = [];
        foreach (IndianStates::all() as $code => $name) {
            $out[] = ['code' => $code, 'name' => $name, 'utgst' => IndianStates::isUnionTerritoryWithoutLegislature($code)];
        }
        return $this->ok(['states' => $out]);
    }

    public function calculate(Request $request): Response
    {
        $result = (new GstCalculator())->calculateLine($request->all());
        return $this->ok(['result' => $result]);
    }

    public function calculateInvoice(Request $request): Response
    {
        $in = $request->all();
        $data = Validator::validate($in, ['supply_type' => 'required|in:intra,inter', 'items' => 'required|array']);
        $result = (new GstCalculator())->calculateInvoice(
            $data['items'],
            $data['supply_type'],
            filter_var($in['ut'] ?? false, FILTER_VALIDATE_BOOLEAN),
            filter_var($in['round_off'] ?? true, FILTER_VALIDATE_BOOLEAN)
        );
        return $this->ok(['result' => $result]);
    }

    public function reverse(Request $request): Response
    {
        $result = (new GstCalculator())->taxableFromTax($request->input('gst_amount'), $request->input('rate'));
        return $this->ok(['result' => $result]);
    }

    public function supplyType(Request $request): Response
    {
        $data = Validator::validate($request->all(), [
            'supplier_state' => 'required|state_code',
            'place_of_supply' => 'required|state_code',
        ], ['supplier_state' => 'Supplier state', 'place_of_supply' => 'Place of supply']);
        $sez = filter_var($request->input('sez_or_export', false), FILTER_VALIDATE_BOOLEAN);
        return $this->ok(['result' => GstCalculator::supplyTypeFor($data['supplier_state'], $data['place_of_supply'], $sez)]);
    }

    public function gstin(Request $request, string $gstin): Response
    {
        return $this->ok(['result' => Gstin::inspect(substr($gstin, 0, 20))]);
    }
}
