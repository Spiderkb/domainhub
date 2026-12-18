<!doctype html>
<html lang="sl" class="h-full" data-currency="<?= e(config('currency')) ?>">
<head><?php require __DIR__ . '/../partials/head.php'; ?></head>
<body class="h-full bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-white">
<?php require __DIR__ . '/../partials/flash.php'; ?>
<div class="grid min-h-full lg:grid-cols-2">
  <div class="relative hidden overflow-hidden bg-gradient-to-br from-brand-600 via-indigo-600 to-violet-700 lg:block">
    <div class="absolute inset-0 opacity-20" style="background-image:radial-gradient(circle at 1px 1px, white 1px, transparent 0);background-size:28px 28px"></div>
    <div class="relative flex h-full flex-col justify-between p-12 text-white">
      <div class="flex items-center gap-3 text-lg font-semibold"><span class="rounded-xl bg-white/15 p-2 backdrop-blur"><?= icon('globe', 'h-6 w-6') ?></span><?= e(config('app_name')) ?></div>
      <div class="max-w-md">
        <h2 class="text-4xl font-semibold leading-tight tracking-tight">Vse vaše domene.<br>En nadzorni center.</h2>
        <p class="mt-4 text-indigo-100">Registracija, podaljšanje, DNS in prenosi pri vodilnih svetovnih registrarjih, prek enega preglednega vmesnika.</p>
        <div class="mt-8 flex flex-wrap gap-2 text-xs font-medium">
          <?php foreach (['OpenSRS', 'GoDaddy', 'Namecheap', 'Cloudflare', 'Name.com', 'Porkbun', 'Gandi', 'Dynadot', 'eNom', 'ResellerClub'] as $n): ?>
            <span class="rounded-full bg-white/10 px-3 py-1 ring-1 ring-white/20 backdrop-blur"><?= $n ?></span>
          <?php endforeach; ?>
        </div>
      </div>
      <p class="text-sm text-indigo-200">© <?= date('Y') ?> <?= e(config('app_name')) ?></p>
    </div>
  </div>
  <div class="flex items-center justify-center p-6 sm:p-12"><div class="w-full <?= ($wide ?? false) ? "max-w-xl" : "max-w-sm" ?>"><?= $content ?></div></div>
</div>
</body>
</html>
