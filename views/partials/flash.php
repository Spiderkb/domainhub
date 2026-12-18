<?php $flashes = App\Core\Session::flashes(); if ($flashes): ?>
<div class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4">
  <?php foreach ($flashes as $f):
    $styles = ['success' => ['check', 'text-emerald-600 bg-emerald-50 dark:bg-emerald-500/10 dark:text-emerald-400'], 'error' => ['alert', 'text-rose-600 bg-rose-50 dark:bg-rose-500/10 dark:text-rose-400'], 'warning' => ['alert', 'text-amber-600 bg-amber-50 dark:bg-amber-500/10 dark:text-amber-400']];
    [$ic, $cls] = $styles[$f['type']] ?? $styles['success']; ?>
    <div x-data="{show: true}" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition.opacity.duration.300ms
         class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-lg shadow-slate-900/5 dark:border-white/10 dark:bg-slate-900">
      <span class="rounded-lg p-1.5 <?= $cls ?>"><?= icon($ic, 'h-4 w-4') ?></span>
      <p class="flex-1 pt-0.5 text-sm text-slate-700 dark:text-slate-200"><?= e($f['message']) ?></p>
      <button @click="show = false" class="text-slate-400 hover:text-slate-600"><?= icon('x', 'h-4 w-4') ?></button>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
