<?php /** @var string $status */
$map = ['draft' => ['state-warn', 'Draft'], 'final' => ['state-ok', 'Final'], 'cancelled' => ['state-bad', 'Cancelled'], 'active' => ['state-ok', 'Active']];
[$cls, $txt] = $map[$status] ?? ['state-warn', $status]; ?>
<span class="state <?= e($cls) ?>"><?= e($txt) ?></span>
