<?php
$base = "/$area/domains/{$domain['id']}";
$can = fn(string $c) => in_array($c, $caps, true);
$days = days_until($domain['expires_at']);
$meta = $domain['registrar_driver'] ? App\Registrars\RegistrarFactory::meta($domain['registrar_driver']) : null;
?>
<a href="/<?= $area ?>/domains" class="mb-4 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700">← Vse domene</a>

<!-- glava -->
<div class="card relative overflow-hidden p-6">
  <div class="absolute inset-y-0 right-0 w-1/2 bg-gradient-to-l from-brand-50 to-transparent dark:from-brand-500/5"></div>
  <div class="relative flex flex-wrap items-center gap-6">
    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-600 text-white shadow-lg shadow-brand-600/30"><?= icon('globe', 'h-7 w-7') ?></div>
    <div class="min-w-0 flex-1">
      <div class="flex flex-wrap items-center gap-3"><h2 class="truncate text-2xl font-semibold tracking-tight"><?= e($domain['name']) ?></h2><?= status_badge($domain['status']) ?></div>
      <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-500">
        <?php if ($meta): ?><span class="inline-flex items-center gap-1.5"><?= registrar_logo($meta['name'], $meta['color'], 'h-5 w-5 text-[9px] rounded-md') ?><?= e($domain['registrar_label']) ?></span><?php endif; ?>
        <span>Registrirana <?= fmt_date($domain['registered_at']) ?></span>
        <?php if ($domain['last_synced_at']): ?><span>Sinhronizirano <?= fmt_date($domain['last_synced_at'], 'd. m. H:i') ?></span><?php endif; ?>
      </p>
    </div>
    <div class="flex gap-2">
      <a href="http://<?= e($domain['name']) ?>" target="_blank" rel="noopener" class="btn-secondary"><?= icon('external', 'h-4 w-4') ?>Obišči</a>
      <form method="post" action="<?= $base ?>/sync"><?= csrf_field() ?><button class="btn-secondary"><?= icon('refresh', 'h-4 w-4') ?>Osveži</button></form>
    </div>
  </div>
  <div class="relative mt-6 grid gap-4 border-t border-slate-100 pt-6 sm:grid-cols-4 dark:border-white/5">
    <div><p class="text-xs text-slate-500">Poteče</p><p class="mt-1 font-semibold <?= $days !== null && $days <= 30 ? 'text-amber-600' : '' ?>"><?= fmt_date($domain['expires_at']) ?></p><p class="text-xs text-slate-400"><?= $days === null ? '' : ($days < 0 ? 'poteklo' : "še $days dni") ?></p></div>
    <div><p class="text-xs text-slate-500">Zaklep prenosa</p><p class="mt-1 inline-flex items-center gap-1.5 font-semibold <?= $domain['locked'] ? 'text-emerald-600' : 'text-amber-600' ?>"><?= icon($domain['locked'] ? 'lock' : 'unlock', 'h-4 w-4') ?><?= $domain['locked'] ? 'Zaklenjena' : 'Odklenjena' ?></p></div>
    <div><p class="text-xs text-slate-500">Samodejno podaljšanje</p><p class="mt-1 font-semibold"><?= $domain['auto_renew'] ? 'Vklopljeno' : 'Izklopljeno' ?></p></div>
    <div><p class="text-xs text-slate-500">Cena podaljšanja</p><p class="mt-1 font-semibold"><?= $tld ? money($tld['renew_price']) . ' / leto' : '—' ?></p></div>
  </div>
</div>

<div class="mt-6" x-data="{ tab: location.hash.slice(1) || 'ns' }" x-init="$watch('tab', t => history.replaceState(null, '', '#' + t))">
  <div class="mb-6 flex gap-1 overflow-x-auto rounded-2xl bg-slate-100 p-1 dark:bg-white/5">
    <?php foreach (['ns' => ['server', 'Imenski strežniki'], 'dns' => ['layers', 'DNS zapisi'], 'security' => ['shield', 'Varnost in prenos'], 'renew' => ['clock', 'Podaljšanje']] + ($area === 'admin' ? ['admin' => ['settings', 'Administracija']] : []) + ['log' => ['activity', 'Zgodovina']] as $k => [$ic, $label]): ?>
      <button @click="tab = '<?= $k ?>'" :class="tab === '<?= $k ?>' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-white' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'" class="flex items-center gap-2 whitespace-nowrap rounded-xl px-4 py-2 text-sm font-medium transition"><?= icon($ic, 'h-4 w-4') ?><?= $label ?></button>
    <?php endforeach; ?>
  </div>

  <!-- imenski strežniki -->
  <div x-show="tab === 'ns'" x-cloak class="card">
    <div class="card-header"><h3 class="card-title">Imenski strežniki</h3></div>
    <?php if ($can('nameservers')): ?>
    <form method="post" action="<?= $base ?>/nameservers" class="p-5" x-data="{ ns: <?= e(json_encode(array_values($nameservers ?: ['', '']))) ?> }">
      <?= csrf_field() ?>
      <div class="space-y-3">
        <template x-for="(n, i) in ns" :key="i">
          <div class="flex items-center gap-3">
            <span class="w-10 text-xs font-medium text-slate-400" x-text="'NS' + (i + 1)"></span>
            <input class="input font-mono" :name="'ns[' + i + ']'" x-model="ns[i]" placeholder="ns1.primer.com">
            <button type="button" class="btn-ghost p-2" @click="ns.splice(i, 1)" x-show="ns.length > 2"><?= icon('trash', 'h-4 w-4') ?></button>
          </div>
        </template>
      </div>
      <div class="mt-4 flex flex-wrap justify-between gap-2">
        <button type="button" class="btn-ghost" @click="ns.push('')" x-show="ns.length < 13"><?= icon('plus', 'h-4 w-4') ?>Dodaj strežnik</button>
        <button class="btn-primary">Shrani imenske strežnike</button>
      </div>
      <p class="help mt-4">Sprememba se po internetu razširi v nekaj urah (do 48 ur).</p>
    </form>
    <?php else: ?>
      <div class="p-5">
        <ul class="space-y-2 font-mono text-sm"><?php foreach ($nameservers as $n): ?><li class="rounded-lg bg-slate-50 px-3 py-2 dark:bg-white/5"><?= e($n) ?></li><?php endforeach; ?></ul>
        <p class="mt-4 text-sm text-slate-500">Ta registrar ne omogoča spremembe imenskih strežnikov prek API-ja.</p>
      </div>
    <?php endif; ?>
  </div>

  <!-- DNS -->
  <div x-show="tab === 'dns'" x-cloak class="card" x-data="dnsEditor('<?= $base ?>/dns')" x-init="$watch('tab', t => t === 'dns' && !loaded && load()); tab === 'dns' && load()">
    <div class="card-header">
      <h3 class="card-title">DNS zapisi</h3>
      <?php if ($can('dns')): ?><div class="flex gap-2"><button class="btn-secondary py-1.5" @click="add()"><?= icon('plus', 'h-4 w-4') ?>Zapis</button><button class="btn-primary py-1.5" @click="save()" :disabled="saving"><span x-text="saving ? 'Shranjujem…' : 'Shrani spremembe'"></span></button></div><?php endif; ?>
    </div>
    <?php if ($can('dns')): ?>
      <div x-show="loading" class="p-10 text-center text-sm text-slate-500">Nalagam zapise pri registrarju…</div>
      <div x-show="error" x-cloak class="m-5 rounded-xl bg-rose-50 p-4 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-400" x-text="error"></div>
      <div x-show="message" x-cloak class="m-5 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400" x-text="message"></div>
      <div x-show="loaded && !loading" class="overflow-x-auto">
        <table class="table">
          <thead><tr><th class="w-28">Tip</th><th>Gostitelj</th><th>Vrednost</th><th class="w-32">TTL</th><th class="w-28">Prioriteta</th><th class="w-12"></th></tr></thead>
          <tbody>
            <template x-for="(r, i) in records" :key="i">
              <tr>
                <td><select class="input py-1.5" x-model="r.type"><template x-for="t in types"><option :value="t" x-text="t" :selected="t === r.type"></option></template></select></td>
                <td><input class="input py-1.5 font-mono" x-model="r.host" placeholder="@"></td>
                <td><input class="input py-1.5 font-mono" x-model="r.value"></td>
                <td><input class="input py-1.5" type="number" x-model.number="r.ttl"></td>
                <td><input class="input py-1.5" type="number" x-model.number="r.priority" :disabled="!['MX','SRV'].includes(r.type)"></td>
                <td><button class="btn-ghost p-1.5" @click="records.splice(i, 1)"><?= icon('trash', 'h-4 w-4') ?></button></td>
              </tr>
            </template>
            <tr x-show="!records.length"><td colspan="6" class="py-8 text-center text-slate-500">Ni zapisov.</td></tr>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="p-5 text-sm text-slate-500">Ta registrar ne omogoča urejanja DNS prek API-ja. DNS urejajte pri ponudniku, na katerega kažejo imenski strežniki.</p>
    <?php endif; ?>
  </div>

  <!-- varnost -->
  <div x-show="tab === 'security'" x-cloak class="grid gap-6 md:grid-cols-2">
    <div class="card p-5">
      <div class="flex items-start gap-4">
        <span class="rounded-xl p-2.5 <?= $domain['locked'] ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10' : 'bg-amber-50 text-amber-600 dark:bg-amber-500/10' ?>"><?= icon($domain['locked'] ? 'lock' : 'unlock') ?></span>
        <div class="flex-1"><h3 class="card-title">Zaklep prenosa</h3><p class="mt-1 text-sm text-slate-500">Zaklenjene domene ni mogoče prenesti k drugemu registrarju. Pred prenosom jo odklenite.</p></div>
      </div>
      <?php if ($can('lock')): ?>
      <form method="post" action="<?= $base ?>/lock" class="mt-5" <?= $domain['locked'] ? 'data-confirm="Odklenem domeno? S tem omogočite prenos k drugemu registrarju."' : '' ?>><?= csrf_field() ?>
        <button class="<?= $domain['locked'] ? 'btn-secondary' : 'btn-primary' ?> w-full"><?= $domain['locked'] ? 'Odkleni domeno' : 'Zakleni domeno' ?></button>
      </form>
      <?php else: ?><p class="mt-5 text-xs text-slate-400">Ni podprto pri tem registrarju.</p><?php endif; ?>
    </div>
    <div class="card p-5" x-data="{ code: null, loading: false, err: null, copied: false }">
      <div class="flex items-start gap-4">
        <span class="rounded-xl bg-brand-50 p-2.5 text-brand-600 dark:bg-brand-500/10"><?= icon('key') ?></span>
        <div class="flex-1"><h3 class="card-title">EPP / avtorizacijska koda</h3><p class="mt-1 text-sm text-slate-500">Koda je potrebna za prenos domene k drugemu ponudniku. Ne delite je z nikomer.</p></div>
      </div>
      <?php if ($can('epp')): ?>
      <div class="mt-5">
        <button class="btn-secondary w-full" x-show="!code" :disabled="loading" @click="loading = true; err = null; const r = await api('<?= $base ?>/epp', {method: 'POST'}); loading = false; r.ok ? code = r.code || '(prazno)' : err = r.error">
          <?= icon('eye', 'h-4 w-4') ?><span x-text="loading ? 'Pridobivam…' : 'Prikaži kodo'"></span>
        </button>
        <div x-show="code" x-cloak class="flex items-center gap-2 rounded-xl bg-slate-900 p-3 font-mono text-sm text-emerald-400">
          <span class="flex-1 break-all" x-text="code"></span>
          <button class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white" @click="navigator.clipboard.writeText(code); copied = true; setTimeout(() => copied = false, 1500)"><span x-show="!copied"><?= icon('copy', 'h-4 w-4') ?></span><span x-show="copied"><?= icon('check', 'h-4 w-4') ?></span></button>
        </div>
        <p x-show="err" x-text="err" class="mt-2 text-sm text-rose-600"></p>
      </div>
      <?php else: ?><p class="mt-5 text-xs text-slate-400">Ni podprto pri tem registrarju – kodo pridobite pri registrarju ali registru.</p><?php endif; ?>
    </div>
  </div>

  <!-- podaljšanje -->
  <div x-show="tab === 'renew'" x-cloak class="grid gap-6 md:grid-cols-2">
    <form method="post" action="<?= $base ?>/renew" class="card p-5" x-data="{ years: 1, price: <?= (float)($tld['renew_price'] ?? 0) ?> }" data-confirm="Potrdite podaljšanje domene?">
      <?= csrf_field() ?>
      <h3 class="card-title">Ročno podaljšanje</h3>
      <p class="mt-1 text-sm text-slate-500">Trenutni potek: <strong><?= fmt_date($domain['expires_at']) ?></strong></p>
      <div class="mt-5 grid grid-cols-5 gap-2">
        <?php foreach ([1, 2, 3, 5, 10] as $y): ?>
          <button type="button" @click="years = <?= $y ?>" :class="years === <?= $y ?> ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400' : 'border-slate-200 dark:border-white/10'" class="rounded-xl border px-2 py-3 text-center text-sm font-medium transition"><?= $y ?> <?= $y === 1 ? 'leto' : 'let' ?></button>
        <?php endforeach; ?>
      </div>
      <input type="hidden" name="years" :value="years">
      <div class="mt-5 flex items-center justify-between rounded-xl bg-slate-50 p-4 dark:bg-white/5"><span class="text-sm text-slate-500">Skupaj</span><span class="text-xl font-semibold tabular-nums" x-text="money(price * years)"></span></div>
      <?php if ($area === 'admin'): ?><label class="mt-4 flex items-center gap-2 text-sm"><input type="checkbox" name="charge" value="1"> Bremeni dobroimetje klienta</label><?php endif; ?>
      <button class="btn-primary mt-5 w-full" <?= $can('renew') ? '' : 'disabled' ?>>Podaljšaj</button>
      <?php if (!$can('renew')): ?><p class="help">Registrar ne podpira podaljšanja prek API-ja.</p><?php endif; ?>
    </form>
    <div class="card p-5">
      <h3 class="card-title">Samodejno podaljšanje</h3>
      <p class="mt-1 text-sm text-slate-500">Ko je vklopljeno, registrar domeno podaljša pred potekom (če ima vaš račun dovolj sredstev).</p>
      <form method="post" action="<?= $base ?>/autorenew" class="mt-5"><?= csrf_field() ?>
        <button class="flex w-full items-center justify-between rounded-xl border border-slate-200 p-4 text-left dark:border-white/10">
          <span class="text-sm font-medium"><?= $domain['auto_renew'] ? 'Vklopljeno' : 'Izklopljeno' ?></span>
          <span class="toggle <?= $domain['auto_renew'] ? 'on' : '' ?>"><span></span></span>
        </button>
      </form>
    </div>
  </div>

  <?php if ($area === 'admin'): ?>
  <!-- administracija -->
  <div x-show="tab === 'admin'" x-cloak class="grid gap-6 md:grid-cols-3">
    <form method="post" action="/admin/domains/<?= $domain['id'] ?>" class="card md:col-span-2">
      <?= csrf_field() ?>
      <div class="card-header"><h3 class="card-title">Lastnosti domene</h3></div>
      <div class="grid gap-5 p-5 sm:grid-cols-2">
        <div><label class="label">Klient</label><select class="input" name="user_id"><option value="">Nedodeljena</option><?php foreach ($clients as $c): ?><option value="<?= $c['id'] ?>" <?= $domain['user_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['first_name'] . ' ' . $c['last_name'] . ' – ' . $c['email']) ?></option><?php endforeach; ?></select></div>
        <div><label class="label">Registrar</label><select class="input" name="registrar_id"><option value="">—</option><?php foreach ($registrars as $r): ?><option value="<?= $r['id'] ?>" <?= $domain['registrar_id'] == $r['id'] ? 'selected' : '' ?>><?= e($r['label']) ?></option><?php endforeach; ?></select></div>
        <div><label class="label">Status</label><select class="input" name="status"><?php foreach (['active' => 'Aktivna', 'pending' => 'V obdelavi', 'transfer' => 'Prenos', 'expired' => 'Potekla', 'suspended' => 'Suspendirana', 'cancelled' => 'Preklicana'] as $k => $l): ?><option value="<?= $k ?>" <?= $domain['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div><label class="label">Datum poteka</label><input class="input" type="date" name="expires_at" value="<?= e($domain['expires_at']) ?>"></div>
        <div class="sm:col-span-2"><label class="label">Interne opombe</label><textarea class="input" name="notes" rows="3"><?= e($domain['notes']) ?></textarea></div>
        <div class="sm:col-span-2"><p class="text-xs text-slate-500">ID naročila pri registrarju: <code><?= e($domain['order_id'] ?: '—') ?></code></p></div>
      </div>
      <div class="flex justify-end border-t border-slate-100 px-5 py-4 dark:border-white/5"><button class="btn-primary">Shrani</button></div>
    </form>
    <div class="card h-fit border-rose-200 p-5 dark:border-rose-500/20">
      <h3 class="card-title text-rose-600">Nevarno območje</h3>
      <p class="mt-1 text-sm text-slate-500">Odstrani domeno iz sistema. Pri registrarju ostane nespremenjena.</p>
      <form method="post" action="/admin/domains/<?= $domain['id'] ?>/delete" class="mt-4" data-confirm="Res odstranim domeno iz sistema?"><?= csrf_field() ?><button class="btn-danger w-full"><?= icon('trash', 'h-4 w-4') ?>Odstrani iz sistema</button></form>
    </div>
  </div>
  <?php endif; ?>

  <!-- zgodovina -->
  <div x-show="tab === 'log'" x-cloak class="card">
    <ul class="divide-y divide-slate-100 dark:divide-white/5">
      <?php foreach ($log as $l): ?>
        <li class="flex items-center gap-4 px-5 py-3 text-sm"><span class="w-32 shrink-0 text-xs text-slate-400"><?= fmt_date($l['created_at'], 'd. m. Y H:i') ?></span><span class="<?= str_contains($l['action'], 'error') ? 'text-rose-600' : '' ?>"><?= e($l['description']) ?></span></li>
      <?php endforeach; if (!$log): ?><li class="p-8 text-center text-sm text-slate-500">Ni zabeleženih dogodkov.</li><?php endif; ?>
    </ul>
  </div>
</div>

<script>
function dnsEditor(url) {
  return {
    records: [], loaded: false, loading: false, saving: false, error: null, message: null,
    types: ['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'SRV', 'CAA', 'NS'],
    async load() {
      if (this.loading) return;
      this.loading = true; this.error = null;
      const r = await api(url);
      this.loading = false;
      if (r.ok) { this.records = r.records.map(x => ({ ...x, ttl: x.ttl || 3600 })); this.loaded = true; }
      else this.error = r.error;
    },
    add() { this.records.push({ type: 'A', host: '@', value: '', ttl: 3600, priority: null }); },
    async save() {
      this.saving = true; this.error = null; this.message = null;
      const r = await api(url, { method: 'POST', body: JSON.stringify({ records: this.records }) });
      this.saving = false;
      r.ok ? (this.message = r.message, setTimeout(() => this.message = null, 4000)) : this.error = r.error;
    },
  };
}
</script>
