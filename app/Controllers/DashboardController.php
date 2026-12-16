<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\CalculationHistory;
use App\Models\GstRate;
use App\Services\GstCalendar;
use App\Services\IndianStates;

final class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $company = Database::fetch('SELECT id, name, legal_name, gstin, state_code, city FROM companies WHERE id = ?', [Auth::tenantId()]);
        $recent = Auth::can('calculator.history') ? CalculationHistory::paginate(5, 0)['rows'] : [];
        $stats = Auth::can('calculator.history') ? CalculationHistory::stats() : [];
        $daily = Auth::can('calculator.history') ? CalculationHistory::daily(14) : [];
        $today = new \DateTimeImmutable('today');
        $deadlines = GstCalendar::upcoming($today, (string) ($company['state_code'] ?? ''), 6);
        foreach ($deadlines as &$d) {
            $d['days'] = GstCalendar::daysUntil($today, $d['date']);
        }
        unset($d);
        return $this->view('dashboard/index', [
            'title' => 'Dashboard',
            'company' => $company,
            'stateName' => $company ? IndianStates::name((string) $company['state_code']) : null,
            'recent' => $recent,
            'stats' => $stats,
            'daily' => $daily,
            'deadlines' => $deadlines,
            'rates' => array_values(array_filter(GstRate::active(), static fn (array $r) => !$r['is_legacy'])),
            'scripts' => ['dashboard.js'],
        ]);
    }
}
