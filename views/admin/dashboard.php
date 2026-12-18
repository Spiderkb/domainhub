<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
  <?php $label = 'Vse domene'; $value = $stats['total']; $icon = 'globe'; $tone = 'brand'; $hint = $stats['active'] . ' aktivnih'; require __DIR__ . '/../partials/stat.php'; ?>
  <?php $label = 'Potečejo v 30 dneh'; $value = $stats['expiring']; $icon = 'clock'; $tone = 'amber'; $hint = '<a class="text-amber-600 hover:underline" href="/admin/domains?status=expiring">Poglej seznam →</a>'; require __DIR__ . '/../partials/stat.php'; ?>
  <?php $label = 'Klienti'; $value = $clients; $icon = 'users'; $tone = 'green'; $hint = null; require __DIR__ . '/../partials/stat.php'; ?>
  <?php $label = 'Prihodek ta mesec'; $value = money($revenue); $icon = 'wallet'; $tone = 'brand'; $hint = $stats['expired'] ? '<span class="text-rose-600">' . $stats['expired'] . ' poteklih domen</span>' : null; require __DIR__ . '/../partials/stat.php'; ?>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
  <div class="xl:col-span-2"><?php require __DIR__ . '/../partials/timeline.php'; ?></div>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Domene po registrarjih</h3><a href="/admin/registrars" class="text-xs font-medium text-brand-600">Upravljaj</a></div>
    <div class="space-y-4 p-5">
      <?php $sum = max(1, array_sum(array_column($byRegistrar, 'cnt')));
      foreach ($byRegistrar as $r): $m = App\Registrars\RegistrarFactory::meta($r['driver']); ?>
        <div class="flex items-center gap-3">
          <?= registrar_logo($m['name'], $m['color'], 'h-8 w-8 text-xs') ?>
          <div class="flex-1">
            <div class="flex justify-between text-sm"><span class="font-medium"><?= e($r['label']) ?></span><span class="tabular-nums text-slate-500"><?= $r['cnt'] ?></span></div>
            <div class="mt-1.5 h-1.5 rounded-full bg-slate-100 dark:bg-white/5"><div class="h-full rounded-full" style="width: <?= round($r['cnt'] / $sum * 100) ?>%; background: <?= e($m['color']) ?>"></div></div>
          </div>
        </div>
      <?php endforeach; if (!$byRegistrar): ?>
        <div class="py-6 text-center text-sm text-slate-500">Noben registrar ni omogočen.<br><a href="/admin/registrars" class="mt-2 inline-block font-medium text-brand-600">Nastavi registrarja →</a></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
  <div class="card xl:col-span-2">
    <div class="card-header"><h3 class="card-title">Domene, ki kmalu potečejo</h3><a href="/admin/domains?status=expiring" class="text-xs font-medium text-brand-600">Vse</a></div>
    <div class="overflow-x-auto">
      <table class="table">
        <thead><tr><th>Domena</th><th>Klient</th><th>Poteče</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($expiring as $d): ?>
          <tr>
            <td><a href="/admin/domains/<?= $d['id'] ?>" class="font-medium text-slate-900 hover:text-brand-600 dark:text-white"><?= e($d['name']) ?></a></td>
            <td><?= $d['first_name'] ? e($d['first_name'] . ' ' . $d['last_name']) : '<span class="text-slate-400">Nedodeljena</span>' ?></td>
            <td><?php $date = $d['expires_at']; require __DIR__ . '/../partials/expiry.php'; ?></td>
            <td class="text-right"><?= $d['auto_renew'] ? '<span class="text-xs text-emerald-600">samodejno</span>' : '' ?></td>
          </tr>
        <?php endforeach; if (!$expiring): ?>
          <tr><td colspan="4" class="py-10 text-center text-slate-500">V naslednjih 60 dneh ne poteče nobena domena. 🎉</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Zadnja aktivnost</h3><a href="/admin/activity" class="text-xs font-medium text-brand-600">Dnevnik</a></div>
    <ul class="divide-y divide-slate-100 dark:divide-white/5">
      <?php foreach ($activity as $a): ?>
        <li class="flex gap-3 px-5 py-3">
          <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full <?= str_contains($a['action'], 'error') || str_contains($a['action'], 'failed') ? 'bg-rose-500' : 'bg-brand-500' ?>"></span>
          <div class="min-w-0">
            <p class="truncate text-sm text-slate-700 dark:text-slate-300"><?= e($a['description']) ?></p>
            <p class="text-xs text-slate-400"><?= e(trim(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? '')) ?: 'Sistem') ?> · <?= fmt_date($a['created_at'], 'd. m. H:i') ?></p>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>
