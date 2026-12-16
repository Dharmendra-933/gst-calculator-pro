<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Database;
use App\Core\Response;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Services\Billing;
use App\Services\IndianStates;

final class CompanyController extends Controller
{
    /** Switch the active company (membership is verified in Auth::switchCompany). */
    public function switch(Request $request): Response
    {
        $id = (int) $request->input('company_id', 0);
        Auth::switchCompany($id);
        Audit::log('company.switched', 'company', $id);
        return $this->back('/dashboard', 'success', 'Company switched.');
    }

    /** Business profile shown on invoices (name, GSTIN, address). */
    public function profile(Request $request): Response
    {
        return $this->view('company/profile', ['title' => 'Business profile', 'c' => Billing::company(), 'states' => IndianStates::all()]);
    }

    public function saveProfile(Request $request): Response
    {
        $c = Billing::company();
        $in = $request->all();
        $in['gstin'] = strtoupper(trim((string) ($in['gstin'] ?? '')));
        $d = Validator::validate($in, [
            'name' => 'required|string|minlen:2|max:190',
            'legal_name' => 'nullable|string|max:190',
            'gstin' => 'nullable|gstin',
            'address_line1' => 'nullable|string|max:190',
            'address_line2' => 'nullable|string|max:190',
            'city' => 'nullable|string|max:100',
            'pincode' => 'nullable|regex:/^[1-9][0-9]{5}$/',
            'phone' => 'nullable|regex:/^[0-9+\- ]{6,20}$/',
            'email' => 'nullable|email',
        ], ['gstin' => 'GSTIN', 'pincode' => 'PIN code', 'address_line1' => 'Address']);
        // The state decides CGST/SGST vs IGST on every document, so it follows the GSTIN and cannot be changed here.
        if ($d['gstin'] && substr((string) $d['gstin'], 0, 2) !== $c['state_code']) {
            throw new ValidationException(['gstin' => 'This GSTIN is for state ' . substr((string) $d['gstin'], 0, 2) . ', but the business is registered in ' . $c['state_code'] . '.']);
        }
        $row = ['name' => $d['name'], 'legal_name' => $d['legal_name'], 'gstin' => $d['gstin'] ?: null, 'pan' => $d['gstin'] ? substr((string) $d['gstin'], 2, 10) : $c['pan'],
            'address_line1' => $d['address_line1'], 'address_line2' => $d['address_line2'], 'city' => $d['city'], 'pincode' => $d['pincode'],
            'phone' => $d['phone'], 'email' => $d['email']];
        Database::update('companies', $row, 'id = :id', ['id' => Auth::tenantId()]);
        Audit::log('company.profile_updated', 'company', Auth::tenantId(), array_intersect_key($c, $row), $row);
        return $this->back('/company/profile', 'success', 'Business profile saved.');
    }
}
