<div class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-5">
  <form method="post" action="/client/transfer" class="card lg:col-span-3">
    <?= csrf_field() ?>
    <div class="card-header"><h3 class="card-title">Prenesite domeno k nam</h3></div>
    <div class="space-y-5 p-5">
      <div><label class="label">Ime domene</label><input class="input" name="domain" value="<?= old('domain') ?>" placeholder="mojadomena.com" required></div>
      <div><label class="label">EPP / avtorizacijska koda</label><input class="input font-mono" name="auth_code" required autocomplete="off"><p class="help">Kodo dobite pri trenutnem registrarju.</p></div>
    </div>
    <div class="flex justify-end border-t border-slate-100 px-5 py-4 dark:border-white/5"><button class="btn-primary"><?= icon('transfer', 'h-4 w-4') ?>Začni prenos</button></div>
  </form>
  <div class="space-y-6 lg:col-span-2">
    <div class="card p-5">
      <h3 class="card-title">Pred prenosom</h3>
      <ol class="mt-4 space-y-3 text-sm text-slate-600 dark:text-slate-300">
        <?php foreach (['Domeno pri trenutnem registrarju odklenite.', 'Pridobite EPP kodo.', 'Preverite, da je e-naslov imetnika veljaven.', 'Domena mora biti registrirana vsaj 60 dni.'] as $i => $s): ?>
          <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700 dark:bg-brand-500/10 dark:text-brand-400"><?= $i + 1 ?></span><?= $s ?></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div class="card p-5">
      <h3 class="card-title">Cene prenosa</h3>
      <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
        <?php foreach ($tlds as $t): ?><div class="flex justify-between rounded-lg bg-slate-50 px-3 py-2 dark:bg-white/5"><span class="font-medium">.<?= e($t['tld']) ?></span><span class="tabular-nums"><?= $t['transfer_price'] > 0 ? money($t['transfer_price']) : 'brezplačno' ?></span></div><?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
