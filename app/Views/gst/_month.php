<form method="get" action="<?= e(url($path)) ?>" class="filters">
  <label for="month">Return period</label><input type="month" id="month" name="month" value="<?= e($month) ?>">
  <button type="submit" class="btn btn-secondary">Show</button>
  <button type="button" class="btn btn-secondary js-print">Print / PDF</button>
</form>
