<?php
$groups = [
    'billing' => ['/sales' => ['Sales invoices', 'sales.view'], '/purchases' => ['Purchase bills', 'purchases.view'], '/receipts' => ['Receipts', 'payments.view'],
        '/payments' => ['Payments', 'payments.view'], '/expenses' => ['Expenses', 'expenses.view']],
    'masters' => ['/customers' => ['Customers', 'customers.view'], '/suppliers' => ['Suppliers', 'suppliers.view'], '/products' => ['Products & services', 'products.view'],
        '/inventory' => ['Stock summary', 'inventory.view']],
    'accounts' => ['/reports' => ['Overview', 'reports.view'], '/accounting/profit-loss' => ['Profit & loss', 'accounting.view'],
        '/accounting/balance-sheet' => ['Balance sheet', 'accounting.view'], '/accounting/cash-flow' => ['Cash flow', 'accounting.view'],
        '/accounting/trial-balance' => ['Trial balance', 'accounting.view'], '/accounting/ledger' => ['Ledger', 'accounting.view'],
        '/accounting/journals' => ['Journal', 'accounting.view'], '/accounting/accounts' => ['Chart of accounts', 'accounting.view']],
    'gst' => ['/gst/gstr1' => ['GSTR-1 data', 'gst.view'], '/gst/gstr3b' => ['GSTR-3B summary', 'gst.view'], '/gst/itc' => ['ITC register', 'gst.view']],
];
$meta = [
    'billing' => ['Billing', 'Invoices, bills, receipts and expenses', '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6M9 16h3"/>'],
    'masters' => ['Inventory & parties', 'Customers, suppliers, products and stock', '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/>'],
    'accounts' => ['Reports & accounts', 'Double-entry books and financial statements', '<path d="M4 20V4M4 20h16"/><path d="m7 15 4-4 3 3 5-6"/>'],
    'gst' => ['GST returns data', 'Figures prepared from your finalized documents', '<path d="m6 18 12-12"/><circle cx="7.5" cy="7.5" r="2"/><circle cx="16.5" cy="16.5" r="2"/>'],
];
[$mName, $mDesc, $mIcon] = $meta[$group];
?>
<div class="module-bar">
  <div class="module-id">
    <span class="module-ico"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $mIcon ?></svg></span>
    <span><strong><?= e($mName) ?></strong><small><?= e($mDesc) ?></small></span>
  </div>
  <?= App\Core\View::render('partials/subtabs', ['tabs' => $groups[$group]], null) ?>
</div>
