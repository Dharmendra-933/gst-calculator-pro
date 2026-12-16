<?php /** Date-range filter. @var string $path @var string $from @var string $to @var array $extra hidden fields */ ?>
<form method="get" action="<?= e(url($path)) ?>" class="filters">
  <?php foreach (($extra ?? []) as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
  <?php if (empty($asAt)): ?><label for="r-from">From</label><input type="date" id="r-from" name="from" value="<?= e($from) ?>"><?php endif; ?>
  <label for="r-to"><?= empty($asAt) ? 'To' : 'As at' ?></label><input type="date" id="r-to" name="to" value="<?= e($to) ?>">
  <?= $slot ?? '' ?>
  <button type="submit" class="btn btn-secondary">Show</button>
  <?php if (!empty($printable)): ?><button type="button" class="btn btn-secondary js-print">Print / PDF</button><?php endif; ?>
</form>
