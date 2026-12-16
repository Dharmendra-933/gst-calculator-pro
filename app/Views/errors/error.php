<section class="card">
  <h2>Error <?= (int) $status ?></h2>
  <p><?= e($message) ?></p>
  <p><a href="<?= e(url('/')) ?>">Go to the start page</a></p>
</section>
