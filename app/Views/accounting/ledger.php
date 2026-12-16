<?= App\Core\View::render('partials/biz_tabs', ['group' => 'accounts'], null) ?>
<div class="page-head"><h2><?= e($title) ?></h2></div>
<section class="card">
  <?php ob_start(); ?><label for="account">Account</label><select id="account" name="account"><option value="">- Choose -</option><?php foreach ($accounts as $a): ?><option value="<?= (int) $a['id'] ?>" <?= $acc && (int) $acc['id'] === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['code'] . ' ' . $a['name']) ?></option><?php endforeach; ?></select><?php $slot = ob_get_clean(); ?>
  <?= App\Core\View::render('partials/range', ['path' => '/accounting/ledger', 'from' => $from, 'to' => $to, 'slot' => $slot, 'printable' => true], null) ?>
  <?php if (!$ledger): ?><p class="empty">Choose an account to see its ledger.</p><?php else: ?>
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Date</th><th>Particulars</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Balance (Dr +)</th></tr></thead>
    <tbody>
      <tr><td><?= e($from) ?></td><td>Opening balance</td><td></td><td></td><td class="num"><?= e(money($ledger['opening'])) ?></td></tr>
      <?php foreach ($ledger['rows'] as $r): ?><tr><td><?= e($r['entry_date']) ?></td><td><?= e($r['narration']) ?></td>
        <td class="num"><?= App\Core\Money::isZero($r['debit']) ? '' : e(money($r['debit'])) ?></td><td class="num"><?= App\Core\Money::isZero($r['credit']) ? '' : e(money($r['credit'])) ?></td><td class="num"><?= e(money($r['balance'])) ?></td></tr><?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="2">Totals / closing</th><td class="num"><?= e(money($ledger['debit'])) ?></td><td class="num"><?= e(money($ledger['credit'])) ?></td><td class="num"><?= e(money($ledger['closing'])) ?></td></tr></tfoot>
  </table></div><?php endif; ?>
</section>
