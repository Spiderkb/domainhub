<div class="grid gap-6 lg:grid-cols-3">
  <div class="space-y-6">
    <div class="card p-5">
      <div class="flex items-center gap-4">
        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-lg font-semibold text-brand-700 dark:bg-brand-500/10 dark:text-brand-400"><?= e(mb_substr($client['first_name'], 0, 1) . mb_substr($client['last_name'], 0, 1)) ?></div>
        <div><h2 class="font-semibold"><?= e($client['first_name'] . ' ' . $client['last_name']) ?></h2><p class="text-sm text-slate-500"><?= e($client['company'] ?: 'Fizična oseba') ?></p></div>
      </div>
      <dl class="mt-5 space-y-3 text-sm">
        <?php foreach (['E-pošta' => $client['email'], 'Telefon' => $client['phone'], 'Naslov' => trim($client['address'] . ', ' . $client['zip'] . ' ' . $client['city'], ', '), 'Država' => $client['country'], 'Ustvarjen' => fmt_date($client['created_at'])] as $k => $v): ?>
          <div class="flex justify-between gap-4"><dt class="text-slate-500"><?= $k ?></dt><dd class="text-right font-medium"><?= e($v ?: '—') ?></dd></div>
        <?php endforeach; ?>
        <div class="flex justify-between"><dt class="text-slate-500">Status</dt><dd><?= status_badge($client['status']) ?></dd></div>
      </dl>
      <a href="/admin/clients/<?= $client['id'] ?>/edit" class="btn-secondary mt-5 w-full"><?= icon('edit', 'h-4 w-4') ?>Uredi</a>
    </div>
    <form method="post" action="/admin/clients/<?= $client['id'] ?>/credit" class="card p-5">
      <?= csrf_field() ?>
      <div class="flex items-center justify-between"><h3 class="card-title">Dobroimetje</h3><span class="text-xl font-semibold tabular-nums"><?= money($client['balance']) ?></span></div>
      <div class="mt-4 space-y-3">
        <input class="input" name="amount" placeholder="Znesek (npr. 50 ali -10)" required>
        <input class="input" name="description" placeholder="Opis (neobvezno)">
        <button class="btn-primary w-full"><?= icon('wallet', 'h-4 w-4') ?>Knjiži</button>
      </div>
    </form>
  </div>
  <div class="space-y-6 lg:col-span-2">
    <div class="grid grid-cols-3 gap-4">
      <?php foreach ([['Domene', $stats['total'], ''], ['Potečejo v 30 d', $stats['expiring'], 'text-amber-600'], ['Potekle', $stats['expired'], 'text-rose-600']] as [$l, $v, $c]): ?>
        <div class="card p-4"><p class="text-xs text-slate-500"><?= $l ?></p><p class="mt-1 text-2xl font-semibold <?= $c ?>"><?= $v ?></p></div>
      <?php endforeach; ?>
    </div>
    <div class="card">
      <div class="card-header"><h3 class="card-title">Domene</h3></div>
      <div class="overflow-x-auto"><table class="table">
        <thead><tr><th>Domena</th><th>Registrar</th><th>Status</th><th>Poteče</th></tr></thead>
        <tbody>
        <?php foreach ($domains as $d): ?>
          <tr><td><a class="font-medium text-slate-900 hover:text-brand-600 dark:text-white" href="/admin/domains/<?= $d['id'] ?>"><?= e($d['name']) ?></a></td><td><?= e($d['registrar_label'] ?? '—') ?></td><td><?= status_badge($d['status']) ?></td><td><?php $date = $d['expires_at']; require __DIR__ . '/../partials/expiry.php'; ?></td></tr>
        <?php endforeach; if (!$domains): ?><tr><td colspan="4" class="py-8 text-center text-slate-500">Klient nima domen.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </div>
    <div class="card">
      <div class="card-header"><h3 class="card-title">Transakcije</h3></div>
      <?php $transactions = $transactions; require __DIR__ . '/../partials/transactions.php'; ?>
    </div>
  </div>
</div>
