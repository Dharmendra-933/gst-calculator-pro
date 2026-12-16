<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\GstRate;
use App\Services\IndianStates;

final class CalculatorController extends Controller
{
    public function basic(Request $request): Response
    {
        return $this->view('calculator/basic', ['title' => 'GST Calculator', 'rates' => GstRate::active(), 'scripts' => ['calculator.js']]);
    }

    public function advanced(Request $request): Response
    {
        $companyState = (string) Database::value('SELECT state_code FROM companies WHERE id = ?', [Auth::tenantId()]);
        return $this->view('calculator/advanced', [
            'title' => 'Advanced GST Calculator',
            'rates' => GstRate::active(),
            'states' => IndianStates::all(),
            'companyState' => $companyState,
            'scripts' => ['advanced.js'],
        ]);
    }

    public function gstin(Request $request): Response
    {
        return $this->view('calculator/gstin', ['title' => 'GSTIN Validator', 'scripts' => ['gstin.js']]);
    }
}
