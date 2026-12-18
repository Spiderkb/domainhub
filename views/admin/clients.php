<div class="card">
  <div class="card-header">
    <form class="relative w-full max-w-xs"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('search', 'h-4 w-4') ?></span><input class="input py-2 pl-9" name="q" value="<?= e($q) ?>" placeholder="Ime, e-pošta, podjetje…"></form>
    <a href="/admin/clients/new" class="btn-primary"><?= icon('plus', 'h-4 w-4') ?>Nov klient</a>
  </div>
  <div class="overflow-x-auto">
    <table class="table">
      <thead><tr><th>Klient</th><th>Podjetje</th><th class="text-right">Domene</th><th class="text-right">Dobroimetje</th><th>Status</th><th>Zadnja prijava</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $c): ?>
        <tr class="cursor-pointer" onclick="location='/admin/clients/<?= $c['id'] ?>'">
          <td>
            <div class="flex items-center gap-3">
              <div class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700 dark:bg-brand-500/10 dark:text-brand-400"><?= e(mb_substr($c['first_name'], 0, 1) . mb_substr($c['last_name'], 0, 1)) ?></div>
              <div><div class="font-medium text-slate-900 dark:text-white"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></div><div class="text-xs text-slate-500"><?= e($c['email']) ?></div></div>
            </div>
          </td>
          <td><?= e($c['company'] ?: '—') ?></td>
          <td class="text-right tabular-nums"><?= (int)$c['domain_count'] ?></td>
          <td class="text-right tabular-nums"><?= money($c['balance']) ?></td>
          <td><?= status_badge($c['status']) ?></td>
          <td class="text-slate-500"><?= fmt_date($c['last_login_at'], 'd. m. Y H:i') ?></td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="py-12 text-center text-slate-500">Ni klientov.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php require __DIR__ . '/../partials/pagination.php'; ?>
</div>
