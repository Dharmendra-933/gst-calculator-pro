<section class="hero hero-small">
  <h1>Free Business Tools</h1>
  <p>GST, income tax, payroll, invoicing and inventory tools for Indian businesses. Free to use, no sign-up, and nothing you type is stored.</p>
</section>
<div class="site-content wide">
  <?php foreach ($groups as $cat => $tools): ?>
    <section>
      <h2><?= e($cat) ?></h2>
      <div class="tool-grid">
        <?php foreach ($tools as $t): ?>
          <a class="tool-tile" href="<?= e(url($t['url'])) ?>">
            <strong><?= e($t['title']) ?></strong>
            <span><?= e($t['summary']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
</div>
