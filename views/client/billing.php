<?php if (!empty($_GET['cancelled'])): ?><div class="mb-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">Plačilo je bilo preklicano. Dobroimetje ni bilo spremenjeno.</div><?php endif; ?>
<div class="grid gap-6 lg:grid-cols-3">
  <div class="space-y-6">
    <div class="card bg-gradient-to-br from-brand-600 to-violet-600 p-6 text-white">
      <p class="text-sm text-indigo-100">Razpoložljivo dobroimetje</p>
      <p class="mt-2 text-4xl font-semibold tabular-nums"><?= money($user['balance']) ?></p>
    </div>
    <?php if ($stripe): ?>
    <form method="post" action="/client/billing/topup" class="card p-5" x-data="{ amount: <?= (int)max($min, 20) ?>, busy: false }" @submit="busy = true">
      <?= csrf_field() ?>
      <h3 class="card-title">Napolni dobroimetje</h3>
      <div class="mt-4 grid grid-cols-4 gap-2">
        <?php foreach (array_values(array_filter([20, 50, 100, 200], fn($v) => $v >= $min && $v <= $max)) as $v): ?>
          <button type="button" @click="amount = <?= $v ?>" :class="amount == <?= $v ?> ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400' : 'border-slate-200 dark:border-white/10'" class="rounded-xl border py-2 text-sm font-medium"><?= $v ?> <?= e(config('currency')) ?></button>
        <?php endforeach; ?>
      </div>
      <label class="label mt-4">Znesek (<?= e(config('currency')) ?>)</label>
      <input class="input text-lg font-semibold tabular-nums" name="amount" type="number" step="0.01" min="<?= e($min) ?>" max="<?= e($max) ?>" x-model="amount" required>
      <p class="help">Od <?= money($min) ?> do <?= money($max) ?>.</p>
      <button class="btn-primary mt-4 w-full py-2.5" :disabled="busy"><?= icon('wallet', 'h-4 w-4') ?><span x-text="busy ? 'Preusmerjam na Stripe…' : 'Plačaj ' + money(amount || 0)"></span></button>
      <p class="mt-3 flex items-center justify-center gap-1.5 text-xs text-slate-400"><?= icon('lock', 'h-3.5 w-3.5') ?>Varno plačilo prek Stripe<?= $testMode ? ' (testni način)' : '' ?></p>
    </form>
    <?php else: ?>
    <div class="card p-5 text-sm text-slate-500">Za polog dobroimetja kontaktirajte administratorja<?php $se = App\Core\Settings::get('support_email'); if ($se): ?> na <a class="text-brand-600" href="mailto:<?= e($se) ?>"><?= e($se) ?></a><?php endif; ?>.</div>
    <?php endif; ?>
  </div>
  <div class="card lg:col-span-2">
    <div class="card-header"><h3 class="card-title">Zgodovina transakcij</h3></div>
    <?php $transactions = $rows; require __DIR__ . '/../partials/transactions.php'; ?>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
  </div>
</div>
