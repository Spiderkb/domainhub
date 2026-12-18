<!-- diagnostika okolja: deluje brez Tailwind/Alpine, zato je oblikovana z vgrajenimi slogi -->
<div id="env-warning" style="display:none;margin-bottom:16px;padding:16px;border-radius:12px;background:#fff1f2;color:#9f1239;font:14px/1.5 system-ui,sans-serif;border:1px solid #fecdd3"></div>
<script>
  window.addEventListener('load', async () => {
    const box = document.getElementById('env-warning'), msgs = [];
    if (!window.Alpine) msgs.push('<b>Datoteke vmesnika (CSS/JS) se ne naložijo.</b> Document root nastavite na mapo <code>public/</code> ali omogočite <code>mod_rewrite</code> (priložen <code>.htaccess</code> v korenu preusmeri zahteve v <code>public/</code>). Dokler tega ne uredite, sta lahko <code>storage/</code> (baza) in <code>config.php</code> dostopna od zunaj.');
    try {
      const r = await fetch('/install/rewrite-check', { headers: { Accept: 'application/json' } });
      if (!r.ok || !(await r.json()).ok) throw 0;
    } catch (e) {
      msgs.push('<b>Prijazni URL-ji ne delujejo (mod_rewrite).</b> Aplikacija uporablja naslove, kot je <code>/admin/domains</code>. Na Apache omogočite <code>mod_rewrite</code> in <code>AllowOverride All</code>; na Nginx dodajte <code>try_files $uri /index.php?$query_string;</code>. Brez tega namestitev ne bo uspela.');
    }
    if (msgs.length) { box.innerHTML = msgs.join('<br><br>'); box.style.display = 'block'; }
  });
</script>
<div class="card overflow-hidden" x-data="installer()">
  <!-- koraki -->
  <ol class="grid grid-cols-4 border-b border-slate-100 text-xs font-medium dark:border-white/5">
    <template x-for="(s, i) in steps" :key="i">
      <li class="flex items-center gap-2 px-4 py-4" :class="i === step ? 'text-brand-600' : (i < step ? 'text-emerald-600' : 'text-slate-400')">
        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px]" :class="i === step ? 'bg-brand-600 text-white' : (i < step ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10' : 'bg-slate-100 dark:bg-white/5')" x-text="i < step ? '✓' : i + 1"></span>
        <span class="hidden sm:inline" x-text="s"></span>
      </li>
    </template>
  </ol>

  <!-- 1. zahteve -->
  <div x-show="step === 0" class="p-6">
    <h2 class="text-lg font-semibold">Preverjanje strežnika</h2>
    <p class="mt-1 text-sm text-slate-500">Preverili smo, ali strežnik izpolnjuje zahteve aplikacije.</p>
    <ul class="mt-5 divide-y divide-slate-100 rounded-xl border border-slate-200 dark:divide-white/5 dark:border-white/10">
      <?php foreach ($requirements as $r): ?>
        <li class="flex items-center gap-3 px-4 py-3 text-sm">
          <span class="<?= $r['ok'] ? 'text-emerald-600' : ($r['required'] ? 'text-rose-600' : 'text-amber-500') ?>"><?= icon($r['ok'] ? 'check' : ($r['required'] ? 'x' : 'alert'), 'h-4 w-4') ?></span>
          <span class="flex-1 font-medium"><?= e($r['label']) ?></span>
          <span class="truncate text-xs text-slate-500"><?= e($r['detail']) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if (!$ok): ?>
      <p class="mt-4 rounded-xl bg-rose-50 p-4 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-400">Odpravite označene težave (namestite manjkajoče razširitve PHP ali popravite pravice map) in osvežite stran.</p>
    <?php endif; ?>
  </div>

  <!-- 2. aplikacija in baza -->
  <div x-show="step === 1" x-cloak class="space-y-5 p-6">
    <div><h2 class="text-lg font-semibold">Aplikacija in baza podatkov</h2><p class="mt-1 text-sm text-slate-500">Osnovne nastavitve. Večino lahko kasneje spremenite v <code>config.php</code>.</p></div>
    <div class="grid gap-5 sm:grid-cols-2">
      <div><label class="label">Ime aplikacije</label><input class="input" x-model="f.app_name"></div>
      <div><label class="label">Javni URL</label><input class="input" x-model="f.app_url"><p class="help">Potreben za povezave v e-pošti in Stripe.</p></div>
      <div><label class="label">Valuta</label><select class="input" x-model="f.currency"><?php foreach (['EUR', 'USD', 'GBP', 'CHF', 'HRK', 'RSD', 'BAM', 'PLN', 'CZK', 'HUF'] as $c): ?><option><?= $c ?></option><?php endforeach; ?></select></div>
      <div><label class="label">Časovni pas</label><select class="input" x-model="f.timezone"><?php foreach ($timezones as $tz): ?><option><?= e($tz) ?></option><?php endforeach; ?></select></div>
    </div>
    <div>
      <label class="label">Baza podatkov</label>
      <div class="grid grid-cols-2 gap-2">
        <label class="cursor-pointer rounded-xl border p-4 transition <?= $hasSqlite ? '' : 'pointer-events-none opacity-50' ?>" :class="f.db_driver === 'sqlite' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'">
          <input type="radio" class="sr-only" value="sqlite" x-model="f.db_driver"><div class="font-medium">SQLite</div><div class="text-xs text-slate-500">Brez nastavljanja, ena datoteka v storage/. Primerno za manjše namestitve.</div>
        </label>
        <label class="cursor-pointer rounded-xl border p-4 transition <?= $hasMysql ? '' : 'pointer-events-none opacity-50' ?>" :class="f.db_driver === 'mysql' ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 dark:border-white/10'">
          <input type="radio" class="sr-only" value="mysql" x-model="f.db_driver"><div class="font-medium">MySQL / MariaDB</div><div class="text-xs text-slate-500">Priporočeno za produkcijo. Bazo ustvarite vnaprej.</div>
        </label>
      </div>
    </div>
    <div x-show="f.db_driver === 'mysql'" class="grid gap-5 rounded-xl border border-slate-200 p-4 sm:grid-cols-2 dark:border-white/10">
      <div><label class="label">Strežnik</label><input class="input" x-model="f.db_host"></div>
      <div><label class="label">Vrata</label><input class="input" x-model="f.db_port"></div>
      <div><label class="label">Ime baze</label><input class="input" x-model="f.db_name"></div>
      <div><label class="label">Uporabnik</label><input class="input" x-model="f.db_user" autocomplete="off"></div>
      <div class="sm:col-span-2"><label class="label">Geslo</label><input class="input" type="password" x-model="f.db_pass" autocomplete="new-password"></div>
    </div>
    <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 text-sm dark:border-white/10"><input type="checkbox" x-model="f.demo" class="mt-0.5"><span><span class="font-medium">Naloži demo podatke</span><span class="block text-xs text-slate-500">Demo registrar, cenik končnic in testni klient (klient@example.com / klient123). Za preizkus brez pravih API ključev.</span></span></label>
  </div>

  <!-- 3. administrator -->
  <div x-show="step === 2" x-cloak class="space-y-5 p-6">
    <div><h2 class="text-lg font-semibold">Administratorski račun</h2><p class="mt-1 text-sm text-slate-500">S tem računom se boste prijavili v administracijo.</p></div>
    <div class="grid gap-5 sm:grid-cols-2">
      <div><label class="label">Ime</label><input class="input" x-model="f.admin_first_name"></div>
      <div><label class="label">Priimek</label><input class="input" x-model="f.admin_last_name"></div>
      <div class="sm:col-span-2"><label class="label">E-pošta</label><input class="input" type="email" x-model="f.admin_email" autocomplete="username"></div>
      <div><label class="label">Geslo</label><input class="input" type="password" x-model="f.admin_password" autocomplete="new-password"><p class="help">Vsaj 10 znakov.</p></div>
      <div><label class="label">Ponovi geslo</label><input class="input" type="password" x-model="f.admin_password_confirmation" autocomplete="new-password"></div>
    </div>
  </div>

  <!-- 4. potrditev -->
  <div x-show="step === 3" x-cloak class="p-6">
    <h2 class="text-lg font-semibold">Pripravljeno za namestitev</h2>
    <dl class="mt-5 divide-y divide-slate-100 rounded-xl border border-slate-200 text-sm dark:divide-white/5 dark:border-white/10">
      <div class="flex justify-between px-4 py-3"><dt class="text-slate-500">Aplikacija</dt><dd class="font-medium" x-text="f.app_name + ' · ' + f.app_url"></dd></div>
      <div class="flex justify-between px-4 py-3"><dt class="text-slate-500">Baza</dt><dd class="font-medium" x-text="f.db_driver === 'mysql' ? 'MySQL ' + f.db_user + '@' + f.db_host + '/' + f.db_name : 'SQLite (storage/database.sqlite)'"></dd></div>
      <div class="flex justify-between px-4 py-3"><dt class="text-slate-500">Valuta in časovni pas</dt><dd class="font-medium" x-text="f.currency + ' · ' + f.timezone"></dd></div>
      <div class="flex justify-between px-4 py-3"><dt class="text-slate-500">Administrator</dt><dd class="font-medium" x-text="f.admin_email"></dd></div>
      <div class="flex justify-between px-4 py-3"><dt class="text-slate-500">Demo podatki</dt><dd class="font-medium" x-text="f.demo ? 'da' : 'ne'"></dd></div>
    </dl>
    <p class="mt-4 text-xs text-slate-500">Namestitev ustvari <code>config.php</code> z novim šifrirnim ključem in tabele v bazi. Po namestitvi je čarovnik samodejno onemogočen.</p>
  </div>

  <div x-show="error" x-cloak class="mx-6 mb-2 rounded-xl bg-rose-50 p-4 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-400" x-text="error"></div>

  <div class="flex items-center justify-between border-t border-slate-100 px-6 py-4 dark:border-white/5">
    <button type="button" class="btn-ghost" x-show="step > 0" @click="step--; error = null">← Nazaj</button><span x-show="step === 0"></span>
    <button type="button" class="btn-primary" x-show="step < 3" :disabled="busy || <?= $ok ? 'false' : 'true' ?>" @click="next()"><span x-text="busy ? 'Preverjam…' : 'Naprej'"></span></button>
    <button type="button" class="btn-primary" x-show="step === 3" x-cloak :disabled="busy" @click="install()"><?= icon('zap', 'h-4 w-4') ?><span x-text="busy ? 'Nameščam…' : 'Namesti'"></span></button>
  </div>
</div>

<script>
function installer() {
  return {
    step: 0, busy: false, error: null,
    steps: ['Zahteve', 'Aplikacija in baza', 'Administrator', 'Namestitev'],
    f: {
      app_name: 'DomainHub', app_url: <?= json_encode($appUrl) ?>, currency: 'EUR', timezone: 'Europe/Ljubljana',
      db_driver: <?= json_encode($hasSqlite ? 'sqlite' : 'mysql') ?>, db_host: '127.0.0.1', db_port: '3306', db_name: 'domainhub', db_user: '', db_pass: '',
      demo: false, admin_first_name: '', admin_last_name: '', admin_email: '', admin_password: '', admin_password_confirmation: '',
    },
    async next() {
      this.error = null;
      if (this.step === 1) {
        this.busy = true;
        const r = await api('/install/check-db', { method: 'POST', body: JSON.stringify(this.f) });
        this.busy = false;
        if (!r.ok) return this.error = r.error;
      }
      if (this.step === 2) {
        const f = this.f;
        if (!f.admin_first_name || !f.admin_last_name) return this.error = 'Vnesite ime in priimek.';
        if (!/^\S+@\S+\.\S+$/.test(f.admin_email)) return this.error = 'Vnesite veljaven e-naslov.';
        if (f.admin_password.length < 10) return this.error = 'Geslo mora imeti vsaj 10 znakov.';
        if (f.admin_password !== f.admin_password_confirmation) return this.error = 'Gesli se ne ujemata.';
      }
      this.step++;
    },
    async install() {
      this.busy = true; this.error = null;
      const r = await api('/install/run', { method: 'POST', body: JSON.stringify(this.f) });
      if (r.ok) location.href = r.redirect; else { this.busy = false; this.error = r.error; }
    },
  };
}
</script>
