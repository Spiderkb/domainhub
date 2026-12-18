<?php $days = days_until($date ?? null);
if ($days === null): ?><span class="text-slate-400">—</span>
<?php else:
  $cls = $days < 0 ? 'text-rose-600 dark:text-rose-400' : ($days <= 30 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-700 dark:text-slate-300'); ?>
  <div class="<?= $cls ?>">
    <div class="font-medium tabular-nums"><?= fmt_date($date) ?></div>
    <div class="text-xs opacity-75"><?= $days < 0 ? 'poteklo pred ' . abs($days) . ' dnevi' : ($days === 0 ? 'poteče danes' : "čez $days dni") ?></div>
  </div>
<?php endif; ?>
