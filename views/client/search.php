<div x-data="domainSearch(<?= e(json_encode($q)) ?>)" x-init="q && search()">
  <div class="mx-auto max-w-3xl text-center">
    <h2 class="text-3xl font-semibold tracking-tight">Poiščite popolno domeno</h2>
    <p class="mt-2 text-slate-500">Vpišite ime ali celotno domeno. Preverimo razpoložljivost pri registrarjih v realnem času.</p>
    <form @submit.prevent="search()" class="mt-8 flex gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-lg shadow-slate-900/5 dark:border-white/10 dark:bg-slate-900">
      <span class="flex items-center pl-3 text-slate-400"><?= icon('search') ?></span>
      <input x-model="q" class="flex-1 border-0 bg-transparent px-2 text-lg focus:outline-none" placeholder="mojepodjetje" autofocus autocomplete="off" spellcheck="false">
      <button class="btn-primary px-6" :disabled="loading"><span x-show="!loading">Preveri</span><span x-show="loading" x-cloak>Preverjam…</span></button>
    </form>
  </div>

  <div class="mx-auto mt-8 max-w-3xl">
    <div x-show="error" x-cloak class="rounded-xl bg-rose-50 p-4 text-sm text-rose-700 dark:bg-rose-500/10" x-text="error"></div>
    <div x-show="loading" x-cloak class="space-y-3">
      <template x-for="i in 5"><div class="card h-[74px] animate-pulse bg-slate-100 dark:bg-white/5"></div></template>
    </div>
    <div x-show="!loading && results.length" x-cloak class="space-y-3">
      <template x-for="r in results" :key="r.domain">
        <div class="card flex flex-wrap items-center gap-4 p-4 transition" :class="r.available && 'ring-1 ring-emerald-500/30'">
          <span class="flex h-10 w-10 items-center justify-center rounded-xl" :class="r.available ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10' : 'bg-slate-100 text-slate-400 dark:bg-white/5'">
            <span x-show="r.available"><?= icon('check', 'h-5 w-5') ?></span><span x-show="!r.available"><?= icon('x', 'h-5 w-5') ?></span>
          </span>
          <div class="min-w-0 flex-1">
            <div class="truncate text-lg font-semibold"><span x-text="r.domain.split('.')[0]"></span><span class="text-brand-600" x-text="'.' + r.tld"></span></div>
            <div class="text-xs" :class="r.available ? 'text-emerald-600' : 'text-slate-500'" x-text="r.error ? r.error : (r.premium ? 'Premium domena – kontaktirajte podporo' : (r.available ? 'Na voljo' : 'Zasedena'))"></div>
          </div>
          <template x-if="r.available && !r.premium">
            <div class="flex items-center gap-3">
              <div class="text-right"><div class="font-semibold tabular-nums" x-text="money(r.price)"></div><div class="text-xs text-slate-400" x-text="'nato ' + money(r.renew) + '/leto'"></div></div>
              <button class="btn-primary" @click="selected = r; years = 1">Registriraj</button>
            </div>
          </template>
        </div>
      </template>
    </div>
  </div>

  <?php if (!$q): ?>
  <div class="mx-auto mt-12 max-w-3xl">
    <h3 class="mb-3 text-sm font-semibold text-slate-500">Cenik končnic</h3>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
      <?php foreach ($tlds as $t): ?>
        <div class="card p-4 text-center"><div class="text-lg font-bold text-brand-600">.<?= e($t['tld']) ?></div><div class="mt-1 text-sm font-medium tabular-nums"><?= money($t['register_price']) ?></div><div class="text-xs text-slate-400">podaljšanje <?= money($t['renew_price']) ?></div></div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- potrditev naročila -->
  <div x-show="selected" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm" x-transition.opacity @keydown.escape.window="selected = null">
    <form method="post" action="/client/register" class="card w-full max-w-md" @click.outside="selected = null">
      <?= csrf_field() ?>
      <input type="hidden" name="domain" :value="selected?.domain">
      <input type="hidden" name="years" :value="years">
      <div class="card-header"><h3 class="card-title">Registracija domene</h3><button type="button" @click="selected = null" class="text-slate-400"><?= icon('x', 'h-4 w-4') ?></button></div>
      <div class="space-y-5 p-5">
        <div class="rounded-xl bg-brand-50 p-4 text-center text-xl font-semibold text-brand-700 dark:bg-brand-500/10 dark:text-brand-400" x-text="selected?.domain"></div>
        <div>
          <label class="label">Obdobje registracije</label>
          <div class="grid grid-cols-5 gap-2">
            <template x-for="y in [1, 2, 3, 5, 10]">
              <button type="button" @click="years = y" :class="years === y ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400' : 'border-slate-200 dark:border-white/10'" class="rounded-xl border py-2.5 text-sm font-medium" x-text="y + (y === 1 ? ' leto' : ' let')"></button>
            </template>
          </div>
        </div>
        <dl class="space-y-2 text-sm">
          <div class="flex justify-between"><dt class="text-slate-500">Prvo leto</dt><dd class="tabular-nums" x-text="money(selected?.price)"></dd></div>
          <div class="flex justify-between" x-show="years > 1"><dt class="text-slate-500" x-text="'Naslednja ' + (years - 1) + ' leta'"></dt><dd class="tabular-nums" x-text="money(selected?.renew * (years - 1))"></dd></div>
          <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-semibold dark:border-white/5"><dt>Skupaj</dt><dd class="tabular-nums" x-text="money(total())"></dd></div>
          <div class="flex justify-between text-xs"><dt class="text-slate-500">Vaše dobroimetje</dt><dd class="tabular-nums" :class="balance < total() ? 'text-rose-600' : 'text-emerald-600'" x-text="money(balance)"></dd></div>
        </dl>
        <p x-show="balance < total()" class="rounded-xl bg-amber-50 p-3 text-xs text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">Dobroimetje ne zadošča. Kontaktirajte administratorja za polog.</p>
        <p class="text-xs text-slate-500">Kot imetnik bodo uporabljeni podatki iz vašega <a href="/client/profile" class="text-brand-600">profila</a>.</p>
      </div>
      <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-white/5">
        <button type="button" class="btn-secondary" @click="selected = null">Prekliči</button>
        <button class="btn-primary" :disabled="balance < total()" @click="setTimeout(() => { $el.disabled = true; $el.textContent = 'Registriram…' }, 0)">Potrdi in plačaj</button>
      </div>
    </form>
  </div>
</div>
<script>
function domainSearch(initial) {
  return {
    q: initial || '', results: [], loading: false, error: null, selected: null, years: 1,
    balance: <?= (float)auth()['balance'] ?>,
    total() { return this.selected ? this.selected.price + this.selected.renew * (this.years - 1) : 0; },
    async search() {
      if (this.q.trim().length < 2) return;
      this.loading = true; this.error = null;
      history.replaceState(null, '', '?q=' + encodeURIComponent(this.q.trim()));
      const r = await api('/client/search/check?q=' + encodeURIComponent(this.q.trim()));
      this.loading = false;
      r.ok ? (this.results = r.results, !r.results.length && (this.error = 'Ni rezultatov. Preverite vnos ali omogočene končnice.')) : this.error = r.error;
    },
  };
}
</script>
