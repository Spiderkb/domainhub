<div class="card" x-data="{ add: false }">
  <div class="card-header flex-wrap">
    <form class="flex flex-1 flex-wrap items-center gap-2">
      <div class="relative w-full max-w-xs"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('search', 'h-4 w-4') ?></span><input class="input py-2 pl-9" name="q" value="<?= e($q) ?>" placeholder="Domena ali e-pošta…"></div>
      <select name="status" class="input w-auto py-2" onchange="this.form.submit()">
        <?php foreach (['' => 'Vsi statusi', 'active' => 'Aktivne', 'expiring' => 'Potečejo v 30 dneh', 'expired' => 'Potekle', 'transfer' => 'V prenosu', 'pending' => 'V obdelavi', 'unassigned' => 'Nedodeljene'] as $k => $l): ?>
          <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach; ?>
      </select>
      <select name="registrar" class="input w-auto py-2" onchange="this.form.submit()">
        <option value="">Vsi registrarji</option>
        <?php foreach ($registrars as $r): ?><option value="<?= $r['id'] ?>" <?= $registrar == $r['id'] ? 'selected' : '' ?>><?= e($r['label']) ?></option><?php endforeach; ?>
      </select>
    </form>
    <div class="flex gap-2">
      <form method="post" action="/admin/domains/sync-all"><?= csrf_field() ?><button class="btn-secondary" title="Osveži 50 najdlje nesinhroniziranih domen"><?= icon('refresh', 'h-4 w-4') ?>Sinhroniziraj</button></form>
      <button class="btn-primary" @click="add = true"><?= icon('plus', 'h-4 w-4') ?>Dodaj domeno</button>
    </div>
  </div>
  <div class="overflow-x-auto">
    <table class="table">
      <thead><tr><th>Domena</th><th>Klient</th><th>Registrar</th><th>Status</th><th>Poteče</th><th class="text-center">Zaklep</th><th class="text-center">Auto</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $d): ?>
        <tr>
          <td><a href="/admin/domains/<?= $d['id'] ?>" class="font-medium text-slate-900 hover:text-brand-600 dark:text-white"><?= e($d['name']) ?></a></td>
          <td><?= $d['email'] ? '<a href="/admin/clients/' . (int)$d['user_id'] . '" class="hover:text-brand-600">' . e($d['first_name'] . ' ' . $d['last_name']) . '</a>' : '<span class="rounded-md bg-amber-50 px-1.5 py-0.5 text-xs text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">nedodeljena</span>' ?></td>
          <td><?php if ($d['driver']): $m = App\Registrars\RegistrarFactory::meta($d['driver']); ?><span class="inline-flex items-center gap-2"><?= registrar_logo($m['name'], $m['color'], 'h-6 w-6 text-[10px] rounded-lg') ?><?= e($d['registrar_label']) ?></span><?php else: ?>—<?php endif; ?></td>
          <td><?= status_badge($d['status']) ?></td>
          <td><?php $date = $d['expires_at']; require __DIR__ . '/../partials/expiry.php'; ?></td>
          <td class="text-center"><?= $d['locked'] ? '<span class="text-emerald-600">' . icon('lock', 'h-4 w-4 inline') . '</span>' : '<span class="text-slate-300">' . icon('unlock', 'h-4 w-4 inline') . '</span>' ?></td>
          <td class="text-center"><?= $d['auto_renew'] ? '<span class="text-emerald-600">' . icon('check', 'h-4 w-4 inline') . '</span>' : '<span class="text-slate-300">—</span>' ?></td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="py-12 text-center text-slate-500">Ni domen, ki bi ustrezale filtru.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php require __DIR__ . '/../partials/pagination.php'; ?>

  <!-- modal: dodaj domeno -->
  <div x-show="add" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm" x-transition.opacity @keydown.escape.window="add = false">
    <form method="post" action="/admin/domains" class="card w-full max-w-lg" @click.outside="add = false">
      <?= csrf_field() ?>
      <div class="card-header"><h3 class="card-title">Dodaj obstoječo domeno</h3><button type="button" @click="add = false" class="text-slate-400"><?= icon('x', 'h-4 w-4') ?></button></div>
      <div class="space-y-4 p-5">
        <div><label class="label">Ime domene</label><input class="input" name="name" placeholder="primer.si" required></div>
        <div><label class="label">Registrar</label><select class="input" name="registrar_id"><option value="">—</option><?php foreach ($registrars as $r): ?><option value="<?= $r['id'] ?>"><?= e($r['label']) ?></option><?php endforeach; ?></select><p class="help">Če izberete registrarja, se podatki takoj sinhronizirajo.</p></div>
        <div><label class="label">Klient</label><select class="input" name="user_id"><option value="">Nedodeljena</option><?php foreach ($clients as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['first_name'] . ' ' . $c['last_name'] . ' (' . $c['email'] . ')') ?></option><?php endforeach; ?></select></div>
        <div><label class="label">Datum poteka</label><input class="input" type="date" name="expires_at"></div>
      </div>
      <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-white/5"><button type="button" class="btn-secondary" @click="add = false">Prekliči</button><button class="btn-primary">Dodaj</button></div>
    </form>
  </div>
</div>
