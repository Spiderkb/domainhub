<!doctype html>
<html lang="sl" class="h-full" data-currency="EUR">
<head><?php require __DIR__ . '/../partials/head.php'; ?></head>
<body class="min-h-full bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-white">
<div class="absolute inset-x-0 top-0 -z-0 h-72 bg-gradient-to-br from-brand-600 via-indigo-600 to-violet-700"></div>
<div class="relative mx-auto max-w-3xl px-4 py-10 sm:py-14">
  <div class="mb-8 flex items-center gap-3 text-white">
    <span class="rounded-xl bg-white/15 p-2 backdrop-blur"><?= icon('globe', 'h-6 w-6') ?></span>
    <div><div class="text-lg font-semibold">DomainHub</div><div class="text-sm text-indigo-100">Namestitveni čarovnik</div></div>
  </div>
  <?= $content ?>
</div>
</body>
</html>
