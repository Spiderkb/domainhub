<?php $max = max(1, ...array_column($timeline, 'count'));
$months = ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'avg', 'sep', 'okt', 'nov', 'dec']; ?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Potek domen v naslednjih 12 mesecih</h3></div>
  <div class="flex h-56 items-end gap-2 px-5 pb-4 pt-6">
    <?php foreach ($timeline as $i => $t): $h = $t['count'] ? max(6, (int)round($t['count'] / $max * 100)) : 2; ?>
      <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2">
        <span class="text-xs font-medium tabular-nums text-slate-500 opacity-0 transition group-hover:opacity-100"><?= $t['count'] ?></span>
        <div class="w-full rounded-lg <?= $i < 1 ? 'bg-amber-400 dark:bg-amber-500' : 'bg-brand-500/80 dark:bg-brand-500' ?> transition group-hover:opacity-80" style="height: <?= $h ?>%" title="<?= $t['count'] ?> domen"></div>
        <span class="text-[11px] text-slate-400"><?= $months[(int)date('n', strtotime($t['label'])) - 1] ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>
