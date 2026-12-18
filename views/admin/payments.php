<div class="mb-6 grid gap-4 sm:grid-cols-3">
  <?php $label = 'Prejeta plačila ta mesec'; $value = money($sum); $icon = 'wallet'; $tone = 'green'; $hint = null; require __DIR__ . '/../partials/stat.php'; ?>
  <div class="card flex items-center gap-4 p-5 sm:col-span-2">
    <?= registrar_logo('Stripe', '#635bff', 'h-12 w-12 text-base') ?>
    <div class="flex-1">
      <p class="font-semibold">Stripe <?= $stripe ? ($testMode ? '<span class="ml-1 rounded-md bg-amber-50 px-1.5 py-0.5 text-xs text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">testni način</span>' : '<span class="ml-1 rounded-md bg-emerald-50 px-1.5 py-0.5 text-xs text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">aktiven</span>') : '<span class="ml-1 rounded-md bg-slate-100 px-1.5 py-0.5 text-xs text-slate-500 dark:bg-white/5">onemogočen</span>' ?></p>
      <p class="text-sm text-slate-500">Klienti polnijo dobroimetje prek Stripe Checkout.</p>
    </div>
    <a href="/admin/settings#payments" class="btn-secondary">Nastavitve</a>
  </div>
</div>
<div class="card">
  <div class="overflow-x-auto"><table class="table">
    <thead><tr><th>Datum</th><th>Klient</th><th>Referenca</th><th class="text-right">Znesek</th><th>Status</th></tr></thead>
    <tbody>
    <?php $st = ['paid' => ['Plačano', 'active'], 'pending' => ['Čaka', 'pending'], 'expired' => ['Poteklo', 'cancelled'], 'failed' => ['Neuspešno', 'expired']];
    foreach ($rows as $p): [$lbl, $badge] = $st[$p['status']] ?? [$p['status'], 'pending']; ?>
      <tr>
        <td class="whitespace-nowrap text-slate-500"><?= fmt_date($p['paid_at'] ?? $p['created_at'], 'd. m. Y H:i') ?></td>
        <td><a href="/admin/clients/<?= (int)$p['user_id'] ?>" class="hover:text-brand-600"><?= e($p['first_name'] . ' ' . $p['last_name']) ?></a><div class="text-xs text-slate-400"><?= e($p['email']) ?></div></td>
        <td class="font-mono text-xs text-slate-500"><?= e(mb_strimwidth($p['provider_ref'], 0, 28, '…')) ?></td>
        <td class="text-right font-medium tabular-nums"><?= money($p['amount'], $p['currency']) ?></td>
        <td><?= str_replace(['Aktivna', 'V obdelavi', 'Preklicana', 'Potekla'], [$lbl, $lbl, $lbl, $lbl], status_badge($badge)) ?></td>
      </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="py-12 text-center text-slate-500">Še ni plačil.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?php require __DIR__ . '/../partials/pagination.php'; ?>
</div>
