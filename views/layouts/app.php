<?php
$u = auth();
$isAdmin = $u['role'] === 'admin';
$nav = $isAdmin ? [
    ['/admin', 'home', 'Pregled'],
    ['/admin/domains', 'globe', 'Domene'],
    ['/admin/clients', 'users', 'Klienti'],
    ['/admin/registrars', 'server', 'Registrarji'],
    ['/admin/tlds', 'tag', 'Končnice in cenik'],
    ['/admin/payments', 'wallet', 'Plačila'],
    ['/admin/activity', 'activity', 'Dnevnik'],
    ['/admin/settings', 'settings', 'Nastavitve'],
] : [
    ['/client', 'home', 'Pregled'],
    ['/client/domains', 'globe', 'Moje domene'],
    ['/client/search', 'search', 'Registriraj domeno'],
    ['/client/transfer', 'transfer', 'Prenos domene'],
    ['/client/billing', 'wallet', 'Dobroimetje'],
    ['/client/profile', 'user', 'Profil'],
];
?>
<!doctype html>
<html lang="sl" class="h-full" data-currency="<?= e(config('currency')) ?>">
<head><?php require __DIR__ . '/../partials/head.php'; ?></head>
<body class="h-full bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100" x-data="{ nav: false }">
<?php require __DIR__ . '/../partials/flash.php'; ?>

<!-- mobilno ozadje -->
<div x-show="nav" x-cloak @click="nav = false" class="fixed inset-0 z-30 bg-slate-900/40 backdrop-blur-sm lg:hidden" x-transition.opacity></div>

<aside :class="nav ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 flex w-68 w-[17rem] flex-col border-r border-slate-200/80 bg-white transition-transform lg:translate-x-0 dark:border-white/10 dark:bg-slate-900">
  <div class="flex h-16 items-center gap-3 px-6">
    <span class="rounded-xl bg-brand-600 p-1.5 text-white shadow-lg shadow-brand-600/30"><?= icon('globe', 'h-5 w-5') ?></span>
    <div>
      <div class="text-sm font-semibold"><?= e(config('app_name')) ?></div>
      <div class="text-[11px] font-medium uppercase tracking-wider text-slate-400"><?= $isAdmin ? 'Administracija' : 'Klientski portal' ?></div>
    </div>
  </div>

  <?php if (!$isAdmin): ?>
  <div class="mx-4 mb-2 rounded-2xl bg-gradient-to-br from-brand-600 to-violet-600 p-4 text-white shadow-lg shadow-brand-600/20">
    <div class="text-xs font-medium text-indigo-100">Dobroimetje</div>
    <div class="mt-1 text-xl font-semibold tabular-nums"><?= money($u['balance']) ?></div>
  </div>
  <?php endif; ?>

  <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-3">
    <?php foreach ($nav as [$href, $ic, $label]): ?>
      <a href="<?= $href ?>" class="nav-link <?= is_active_path($href) ? 'active' : '' ?>"><?= icon($ic, 'h-[18px] w-[18px]') ?><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>

  <div class="border-t border-slate-100 p-4 dark:border-white/5">
    <div class="flex items-center gap-3">
      <div class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-sm font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-200"><?= e(mb_substr($u['first_name'], 0, 1) . mb_substr($u['last_name'], 0, 1)) ?></div>
      <div class="min-w-0 flex-1">
        <div class="truncate text-sm font-medium"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></div>
        <div class="truncate text-xs text-slate-500"><?= e($u['email']) ?></div>
      </div>
      <form method="post" action="/logout"><?= csrf_field() ?><button class="btn-ghost p-2" title="Odjava"><?= icon('logout', 'h-4 w-4') ?></button></form>
    </div>
  </div>
</aside>

<div class="lg:pl-[17rem]">
  <header class="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-slate-200/80 bg-white/80 px-4 backdrop-blur-xl sm:px-8 dark:border-white/10 dark:bg-slate-950/70">
    <button class="btn-ghost p-2 lg:hidden" @click="nav = true"><?= icon('menu') ?></button>
    <h1 class="flex-1 truncate text-base font-semibold"><?= e($title ?? '') ?></h1>
    <?php if ($isAdmin): ?>
    <form action="/admin/domains" class="relative hidden md:block">
      <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('search', 'h-4 w-4') ?></span>
      <input name="q" placeholder="Išči domene…" class="input w-64 py-2 pl-9">
    </form>
    <?php else: ?>
    <a href="/client/search" class="btn-primary hidden sm:inline-flex"><?= icon('plus', 'h-4 w-4') ?>Nova domena</a>
    <?php endif; ?>
    <button class="btn-ghost p-2" x-data @click="toggleTheme()" title="Preklopi temo">
      <span class="dark:hidden"><?= icon('moon', 'h-5 w-5') ?></span><span class="hidden dark:inline"><?= icon('sun', 'h-5 w-5') ?></span>
    </button>
  </header>
  <main class="mx-auto max-w-7xl p-4 sm:p-8"><?= $content ?></main>
</div>
</body>
</html>
