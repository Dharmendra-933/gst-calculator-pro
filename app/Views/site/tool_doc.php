<?php /** Generic document generator page; built by doc-builder.js from the JSON config. */ ?>
<section class="hero hero-small no-print">
  <h1><?= e($tool['title']) ?></h1>
  <p><?= e($tool['summary']) ?> Fill in the document below, then click <strong>Print / Save as PDF</strong>.</p>
</section>

<div class="doc-toolbar no-print">
  <button type="button" class="site-btn js-print">Print / Save as PDF</button>
  <button type="button" class="site-btn site-btn-ghost" id="doc-reset">Clear</button>
  <span class="help">Your data stays in this browser tab; nothing is uploaded or saved.</span>
</div>

<div id="doc" class="doc-page" data-slug="<?= e($tool['slug']) ?>"></div>
<p class="calc-error no-print" id="doc-error" role="alert" hidden></p>

<script type="application/json" id="doc-config"><?= json_encode($doc, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
