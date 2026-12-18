<a href="/admin/registrars" class="mb-4 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700">← Vsi registrarji</a>
<div class="grid gap-6 lg:grid-cols-3">
  <form method="post" action="/admin/registrars/<?= $registrar['id'] ?>" class="card lg:col-span-2" x-data="{ enabled: <?= $registrar['enabled'] ? 'true' : 'false' ?>, sandbox: <?= $registrar['sandbox'] ? 'true' : 'false' ?>, def: <?= $registrar['is_default'] ? 'true' : 'false' ?> }">
    <?= csrf_field() ?>
    <div class="card-header">
      <div class="flex items-center gap-3"><?= registrar_logo($meta['name'], $meta['color']) ?><div><h2 class="font-semibold"><?= e($meta['name']) ?></h2><a href="<?= e($meta['website']) ?>" target="_blank" rel="noopener" class="text-xs text-slate-500 hover:text-brand-600"><?= e($meta['website']) ?></a></div></div>
    </div>
    <div class="space-y-5 p-5">
      <?php if (!empty($meta['notes'])): ?><div class="flex gap-3 rounded-xl bg-sky-50 p-4 text-sm text-sky-800 dark:bg-sky-500/10 dark:text-sky-300"><?= icon('alert', 'h-4 w-4 mt-0.5 shrink-0') ?><span><?= e($meta['notes']) ?></span></div><?php endif; ?>
      <div><label class="label">Prikazno ime</label><input class="input" name="label" value="<?= e($registrar['label']) ?>"></div>
      <?php foreach ($meta['fields'] as $f): $has = !empty($creds[$f['key']]); ?>
        <div>
          <label class="label"><?= e($f['label']) ?><?= empty($f['optional']) ? '' : ' <span class="font-normal text-slate-400">(neobvezno)</span>' ?></label>
          <?php if ($f['type'] === 'password'): ?>
            <input class="input font-mono" type="password" name="cred[<?= e($f['key']) ?>]" autocomplete="new-password" placeholder="<?= $has ? '•••••••• (shranjeno – pustite prazno za ohranitev)' : '' ?>">
          <?php else: ?>
            <input class="input font-mono" name="cred[<?= e($f['key']) ?>]" value="<?= e($creds[$f['key']] ?? '') ?>">
          <?php endif; ?>
          <?php if (!empty($f['help'])): ?><p class="help"><?= e($f['help']) ?></p><?php endif; ?>
        </div>
      <?php endforeach; if (!$meta['fields']): ?>
        <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-600 dark:bg-white/5 dark:text-slate-300">Ta gonilnik ne potrebuje poverilnic.</p>
      <?php endif; ?>

      <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 dark:divide-white/5 dark:border-white/10">
        <?php foreach ([['enabled', 'Omogočen', 'Registrar je na voljo za registracije in upravljanje.'], ['sandbox', 'Testno okolje (sandbox / OTE)', 'Klici gredo na testni API ponudnika.'], ['def', 'Privzeti registrar', 'Uporabi se za končnice brez dodeljenega registrarja.']] as [$k, $lbl, $hint]): ?>
          <label class="flex cursor-pointer items-center justify-between gap-4 p-4">
            <span><span class="block text-sm font-medium"><?= $lbl ?></span><span class="block text-xs text-slate-500"><?= $hint ?></span></span>
            <button type="button" class="toggle" :class="<?= $k ?> && 'on'" @click="<?= $k ?> = !<?= $k ?>"><span></span></button>
            <input type="hidden" name="<?= $k === 'def' ? 'is_default' : $k ?>" :value="<?= $k ?> ? 1 : ''">
          </label>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-white/5">
      <button class="btn-primary">Shrani nastavitve</button>
    </div>
  </form>

  <div class="space-y-6">
    <div class="card p-5">
      <h3 class="card-title">Stanje povezave</h3>
      <?php if ($registrar['last_test_at']): ?>
        <div class="mt-3 flex items-start gap-3 rounded-xl p-3 text-sm <?= $registrar['last_test_ok'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400' ?>">
          <?= icon($registrar['last_test_ok'] ? 'check' : 'alert', 'h-4 w-4 mt-0.5 shrink-0') ?>
          <div><?= e($registrar['last_test_message']) ?><div class="mt-1 text-xs opacity-75"><?= fmt_date($registrar['last_test_at'], 'd. m. Y H:i') ?></div></div>
        </div>
      <?php else: ?><p class="mt-2 text-sm text-slate-500">Povezava še ni bila preizkušena.</p><?php endif; ?>
      <form method="post" action="/admin/registrars/<?= $registrar['id'] ?>/test" class="mt-4"><?= csrf_field() ?><button class="btn-secondary w-full"><?= icon('zap', 'h-4 w-4') ?>Preizkusi povezavo</button></form>
      <form method="post" action="/admin/registrars/<?= $registrar['id'] ?>/diagnose" class="mt-2" x-data="{ busy: false }" @submit="busy = true"><?= csrf_field() ?><button class="btn-ghost w-full text-xs" :disabled="busy"><?= icon('activity', 'h-4 w-4') ?><span x-text="busy ? 'Izvajam diagnostiko (do 1 min)…' : 'Podrobna diagnostika povezave'"></span></button></form>
    </div>
    <?php if (in_array('sync', $meta['capabilities'], true)): ?>
    <div class="card p-5">
      <h3 class="card-title">Uvoz obstoječih domen</h3>
      <p class="mt-2 text-sm text-slate-500">Prenese seznam vseh domen iz računa pri registrarju. Nove domene so sprva nedodeljene; klientu jih dodelite na seznamu domen.</p>
      <form method="post" action="/admin/registrars/<?= $registrar['id'] ?>/import" class="mt-4" data-confirm="Uvozim vse domene iz tega računa?"><?= csrf_field() ?><button class="btn-secondary w-full" <?= $registrar['enabled'] ? '' : 'disabled' ?>><?= icon('refresh', 'h-4 w-4') ?>Uvozi domene</button></form>
    </div>
    <?php endif; ?>
  </div>
</div>
