<?= App\Core\View::render('partials/biz_tabs', ['group' => 'accounts'], null) ?>
<div class="page-head"><h2>Chart of accounts</h2></div>
<div class="grid-2">
<section class="card">
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Code</th><th>Account</th><th>Type</th><th class="num">Balance</th></tr></thead>
    <tbody><?php foreach ($accounts as $a): $b = $bal[(int) $a['id']] ?? null; ?>
      <tr><td><?= e($a['code']) ?></td><td><a href="<?= e(url('/accounting/ledger') . '?account=' . (int) $a['id']) ?>"><?= e($a['name']) ?></a><?= $a['system_key'] ? ' <span class="muted small">(system)</span>' : '' ?></td>
        <td><?= e($types[$a['account_type']]) ?></td>
        <td class="num"><?= $b ? (App\Core\Money::isZero($b['debit']) ? e(money($b['credit'])) . ' Cr' : e(money($b['debit'])) . ' Dr') : '-' ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
</section>
<?php if (can('accounting.journal')): ?>
<section class="card">
  <h3>Add an account</h3>
  <form method="post" action="<?= e(url('/accounting/accounts')) ?>" novalidate>
    <?= csrf_field() ?>
    <label for="code">Code (3-6 digits)</label><input id="code" name="code" value="<?= old('code') ?>" maxlength="6" inputmode="numeric" required><?= field_error('code') ?>
    <label for="name">Name</label><input id="name" name="name" value="<?= old('name') ?>" maxlength="120" required><?= field_error('name') ?>
    <label for="account_type">Type</label><select id="account_type" name="account_type"><?php foreach ($types as $k => $t): ?><option value="<?= e($k) ?>" <?= old('account_type', 'expense') === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
    <p class="hint">Suggested codes: 1xxx assets, 2xxx liabilities, 3xxx capital, 4xxx income, 5xxx expenses. New expense accounts appear as expense heads.</p>
    <button type="submit" class="btn">Add account</button>
  </form>
</section>
<?php endif; ?>
</div>
