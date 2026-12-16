<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Models\GstRate;
use App\Services\GstCalculator;
use App\Services\Gstin;
use App\Services\Tools\ToolRegistry;

/** Free public GST tools. Nothing here reads or writes business data. */
final class PublicController extends Controller
{
    public function home(Request $request): Response
    {
        // Logged-in users go to their dashboard; visitors get the free calculator.
        if (Auth::check()) {
            return Response::redirect('/dashboard');
        }
        $active = GstRate::active();
        return $this->view('site/home', [
            'title' => brand(),
            'pageTitle' => brand() . ' - Free GST calculator, billing and accounting for India',
            'metaDescription' => 'Free GST calculator, GSTIN checker, invoice generator and business tools for India. Create a free account to save your GST calculations.',
            'rates' => array_values(array_filter($active, static fn (array $r) => !$r['is_legacy'])),
            'legacyRates' => array_values(array_filter($active, static fn (array $r) => $r['is_legacy'])),
            'toolCount' => array_sum(array_map('count', ToolRegistry::grouped())),
            'registrationOpen' => registration_open(),
            'loggedIn' => false,
            'fullWidth' => true,
            'scripts' => ['site-calculator.js'],
        ], 'layouts/site');
    }

    public function gstCalculator(Request $request): Response
    {
        $rates = array_values(array_filter(GstRate::active(), static fn (array $r) => !$r['is_legacy']));
        $legacy = array_values(array_filter(GstRate::active(), static fn (array $r) => $r['is_legacy']));
        return $this->view('site/gst_calculator', [
            'title' => 'Free GST Calculator',
            'rates' => $rates,
            'legacyRates' => $legacy,
            'loggedIn' => Auth::check(),
            'currentTool' => 'gst-calculator',
            'scripts' => ['site-calculator.js'],
        ], 'layouts/site');
    }

    public function calculate(Request $request): Response
    {
        $in = $request->all();
        // Public calculator: one item, no discount/cess inputs; both intra and inter splits are returned.
        $base = [
            'amount' => $in['amount'] ?? null,
            'rate' => $in['rate'] ?? null,
            'price_mode' => $in['price_mode'] ?? 'exclusive',
        ];
        $calc = new GstCalculator();
        $intra = $calc->calculateLine($base + ['supply_type' => 'intra']);
        $inter = $calc->calculateLine($base + ['supply_type' => 'inter']);
        return $this->ok(['result' => [
            'actual_amount' => $intra['taxable_value'],
            'gst_amount' => $intra['gst_amount'],
            'total_amount' => $intra['total'],
            'gst_rate' => $intra['gst_rate'],
            'half_rate' => $intra['cgst_rate'],
            'cgst' => $intra['cgst'],
            'sgst' => $intra['sgst'],
            'igst' => $inter['igst'],
            'igst_total_amount' => $inter['total'],
            'igst_actual_amount' => $inter['taxable_value'],
        ]]);
    }

    public function reverse(Request $request): Response
    {
        $result = (new GstCalculator())->taxableFromTax($request->input('gst_amount'), $request->input('rate'));
        return $this->ok(['result' => $result]);
    }

    public function gstin(Request $request, string $gstin): Response
    {
        return $this->ok(['result' => Gstin::inspect(substr($gstin, 0, 20))]);
    }
}
