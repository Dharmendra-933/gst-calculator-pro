<?php
declare(strict_types=1);

namespace App\Services\Tools;

/**
 * Catalogue of free public tools, grouped by category.
 * kind: calc (Tool class), doc (Documents config), barcode (client-side), link (existing page).
 */
final class ToolRegistry
{
    private const TOOLS = [
        'Billing' => [
            'invoice-generator' => ['Invoice Generator', 'doc', null, 'Create a GST tax invoice with CGST/SGST or IGST, then print it or save it as PDF.'],
            'quote-generator' => ['Quotation Generator', 'doc', null, 'Prepare a professional quotation with GST for your customer.'],
            'receipt-generator' => ['Receipt Generator', 'doc', null, 'Issue a payment receipt with the amount in words.'],
            'revenue-forecaster' => ['Revenue Forecaster', 'calc', RevenueForecaster::class, 'Project monthly revenue, expenses and profit.'],
        ],
        'Finance & Payroll' => [
            'gst-calculator' => ['GST Calculator', 'link', '/free-gst-calculator', 'Add or remove GST and see the CGST, SGST and IGST split.'],
            'income-tax-calculator' => ['Income Tax Calculator', 'calc', IncomeTaxCalculator::class, 'Compare tax under the new and old regimes for FY 2026-27.'],
            'salary-calculator' => ['Salary (In-hand) Calculator', 'calc', SalaryCalculator::class, 'Convert CTC into monthly take-home pay after PF, PT and TDS.'],
            'payslip-generator' => ['Payslip Generator', 'doc', null, 'Make a printable monthly payslip with earnings and deductions.'],
            'hra-calculator' => ['HRA Exemption Calculator', 'calc', HraCalculator::class, 'Find how much of your HRA is tax-free.'],
            'gratuity-calculator' => ['Gratuity Calculator', 'calc', GratuityCalculator::class, 'Work out gratuity under the new labour codes.'],
            'bonus-calculator' => ['Statutory Bonus Calculator', 'calc', BonusCalculator::class, 'Calculate statutory bonus under the Code on Wages.'],
            'eps-pension-calculator' => ['EPS Pension Calculator', 'calc', EpsPensionCalculator::class, 'Estimate your EPFO monthly pension.'],
            'nps-calculator' => ['NPS Calculator', 'calc', NpsCalculator::class, 'Project your NPS corpus, lump sum and monthly pension.'],
            'project-cost-estimator' => ['Project Cost Estimator', 'doc', null, 'Estimate project cost with labour, materials, overhead and GST.'],
            'profit-and-loss-template' => ['Profit & Loss Template', 'doc', null, 'Fill in and print a profit and loss statement.'],
            'balance-sheet-template' => ['Balance Sheet Template', 'doc', null, 'Prepare a balance sheet that checks itself.'],
            'cash-flow-template' => ['Cash Flow Template', 'doc', null, 'Build a cash flow statement for any period.'],
        ],
        'Inventory' => [
            'sku-generator' => ['SKU Generator', 'calc', SkuGenerator::class, 'Generate consistent SKU codes for product variants.'],
            'purchase-order-generator' => ['Purchase Order Generator', 'doc', null, 'Create a GST purchase order for your vendor.'],
            'reorder-point-calculator' => ['Reorder Point Calculator', 'calc', ReorderPointCalculator::class, 'Know when to reorder, including safety stock.'],
            'eoq-calculator' => ['Economic Order Quantity Calculator', 'calc', EoqCalculator::class, 'Find the order size with the lowest total cost.'],
            'break-even-calculator' => ['Break-even Point Calculator', 'calc', BreakEvenCalculator::class, 'Units and revenue needed to cover your costs.'],
            'inventory-turnover-calculator' => ['Inventory Turnover Ratio Calculator', 'calc', InventoryTurnoverCalculator::class, 'How fast your stock sells.'],
            'packing-slip-generator' => ['Packing Slip Generator', 'doc', null, 'List what is inside each shipment.'],
            'barcode-generator' => ['Barcode Generator', 'barcode', null, 'Create EAN-13, UPC, Code 128 and other barcodes.'],
            'shipping-label-generator' => ['Shipping Label Generator', 'doc', null, 'Print shipping labels with a tracking barcode.'],
            'wholesale-price-calculator' => ['Wholesale Price Calculator', 'calc', WholesalePriceCalculator::class, 'Set wholesale and retail prices with markup and GST.'],
        ],
        'Expense' => [
            'expense-report-generator' => ['Expense Report Generator', 'doc', null, 'Claim business expenses with a printable report.'],
            'per-diem-calculator' => ['Per Diem Calculator', 'calc', PerDiemCalculator::class, 'Travel allowance for meals, lodging and incidentals.'],
        ],
    ];

    /** @return array<string, list<array{slug:string,title:string,kind:string,summary:string,url:string}>> */
    public static function grouped(): array
    {
        $out = [];
        foreach (self::TOOLS as $cat => $tools) {
            foreach ($tools as $slug => $t) {
                $out[$cat][] = ['slug' => $slug, 'title' => $t[0], 'kind' => $t[1], 'summary' => $t[3],
                    'url' => $t[1] === 'link' ? $t[2] : '/free-tools/' . $slug];
            }
        }
        return $out;
    }

    /** @return array{slug:string,title:string,kind:string,class:?string,summary:string,category:string}|null */
    public static function find(string $slug): ?array
    {
        foreach (self::TOOLS as $cat => $tools) {
            if (isset($tools[$slug])) {
                $t = $tools[$slug];
                return ['slug' => $slug, 'title' => $t[0], 'kind' => $t[1], 'class' => $t[1] === 'calc' ? $t[2] : null,
                    'link' => $t[1] === 'link' ? $t[2] : null, 'summary' => $t[3], 'category' => $cat];
            }
        }
        return null;
    }

    public static function tool(string $slug): ?Tool
    {
        $t = self::find($slug);
        return ($t && $t['class']) ? new $t['class']() : null;
    }
}
