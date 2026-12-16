<?php
// Only modules that are implemented are linked. See PROJECT_STATUS.md for the roadmap.
$icons = [
    'home' => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9.5Z"/>',
    'calc' => '<rect x="5" y="3" width="14" height="18" rx="2.5"/><path d="M8 7h8M8.5 11h.01M12 11h.01M15.5 11h.01M8.5 14.5h.01M12 14.5h.01M15.5 14.5h.01M8.5 18h.01M12 18h3.5"/>',
    'layers' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
    'shield' => '<path d="M12 3 4.5 6v5.5c0 4.5 3.2 8.4 7.5 9.5 4.3-1.1 7.5-5 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/>',
    'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
    'key' => '<circle cx="8" cy="15" r="4"/><path d="m10.8 12.2 8.7-8.7M17 6l2.5 2.5M14.5 8.5 16 10"/>',
    'admin' => '<path d="M12 3 4.5 6v5.5c0 4.5 3.2 8.4 7.5 9.5 4.3-1.1 7.5-5 7.5-9.5V6L12 3Z"/><circle cx="12" cy="11" r="2.5"/>',
    'invoice' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
    'cart' => '<circle cx="9" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/><path d="M3 4h2l2.4 11h10.2L20 8H6.2"/>',
    'wallet' => '<rect x="3" y="6" width="18" height="13" rx="2.5"/><path d="M3 10h18M16 14.5h2"/>',
    'receipt' => '<path d="M5 3h14v18l-2.5-1.5L14 21l-2-1.5L10 21l-2.5-1.5L5 21V3Z"/><path d="M9 8h6M9 12h6"/>',
    'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 20a5.5 5.5 0 0 1 11 0"/><path d="M16 5.5a3 3 0 0 1 0 5.8M18 14.5a5 5 0 0 1 3 4.5"/>',
    'truck' => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/>',
    'box' => '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/>',
    'chart' => '<path d="M4 20V4M4 20h16"/><path d="m7 15 4-4 3 3 5-6"/>',
    'book' => '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4Z"/><path d="M5 17a3 3 0 0 1 3-3h11"/>',
    'percent' => '<path d="m6 18 12-12"/><circle cx="7.5" cy="7.5" r="2"/><circle cx="16.5" cy="16.5" r="2"/>',
    'building' => '<path d="M4 21V5l8-2v18M12 7l8 2v12M8 8h.01M8 12h.01M8 16h.01M16 12h.01M16 16h.01"/>',
    'grid' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
];
$sections = [
    'Overview' => [['/dashboard', 'Dashboard', 'dashboard.view', 'home']],
    'GST tools' => [
        ['/calculator', 'GST Calculator', 'calculator.use', 'calc'],
        ['/calculator/advanced', 'Multi-item Calculator', 'calculator.use', 'layers'],
        ['/calculator/gstin', 'GSTIN Validator', 'calculator.use', 'shield'],
        ['/history', 'Calculation History', 'calculator.history', 'history'],
    ],
    'Billing' => [
        ['/sales', 'Sales invoices', 'sales.view', 'invoice'],
        ['/purchases', 'Purchase bills', 'purchases.view', 'cart'],
        ['/receipts', 'Receipts & payments', 'payments.view', 'wallet', ['/payments']],
        ['/expenses', 'Expenses', 'expenses.view', 'receipt'],
    ],
    'Inventory & parties' => [
        ['/products', 'Products & stock', 'products.view', 'box', ['/inventory']],
        ['/customers', 'Customers', 'customers.view', 'users'],
        ['/suppliers', 'Suppliers', 'suppliers.view', 'truck'],
    ],
    'Accounts & GST' => [
        ['/reports', 'Reports & accounts', 'reports.view', 'chart', ['/accounting']],
        ['/gst/gstr1', 'GST returns data', 'gst.view', 'percent', ['/gst']],
        ['/company/profile', 'Business profile', 'settings.manage', 'building'],
    ],
];
$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$svg = static fn (string $k): string => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $icons[$k] . '</svg>';
?>
<?php foreach ($sections as $label => $items):
    $visible = array_filter($items, static fn ($i) => can($i[2]));
    if (!$visible) { continue; } ?>
  <p class="nav-label"><?= e($label) ?></p>
  <ul>
  <?php foreach ($visible as $item): [$path, $text, $perm, $ic] = $item; $href = url($path);
    // Sub-pages (e.g. /sales/12) highlight their section; /calculator is exact-match because its tools have their own links.
    $active = $current === $href || ($path !== '/calculator' && str_starts_with((string) $current, $href . '/'));
    foreach ($item[4] ?? [] as $extra) { $active = $active || $current === url($extra) || str_starts_with((string) $current, url($extra) . '/'); } ?>
    <li><a href="<?= e($href) ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= $svg($ic) ?><?= e($text) ?></a></li>
  <?php endforeach; ?>
  </ul>
<?php endforeach; ?>
<?php if (App\Core\Auth::isSuperAdmin()): $adminHref = url('/admin'); ?>
  <p class="nav-label">Administration</p>
  <ul>
    <li><a href="<?= e($adminHref) ?>" <?= $current === $adminHref || str_starts_with((string) $current, $adminHref . '/') ? 'aria-current="page"' : '' ?>><?= $svg('admin') ?>System &amp; settings</a></li>
  </ul>
<?php endif; ?>
<p class="nav-label">Account</p>
<ul>
  <li><a href="<?= e(url('/free-tools')) ?>"><?= $svg('grid') ?>Free business tools</a></li>
  <li><a href="<?= e(url('/account/password')) ?>" <?= $current === url('/account/password') ? 'aria-current="page"' : '' ?>><?= $svg('key') ?>Account &amp; password</a></li>
</ul>
