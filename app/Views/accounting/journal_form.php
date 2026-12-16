<?php $oldIn = $GLOBALS['__old_input'] ?? []; $lines = isset($oldIn['lines']) && is_array($oldIn['lines']) ? array_values($oldIn['lines']) : [[], []];
$opt = static function (string $sel) use ($accounts): string { $h = '<option value="">- Account -</option>';
  foreach ($accounts as $a) { $h .= '<option value="' . (int) $a['id'] . '"' . ($sel === (string) $a['id'] ? ' selected' : '') . '>' . e($a['code'] . ' ' . $a['name']) . '</option>'; } return $h; }; ?>
<div class="page-head"><h2>New journal entry</h2></div>
<section class="card">
  <p class="hint">For entries not covered by invoices, receipts, payments or expenses: capital introduced, drawings, bank charges, depreciation, corrections. Debits must equal credits. Customer and supplier balances change only through receipts and payments.</p>
  <form method="post" action="<?= e(url('/accounting/journals')) ?>" id="journal-form" novalidate>
    <?= csrf_field() ?>
    <div class="grid-2">
      <div><label for="entry_date">Date</label><input id="entry_date" name="entry_date" type="date" value="<?= old('entry_date', date('Y-m-d')) ?>" required><?= field_error('entry_date') ?></div>
      <div><label for="narration">Narration</label><input id="narration" name="narration" value="<?= old('narration') ?>" maxlength="255" required><?= field_error('narration') ?></div>
    </div>
    <?= field_error('lines') ?>
    <div class="table-scroll"><table class="table items-form" id="jl-table">
      <thead><tr><th>Account</th><th class="num">Debit</th><th class="num">Credit</th><th></th></tr></thead>
      <tbody><?php foreach ($lines as $i => $l): ?>
        <tr><td><select name="lines[<?= $i ?>][account_id]" aria-label="Account"><?= $opt((string) ($l['account_id'] ?? '')) ?></select></td>
          <td><input name="lines[<?= $i ?>][debit]" value="<?= e((string) ($l['debit'] ?? '')) ?>" inputmode="decimal" aria-label="Debit"></td>
          <td><input name="lines[<?= $i ?>][credit]" value="<?= e((string) ($l['credit'] ?? '')) ?>" inputmode="decimal" aria-label="Credit"></td>
          <td><button type="button" class="link-button js-remove">Remove</button></td></tr>
      <?php endforeach; ?></tbody>
      <tfoot><tr><th>Total</th><td class="num" id="jl-dr">0.00</td><td class="num" id="jl-cr">0.00</td><td id="jl-diff"></td></tr></tfoot>
    </table></div>
    <template id="jl-row"><tr><td><select name="lines[999][account_id]" aria-label="Account"><?= $opt('') ?></select></td>
      <td><input name="lines[999][debit]" inputmode="decimal" aria-label="Debit"></td><td><input name="lines[999][credit]" inputmode="decimal" aria-label="Credit"></td>
      <td><button type="button" class="link-button js-remove">Remove</button></td></tr></template>
    <p><button type="button" class="btn btn-secondary btn-add" id="jl-add">+ Add line</button></p>
    <button type="submit" class="btn">Post entry</button>
    <a class="btn btn-secondary" href="<?= e(url('/accounting/journals')) ?>">Cancel</a>
  </form>
</section>
