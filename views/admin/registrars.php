<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
  <p class="max-w-2xl text-sm text-slate-500 dark:text-slate-400">Povežite enega ali več registrarjev prek njihovih API-jev. Poverilnice so šifrirane (<?= e(App\Core\Crypto::backend()) ?>). Vsaki končnici lahko v ceniku dodelite svojega registrarja, ostale uporabijo privzetega.</p>
</div>
<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
  <?php foreach ($registrars as $r): $m = $r['meta']; ?>
  <a href="/admin/registrars/<?= $r['id'] ?>" class="card group flex flex-col p-5 transition hover:-translate-y-0.5 hover:shadow-md">
    <div class="flex items-start gap-4">
      <?= registrar_logo($m['name'], $m['color'], 'h-12 w-12 text-base') ?>
      <div class="min-w-0 flex-1">
        <div class="flex items-center gap-2">
          <h3 class="truncate font-semibold group-hover:text-brand-600"><?= e($r['label']) ?></h3>
          <?php if ($r['is_default']): ?><span class="rounded-md bg-brand-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-brand-700 dark:bg-brand-500/10 dark:text-brand-400">Privzet</span><?php endif; ?>
        </div>
        <p class="mt-0.5 line-clamp-2 text-xs text-slate-500"><?= e($m['description']) ?></p>
      </div>
    </div>
    <div class="mb-4 mt-4 flex flex-wrap gap-1">
      <?php $capLabels = ['register' => 'Registracija', 'renew' => 'Podaljšanje', 'transfer' => 'Prenos', 'nameservers' => 'NS', 'lock' => 'Zaklep', 'autorenew' => 'Auto-renew', 'epp' => 'EPP', 'dns' => 'DNS', 'sync' => 'Uvoz'];
      foreach ($m['capabilities'] as $c): ?><span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-600 dark:bg-white/5 dark:text-slate-400"><?= $capLabels[$c] ?? $c ?></span><?php endforeach; ?>
    </div>
    <div class="mt-auto flex items-center justify-between border-t border-slate-100 pt-4 text-xs dark:border-white/5">
      <span class="inline-flex items-center gap-1.5 font-medium <?= $r['enabled'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' ?>">
        <span class="h-2 w-2 rounded-full <?= $r['enabled'] ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' ?>"></span><?= $r['enabled'] ? 'Omogočen' : 'Onemogočen' ?><?= $r['enabled'] && $r['sandbox'] ? ' · sandbox' : '' ?>
      </span>
      <span class="text-slate-500"><?= (int)$r['domain_count'] ?> domen</span>
    </div>
  </a>
  <?php endforeach; ?>
</div>
