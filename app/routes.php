<?php
declare(strict_types=1);

use App\Controllers\Api\GstApiController;
use App\Controllers\Api\HistoryApiController;
use App\Controllers\AccountController;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\SeoController;
use App\Controllers\CalculatorController;
use App\Controllers\CompanyController;
use App\Controllers\AccountingController;
use App\Controllers\CustomerController;
use App\Controllers\GstController;
use App\Controllers\MoneyController;
use App\Controllers\ProductController;
use App\Controllers\PurchaseController;
use App\Controllers\SaleController;
use App\Controllers\SupplierController;
use App\Controllers\DashboardController;
use App\Controllers\FreeToolsController;
use App\Controllers\HistoryController;
use App\Controllers\InstallController;
use App\Controllers\PublicController;
use App\Controllers\RegisterController;
use App\Core\Router;

/**
 * Central route table. Middleware names map to App\Middleware\<Name>;
 * "RequirePermission:x.y" passes an argument.
 */
return static function (Router $r, bool $installed): void {
    if (!$installed) {
        $r->group('/install', ['VerifyCsrf'], static function (Router $r): void {
            $r->get('', [InstallController::class, 'requirements']);
            $r->get('/database', [InstallController::class, 'databaseForm']);
            $r->post('/database', [InstallController::class, 'saveDatabase']);
            $r->get('/setup', [InstallController::class, 'setupForm']);
            $r->post('/run', [InstallController::class, 'run']);
        });
        return;
    }
    // Installed: the wizard routes are not registered at all (installer locked).

    // Public, free tools (no login). Calculations only: nothing is stored, so no CSRF/session data needed.
    $r->get('/', [PublicController::class, 'home']);
    $r->get('/free-gst-calculator', [PublicController::class, 'gstCalculator']);
    $r->get('/free-tools', [FreeToolsController::class, 'index']);
    $r->get('/robots.txt', [SeoController::class, 'robots']);
    $r->get('/sitemap.xml', [SeoController::class, 'sitemap']);
    $r->get('/free-tools/{slug}', [FreeToolsController::class, 'show']);
    $r->group('/api/public', ['PublicThrottle'], static function (Router $r): void {
        $r->post('/tools/{slug}', [FreeToolsController::class, 'compute']);
        $r->post('/doc/{slug}', [FreeToolsController::class, 'docTotals']);
        $r->post('/gst/calculate', [PublicController::class, 'calculate']);
        $r->post('/gst/reverse', [PublicController::class, 'reverse']);
        $r->get('/gst/gstin/{gstin}', [PublicController::class, 'gstin']);
    });

    $r->group('', ['VerifyCsrf', 'Guest'], static function (Router $r): void {
        $r->get('/login', [AuthController::class, 'loginForm']);
        $r->post('/login', [AuthController::class, 'login']);
        $r->get('/register', [RegisterController::class, 'form']);
        $r->post('/register', [RegisterController::class, 'store']);
        $r->get('/forgot-password', [AuthController::class, 'forgotForm']);
        $r->post('/forgot-password', [AuthController::class, 'forgot']);
        $r->get('/reset-password/{token}', [AuthController::class, 'resetForm']);
        $r->post('/reset-password', [AuthController::class, 'reset']);
    });

    $r->group('', ['VerifyCsrf', 'Authenticate'], static function (Router $r): void {
        $r->post('/logout', [AuthController::class, 'logout']);
        $r->get('/account/password', [AuthController::class, 'passwordForm']);
        $r->post('/account/password', [AuthController::class, 'changePassword']);
        $r->post('/company/switch', [CompanyController::class, 'switch']);
        $r->post('/account/notifications', [AccountController::class, 'notifications']);
        $r->get('/verify-email', [AccountController::class, 'verifyNotice']);
        $r->post('/verify-email/resend', [AccountController::class, 'resendVerification']);
    });
    // Verification links work whether or not the user is logged in on this device.
    $r->get('/verify-email/{token}', [AccountController::class, 'verify']);

    $r->group('/admin', ['VerifyCsrf', 'Authenticate', 'RequireSuperAdmin'], static function (Router $r): void {
        $r->get('', [AdminController::class, 'index']);
        $r->get('/settings', [AdminController::class, 'settings']);
        $r->post('/settings', [AdminController::class, 'saveSettings']);
        $r->get('/mail', [AdminController::class, 'mail']);
        $r->post('/mail', [AdminController::class, 'saveMail']);
        $r->post('/mail/test', [AdminController::class, 'testMail']);
        $r->get('/cron', [AdminController::class, 'cron']);
        $r->get('/backups', [AdminController::class, 'backups']);
        $r->post('/backups', [AdminController::class, 'createBackup']);
        $r->get('/backups/{id}/download', [AdminController::class, 'downloadBackup']);
        $r->post('/backups/{id}/delete', [AdminController::class, 'deleteBackup']);
        $r->get('/updates', [AdminController::class, 'updates']);
        $r->post('/updates', [AdminController::class, 'runUpdates']);
        $r->get('/logs', [AdminController::class, 'logs']);
    });

    $r->group('', ['VerifyCsrf', 'Authenticate', 'EnsureEmailVerified', 'RequireCompany'], static function (Router $r): void {
        $r->get('/dashboard', [DashboardController::class, 'index'], ['RequirePermission:dashboard.view']);
        $r->get('/calculator', [CalculatorController::class, 'basic'], ['RequirePermission:calculator.use']);
        $r->get('/calculator/advanced', [CalculatorController::class, 'advanced'], ['RequirePermission:calculator.use']);
        $r->get('/calculator/gstin', [CalculatorController::class, 'gstin'], ['RequirePermission:calculator.use']);
        $r->get('/history', [HistoryController::class, 'index'], ['RequirePermission:calculator.history']);
        $r->get('/history/export.csv', [HistoryController::class, 'exportCsv'], ['RequirePermission:calculator.history']);
        $r->get('/history/{id}', [HistoryController::class, 'show'], ['RequirePermission:calculator.history']);
        $r->post('/history/{id}/delete', [HistoryController::class, 'destroy'], ['RequirePermission:calculator.history_delete']);

        // Business profile
        $r->get('/company/profile', [CompanyController::class, 'profile'], ['RequirePermission:settings.manage']);
        $r->post('/company/profile', [CompanyController::class, 'saveProfile'], ['RequirePermission:settings.manage']);

        // Customers and suppliers
        foreach (['/customers' => [CustomerController::class, 'customers'], '/suppliers' => [SupplierController::class, 'suppliers']] as $path => [$ctl, $perm]) {
            $r->get($path, [$ctl, 'index'], ["RequirePermission:$perm.view"]);
            $r->get("$path/new", [$ctl, 'create'], ["RequirePermission:$perm.create"]);
            $r->post($path, [$ctl, 'store'], ["RequirePermission:$perm.create"]);
            $r->get("$path/{id}", [$ctl, 'show'], ["RequirePermission:$perm.view"]);
            $r->get("$path/{id}/edit", [$ctl, 'edit'], ["RequirePermission:$perm.edit"]);
            $r->post("$path/{id}", [$ctl, 'update'], ["RequirePermission:$perm.edit"]);
            $r->post("$path/{id}/delete", [$ctl, 'destroy'], ["RequirePermission:$perm.delete"]);
        }

        // Products, services and stock
        $r->get('/products', [ProductController::class, 'index'], ['RequirePermission:products.view']);
        $r->get('/products/new', [ProductController::class, 'create'], ['RequirePermission:products.create']);
        $r->post('/products', [ProductController::class, 'store'], ['RequirePermission:products.create']);
        $r->get('/products/lookup', [ProductController::class, 'lookup'], ['RequirePermission:products.view']);
        $r->get('/products/{id}/edit', [ProductController::class, 'edit'], ['RequirePermission:products.edit']);
        $r->post('/products/{id}', [ProductController::class, 'update'], ['RequirePermission:products.edit']);
        $r->post('/products/{id}/delete', [ProductController::class, 'destroy'], ['RequirePermission:products.delete']);
        $r->get('/products/{id}/stock', [ProductController::class, 'movements'], ['RequirePermission:inventory.view']);
        $r->post('/products/{id}/adjust', [ProductController::class, 'adjust'], ['RequirePermission:inventory.adjust']);
        $r->get('/inventory', [ProductController::class, 'stock'], ['RequirePermission:inventory.view']);

        // Sales invoices and purchase bills
        foreach (['/sales' => [SaleController::class, 'sales'], '/purchases' => [PurchaseController::class, 'purchases']] as $path => [$ctl, $perm]) {
            $r->get($path, [$ctl, 'index'], ["RequirePermission:$perm.view"]);
            $r->get("$path/new", [$ctl, 'create'], ["RequirePermission:$perm.create"]);
            $r->post($path, [$ctl, 'store'], ["RequirePermission:$perm.create"]);
            $r->get("$path/{id}", [$ctl, 'show'], ["RequirePermission:$perm.view"]);
            $r->get("$path/{id}/edit", [$ctl, 'edit'], ["RequirePermission:$perm.edit"]);
            $r->post("$path/{id}", [$ctl, 'update'], ["RequirePermission:$perm.edit"]);
            $r->post("$path/{id}/finalize", [$ctl, 'finalize'], ["RequirePermission:$perm.create"]);
            $r->post("$path/{id}/cancel", [$ctl, 'cancel'], ["RequirePermission:$perm.cancel"]);
            $r->post("$path/{id}/delete", [$ctl, 'destroy'], ["RequirePermission:$perm.edit"]);
        }
        $r->get('/sales/{id}/einvoice.json', [SaleController::class, 'einvoice'], ['RequirePermission:gst.einvoice']);

        // Receipts, payments and expenses
        $r->get('/receipts', [MoneyController::class, 'receipts'], ['RequirePermission:payments.view']);
        $r->get('/receipts/new', [MoneyController::class, 'newReceipt'], ['RequirePermission:payments.create']);
        $r->post('/receipts', [MoneyController::class, 'storeReceipt'], ['RequirePermission:payments.create']);
        $r->post('/receipts/{id}/cancel', [MoneyController::class, 'cancelReceipt'], ['RequirePermission:payments.delete']);
        $r->get('/payments', [MoneyController::class, 'payments'], ['RequirePermission:payments.view']);
        $r->get('/payments/new', [MoneyController::class, 'newPayment'], ['RequirePermission:payments.create']);
        $r->post('/payments', [MoneyController::class, 'storePayment'], ['RequirePermission:payments.create']);
        $r->post('/payments/{id}/cancel', [MoneyController::class, 'cancelPayment'], ['RequirePermission:payments.delete']);
        $r->get('/expenses', [MoneyController::class, 'expenses'], ['RequirePermission:expenses.view']);
        $r->get('/expenses/new', [MoneyController::class, 'newExpense'], ['RequirePermission:expenses.create']);
        $r->post('/expenses', [MoneyController::class, 'storeExpense'], ['RequirePermission:expenses.create']);
        $r->post('/expenses/{id}/cancel', [MoneyController::class, 'cancelExpense'], ['RequirePermission:expenses.delete']);

        // Accounting and reports
        $r->get('/accounting/accounts', [AccountingController::class, 'accounts'], ['RequirePermission:accounting.view']);
        $r->post('/accounting/accounts', [AccountingController::class, 'storeAccount'], ['RequirePermission:accounting.journal']);
        $r->get('/accounting/journals', [AccountingController::class, 'journals'], ['RequirePermission:accounting.view']);
        $r->get('/accounting/journals/new', [AccountingController::class, 'newJournal'], ['RequirePermission:accounting.journal']);
        $r->post('/accounting/journals', [AccountingController::class, 'storeJournal'], ['RequirePermission:accounting.journal']);
        $r->post('/accounting/journals/{id}/reverse', [AccountingController::class, 'reverseJournal'], ['RequirePermission:accounting.journal']);
        $r->get('/accounting/ledger', [AccountingController::class, 'ledger'], ['RequirePermission:accounting.view']);
        $r->get('/accounting/trial-balance', [AccountingController::class, 'trialBalance'], ['RequirePermission:accounting.view']);
        $r->get('/accounting/profit-loss', [AccountingController::class, 'profitLoss'], ['RequirePermission:accounting.view']);
        $r->get('/accounting/balance-sheet', [AccountingController::class, 'balanceSheet'], ['RequirePermission:accounting.view']);
        $r->get('/accounting/cash-flow', [AccountingController::class, 'cashFlow'], ['RequirePermission:accounting.view']);
        $r->get('/reports', [AccountingController::class, 'reports'], ['RequirePermission:reports.view']);

        // GST returns data
        $r->get('/gst/gstr1', [GstController::class, 'gstr1'], ['RequirePermission:gst.view']);
        $r->get('/gst/gstr1/{section}.csv', [GstController::class, 'gstr1Csv'], ['RequirePermission:gst.returns']);
        $r->get('/gst/gstr3b', [GstController::class, 'gstr3b'], ['RequirePermission:gst.view']);
        $r->get('/gst/itc', [GstController::class, 'itc'], ['RequirePermission:gst.view']);
    });

    // JSON API v1 (session-authenticated; CSRF header required for writes).
    $r->group('/api/v1', ['Authenticate', 'VerifyCsrf', 'EnsureEmailVerified', 'RequireCompany'], static function (Router $r): void {
        $r->get('/gst/rates', [GstApiController::class, 'rates'], ['RequirePermission:calculator.use']);
        $r->get('/gst/states', [GstApiController::class, 'states'], ['RequirePermission:calculator.use']);
        $r->post('/gst/calculate', [GstApiController::class, 'calculate'], ['RequirePermission:calculator.use']);
        $r->post('/gst/calculate-invoice', [GstApiController::class, 'calculateInvoice'], ['RequirePermission:calculator.use']);
        $r->post('/gst/reverse', [GstApiController::class, 'reverse'], ['RequirePermission:calculator.use']);
        $r->post('/gst/supply-type', [GstApiController::class, 'supplyType'], ['RequirePermission:calculator.use']);
        $r->get('/gst/gstin/{gstin}', [GstApiController::class, 'gstin'], ['RequirePermission:calculator.use']);
        $r->get('/history', [HistoryApiController::class, 'index'], ['RequirePermission:calculator.history']);
        $r->post('/history', [HistoryApiController::class, 'store'], ['RequirePermission:calculator.history']);
        $r->delete('/history/{id}', [HistoryApiController::class, 'destroy'], ['RequirePermission:calculator.history_delete']);
    });
};
