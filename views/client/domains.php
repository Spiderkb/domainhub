<div class="card">
  <div class="card-header">
    <form class="relative w-full max-w-xs"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('search', 'h-4 w-4') ?></span><input class="input py-2 pl-9" name="q" value="<?= e($q) ?>" placeholder="Išči med domenami…"></form>
    <div class="flex gap-2"><a href="/client/transfer" class="btn-secondary"><?= icon('transfer', 'h-4 w-4') ?>Prenos</a><a href="/client/search" class="btn-primary"><?= icon('plus', 'h-4 w-4') ?>Nova domena</a></div>
  </div>
  <div class="overflow-x-auto">
    <table class="table">
      <thead><tr><th>Domena</th><th>Status</th><th>Poteče</th><th class="text-center">Zaklep</th><th class="text-center">Samodejno</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $d): ?>
        <tr class="cursor-pointer" onclick="location='/client/domains/<?= $d['id'] ?>'">
          <td class="font-medium text-slate-900 dark:text-white"><?= e($d['name']) ?></td>
          <td><?= status_badge($d['status']) ?></td>
          <td><?php $date = $d['expires_at']; require __DIR__ . '/../partials/expiry.php'; ?></td>
          <td class="text-center"><?= $d['locked'] ? '<span class="text-emerald-600">' . icon('lock', 'h-4 w-4 inline') . '</span>' : '<span class="text-amber-500">' . icon('unlock', 'h-4 w-4 inline') . '</span>' ?></td>
          <td class="text-center"><?= $d['auto_renew'] ? '<span class="text-emerald-600">' . icon('check', 'h-4 w-4 inline') . '</span>' : '<span class="text-slate-300">—</span>' ?></td>
          <td class="text-right"><span class="text-sm font-medium text-brand-600">Upravljaj →</span></td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="py-12 text-center text-slate-500">Ni domen.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php require __DIR__ . '/../partials/pagination.php'; ?>
</div>
