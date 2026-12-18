<div class="card p-8 text-center">
  <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10"><?= icon('check', 'h-7 w-7') ?></div>
  <h2 class="mt-5 text-2xl font-semibold tracking-tight">Namestitev je končana</h2>
  <p class="mt-2 text-slate-500">Prijavite se z računom <strong><?= e($info['email']) ?></strong>.</p>
  <?php if ($info['demo']): ?><p class="mt-1 text-sm text-slate-500">Demo klient: klient@example.com / klient123</p><?php endif; ?>
  <div class="mx-auto mt-6 max-w-md rounded-xl bg-slate-50 p-4 text-left text-sm dark:bg-white/5">
    <p class="font-medium">Naslednji koraki</p>
    <ol class="mt-2 list-decimal space-y-1 pl-5 text-slate-600 dark:text-slate-300">
      <li>V <em>Registrarji</em> vnesite API ključe in preizkusite povezavo.</li>
      <li>V <em>Končnice in cenik</em> dodajte končnice in cene.</li>
      <li>V <em>Nastavitve</em> nastavite e-pošto in Stripe.</li>
      <li>Dodajte dnevni cron: <code class="text-xs">php bin/cron.php</code></li>
    </ol>
  </div>
  <a href="/login" class="btn-primary mt-8 px-6 py-2.5">Na prijavo <?= icon('arrow-right', 'h-4 w-4') ?></a>
</div>
