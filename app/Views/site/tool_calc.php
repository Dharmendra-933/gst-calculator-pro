<?php
/** Generic calculator page: form built from field definitions, results from the server. */
$groups = [];
foreach ($fields as $f) {
    $groups[$f['group'] ?? ''][] = $f;
}
?>
<section class="hero hero-small">
  <h1><?= e($tool['title']) ?></h1>
  <p><?= e($tool['summary']) ?></p>
</section>

<section class="calc-card tool-card">
  <form id="tool-form" data-slug="<?= e($tool['slug']) ?>" novalidate>
    <?php foreach ($groups as $group => $list): ?>
      <?php if ($group !== ''): ?><details class="field-group"><summary><?= e($group) ?></summary><?php endif; ?>
      <div class="tool-fields">
        <?php foreach ($list as $f): $id = 'f-' . $f['name']; ?>
          <div class="field<?= $f['type'] === 'check' ? ' field-check' : '' ?>">
            <?php if ($f['type'] === 'check'): ?>
              <label><input type="checkbox" id="<?= e($id) ?>" name="<?= e($f['name']) ?>" value="1" <?= $f['default'] ? 'checked' : '' ?>> <?= e($f['label']) ?></label>
            <?php else: ?>
              <label for="<?= e($id) ?>"><?= e($f['label']) ?></label>
              <?php if ($f['type'] === 'select'): ?>
                <select id="<?= e($id) ?>" name="<?= e($f['name']) ?>">
                  <?php foreach ($f['options'] as $v => $label): ?>
                    <option value="<?= e((string) $v) ?>" <?= (string) $v === (string) $f['default'] ? 'selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              <?php else: ?>
                <div class="input-wrap input-<?= e($f['type']) ?>">
                  <input id="<?= e($id) ?>" name="<?= e($f['name']) ?>" value="<?= e((string) $f['default']) ?>"
                    <?= $f['type'] === 'text' ? 'maxlength="' . (int) ($f['max'] ?? 100) . '"' : 'inputmode="decimal"' ?> autocomplete="off">
                </div>
              <?php endif; ?>
            <?php endif; ?>
            <?php if (!empty($f['help'])): ?><p class="help"><?= e($f['help']) ?></p><?php endif; ?>
            <p class="calc-error" data-error="<?= e($f['name']) ?>" hidden></p>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if ($group !== ''): ?></details><?php endif; ?>
    <?php endforeach; ?>
  </form>
  <p class="calc-error" id="tool-error" role="alert" hidden></p>

  <div id="tool-result" class="tool-result" aria-live="polite" hidden>
    <div class="highlights" id="tool-highlights"></div>
    <table class="kv" id="tool-rows"></table>
    <div id="tool-tables"></div>
    <ul class="notes" id="tool-notes"></ul>
    <p class="print-row"><button type="button" class="site-btn site-btn-ghost js-print">Print / Save as PDF</button></p>
  </div>
</section>

<?php if (!empty($about)): ?>
<div class="site-content">
  <?php foreach ($about as [$h, $p]): ?>
    <section><h2><?= e($h) ?></h2><p><?= e($p) ?></p></section>
  <?php endforeach; ?>
</div>
<?php endif; ?>
