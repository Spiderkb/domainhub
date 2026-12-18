<?php /** @var string $label, $value, $icon, $tone, ?string $hint */
$tones = ['brand' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400', 'green' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400', 'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400', 'rose' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400']; ?>
<div class="card p-5">
  <div class="flex items-start justify-between">
    <div>
      <p class="text-sm text-slate-500 dark:text-slate-400"><?= e($label) ?></p>
      <p class="mt-2 text-3xl font-semibold tracking-tight tabular-nums"><?= e($value) ?></p>
    </div>
    <span class="rounded-xl p-2.5 <?= $tones[$tone ?? 'brand'] ?>"><?= icon($icon) ?></span>
  </div>
  <?php if (!empty($hint)): ?><p class="mt-3 text-xs text-slate-500"><?= $hint ?></p><?php endif; ?>
</div>
