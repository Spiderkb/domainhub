<div class="card relative overflow-hidden bg-gradient-to-br from-brand-600 via-indigo-600 to-violet-700 p-8 text-white">
  <div class="absolute inset-0 opacity-15" style="background-image:radial-gradient(circle at 1px 1px, white 1px, transparent 0);background-size:24px 24px"></div>
  <div class="relative">
    <h2 class="text-2xl font-semibold tracking-tight">Pozdravljeni, <?= e($user['first_name']) ?> 👋</h2>
    <p class="mt-1 text-indigo-100">Poiščite in registrirajte svojo naslednjo domeno.</p>
    <form action="/client/search" class="mt-6 flex max-w-2xl gap-2 rounded-2xl bg-white p-2 shadow-xl shadow-indigo-900/20">
      <span class="flex items-center pl-3 text-slate-400"><?= icon('search') ?></span>
      <input name="q" class="flex-1 border-0 bg-transparent px-2 text-slate-900 placeholder:text-slate-400 focus:outline-none" placeholder="vasa-ideja.si" autocomplete="off">
      <button class="btn-primary px-5">Preveri</button>
    </form>
    <div class="mt-4 flex flex-wrap gap-2 text-xs">
      <?php foreach ($tlds as $t): ?><span class="rounded-full bg-white/10 px-3 py-1 ring-1 ring-white/20">.<?= e($t['tld']) ?> <strong><?= money($t['register_price']) ?></strong></span><?php endforeach; ?>
    </div>
  </div>
</div>

<div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
  <?php $label = 'Moje domene'; $value = $stats['total']; $icon = 'globe'; $tone = 'brand'; $hint = null; require __DIR__ . '/../partials/stat.php'; ?>
  <?php $label = 'Aktivne'; $value = $stats['active']; $icon = 'check'; $tone = 'green'; require __DIR__ . '/../partials/stat.php'; ?>
  <?php $label = 'Potečejo v 30 dneh'; $value = $stats['expiring']; $icon = 'clock'; $tone = 'amber'; require __DIR__ . '/../partials/stat.php'; ?>
  <?php $label = 'Dobroimetje'; $value = money($user['balance']); $icon = 'wallet'; $tone = 'brand'; $hint = '<a href="/client/billing" class="text-brand-600 hover:underline">Zgodovina →</a>'; require __DIR__ . '/../partials/stat.php'; ?>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
  <div class="card xl:col-span-2">
    <div class="card-header"><h3 class="card-title">Moje domene</h3><a href="/client/domains" class="text-xs font-medium text-brand-600">Vse domene</a></div>
    <ul class="divide-y divide-slate-100 dark:divide-white/5">
      <?php foreach ($domains as $d): ?>
        <li><a href="/client/domains/<?= $d['id'] ?>" class="flex items-center gap-4 px-5 py-4 transition hover:bg-slate-50 dark:hover:bg-white/[0.02]">
          <span class="rounded-xl bg-slate-100 p-2 text-slate-500 dark:bg-white/5"><?= icon('globe', 'h-5 w-5') ?></span>
          <div class="min-w-0 flex-1"><div class="truncate font-medium"><?= e($d['name']) ?></div><div class="mt-0.5"><?= status_badge($d['status']) ?></div></div>
          <div class="text-right text-sm"><?php $date = $d['expires_at']; require __DIR__ . '/../partials/expiry.php'; ?></div>
          <span class="text-slate-300"><?= icon('arrow-right', 'h-4 w-4') ?></span>
        </a></li>
      <?php endforeach; if (!$domains): ?>
        <li class="p-10 text-center"><p class="text-slate-500">Še nimate domen.</p><a href="/client/search" class="btn-primary mt-4"><?= icon('plus', 'h-4 w-4') ?>Registriraj prvo domeno</a></li>
      <?php endif; ?>
    </ul>
  </div>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Zadnje transakcije</h3></div>
    <ul class="divide-y divide-slate-100 dark:divide-white/5">
      <?php foreach ($transactions as $t): ?>
        <li class="flex items-center justify-between gap-4 px-5 py-3 text-sm"><div class="min-w-0"><p class="truncate"><?= e($t['description']) ?></p><p class="text-xs text-slate-400"><?= fmt_date($t['created_at']) ?></p></div><span class="font-medium tabular-nums <?= $t['amount'] >= 0 ? 'text-emerald-600' : '' ?>"><?= $t['amount'] >= 0 ? '+' : '' ?><?= money($t['amount']) ?></span></li>
      <?php endforeach; if (!$transactions): ?><li class="p-8 text-center text-sm text-slate-500">Ni transakcij.</li><?php endif; ?>
    </ul>
  </div>
</div>
