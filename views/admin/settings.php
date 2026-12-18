<?php $s = $settings; $val = fn($k, $d = '') => e($s[$k] ?? $d);
$tabs = ['general' => ['settings', 'Splošno'], 'payments' => ['wallet', 'Plačila (Stripe)'], 'mail' => ['clock', 'E-pošta in opozorila'], 'profile' => ['user', 'Moj profil']]; ?>
<div x-data="{ tab: location.hash.slice(1) || 'general' }" x-init="$watch('tab', t => history.replaceState(null, '', '#' + t))">
  <div class="mb-6 flex gap-1 overflow-x-auto rounded-2xl bg-slate-100 p-1 dark:bg-white/5">
    <?php foreach ($tabs as $k => [$ic, $label]): ?>
      <button @click="tab = '<?= $k ?>'" :class="tab === '<?= $k ?>' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-white' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'" class="flex items-center gap-2 whitespace-nowrap rounded-xl px-4 py-2 text-sm font-medium transition"><?= icon($ic, 'h-4 w-4') ?><?= $label ?></button>
    <?php endforeach; ?>
  </div>

  <!-- splošno -->
  <form x-show="tab === 'general'" x-cloak method="post" action="/admin/settings" class="card max-w-3xl">
    <?= csrf_field() ?>
    <div class="card-header"><h3 class="card-title">Sistemske nastavitve</h3></div>
    <div class="space-y-5 p-5">
      <div class="grid gap-5 sm:grid-cols-2">
        <div><label class="label">Ime podjetja</label><input class="input" name="company_name" value="<?= $val('company_name') ?>"></div>
        <div><label class="label">E-pošta za podporo</label><input class="input" type="email" name="support_email" value="<?= $val('support_email') ?>"><p class="help">Uporabi se kot »Reply-To« v obvestilih.</p></div>
      </div>
      <div><label class="label">Privzeti imenski strežniki</label><textarea class="input font-mono" rows="4" name="default_nameservers"><?= $val('default_nameservers') ?></textarea><p class="help">En na vrstico. Uporabijo se pri novih registracijah.</p></div>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="allow_registration" value="1" <?= ($s['allow_registration'] ?? '1') !== '0' ? 'checked' : '' ?>> Dovoli samostojno registracijo klientov</label>
    </div>
    <div class="flex justify-end border-t border-slate-100 px-5 py-4 dark:border-white/5"><button class="btn-primary">Shrani</button></div>
  </form>

  <!-- plačila -->
  <div x-show="tab === 'payments'" x-cloak class="grid gap-6 lg:grid-cols-3">
    <form method="post" action="/admin/settings/payments" class="card lg:col-span-2">
      <?= csrf_field() ?>
      <div class="card-header">
        <div class="flex items-center gap-3"><?= registrar_logo('Stripe', '#635bff') ?><div><h3 class="card-title">Stripe Checkout</h3><p class="text-xs text-slate-500">Klienti si sami napolnijo dobroimetje s kartico, Apple Pay, Google Pay ipd.</p></div></div>
      </div>
      <div class="space-y-5 p-5">
        <div><label class="label">Skrivni ključ (Secret key)</label><input class="input font-mono" type="password" name="stripe_secret_key" autocomplete="new-password" placeholder="<?= $secrets['stripe_secret_key'] ? '•••••••• (shranjeno – pustite prazno za ohranitev)' : 'sk_test_… ali sk_live_…' ?>"><p class="help">Stripe Dashboard → Developers → API keys. Priporočamo »restricted key« z dovoljenjem za Checkout Sessions (write) in Balance (read).</p></div>
        <div><label class="label">Webhook skrivnost (Signing secret)</label><input class="input font-mono" type="password" name="stripe_webhook_secret" autocomplete="new-password" placeholder="<?= $secrets['stripe_webhook_secret'] ? '•••••••• (shranjeno)' : 'whsec_…' ?>"></div>
        <div class="grid gap-5 sm:grid-cols-2">
          <div><label class="label">Najmanjši znesek (<?= e(config('currency')) ?>)</label><input class="input" name="stripe_min_amount" value="<?= $val('stripe_min_amount', '10') ?>"></div>
          <div><label class="label">Največji znesek (<?= e(config('currency')) ?>)</label><input class="input" name="stripe_max_amount" value="<?= $val('stripe_max_amount', '1000') ?>"></div>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="stripe_enabled" value="1" <?= ($s['stripe_enabled'] ?? '') === '1' ? 'checked' : '' ?>> Omogoči spletno plačevanje za kliente</label>
      </div>
      <div class="flex justify-end border-t border-slate-100 px-5 py-4 dark:border-white/5"><button class="btn-primary">Shrani</button></div>
    </form>
    <div class="space-y-6">
      <div class="card p-5">
        <h3 class="card-title">Webhook</h3>
        <p class="mt-2 text-sm text-slate-500">V Stripe Dashboard → Developers → Webhooks dodajte končno točko:</p>
        <div class="mt-3 flex items-center gap-2 rounded-xl bg-slate-900 p-3 font-mono text-xs text-emerald-400" x-data="{ c: false }"><span class="flex-1 break-all"><?= e($webhookUrl) ?></span><button type="button" class="text-slate-400 hover:text-white" @click="navigator.clipboard.writeText('<?= e($webhookUrl) ?>'); c = true; setTimeout(() => c = false, 1500)"><span x-show="!c"><?= icon('copy', 'h-4 w-4') ?></span><span x-show="c"><?= icon('check', 'h-4 w-4') ?></span></button></div>
        <p class="mt-3 text-sm text-slate-500">Dogodki: <code class="text-xs">checkout.session.completed</code>, <code class="text-xs">checkout.session.async_payment_succeeded</code>, <code class="text-xs">checkout.session.async_payment_failed</code>, <code class="text-xs">checkout.session.expired</code>.</p>
        <p class="mt-2 text-xs text-slate-400">Brez webhooka se plačilo knjiži ob povratku klienta na stran, a webhook je zanesljivejši.</p>
      </div>
      <form method="post" action="/admin/settings/payments/test" class="card p-5"><?= csrf_field() ?><h3 class="card-title">Preizkus</h3><button class="btn-secondary mt-4 w-full" <?= $secrets['stripe_secret_key'] ? '' : 'disabled' ?>><?= icon('zap', 'h-4 w-4') ?>Preizkusi povezavo s Stripe</button></form>
    </div>
  </div>

  <!-- e-pošta -->
  <div x-show="tab === 'mail'" x-cloak class="grid gap-6 lg:grid-cols-3" x-data="{ driver: '<?= $val('mail_driver', 'log') ?>' }">
    <form method="post" action="/admin/settings/mail" class="card lg:col-span-2">
      <?= csrf_field() ?>
      <div class="card-header"><h3 class="card-title">Pošiljanje e-pošte</h3></div>
      <div class="space-y-5 p-5">
        <div>
          <label class="label">Način pošiljanja</label>
          <div class="grid grid-cols-3 gap-2">
            <?php foreach (['smtp' => 'SMTP', 'mail' => 'PHP mail()', 'log' => 'Dnevnik (razvoj)'] as $k => $l): ?>
              <label class="cursor-pointer rounded-xl border px-3 py-2.5 text-center text-sm font-medium transition" :class="driver === '<?= $k ?>' ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400' : 'border-slate-200 dark:border-white/10'"><input type="radio" name="mail_driver" value="<?= $k ?>" x-model="driver" class="sr-only"><?= $l ?></label>
            <?php endforeach; ?>
          </div>
          <p class="help" x-show="driver === 'log'">Sporočila se ne pošiljajo, ampak zapišejo v <code>storage/mail.log</code>.</p>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
          <div><label class="label">Pošiljatelj – e-naslov</label><input class="input" type="email" name="mail_from_email" value="<?= $val('mail_from_email') ?>" placeholder="noreply@podjetje.si"></div>
          <div><label class="label">Pošiljatelj – ime</label><input class="input" name="mail_from_name" value="<?= $val('mail_from_name', config('app_name')) ?>"></div>
        </div>
        <div x-show="driver === 'smtp'" class="grid gap-5 rounded-xl border border-slate-200 p-4 sm:grid-cols-2 dark:border-white/10">
          <div><label class="label">SMTP strežnik</label><input class="input" name="smtp_host" value="<?= $val('smtp_host') ?>" placeholder="smtp.gmail.com"></div>
          <div class="grid grid-cols-2 gap-3">
            <div><label class="label">Vrata</label><input class="input" name="smtp_port" value="<?= $val('smtp_port', '587') ?>"></div>
            <div><label class="label">Šifriranje</label><select class="input" name="smtp_encryption"><?php foreach (['tls' => 'STARTTLS', 'ssl' => 'SSL/TLS', 'none' => 'Brez'] as $k => $l): ?><option value="<?= $k ?>" <?= ($s['smtp_encryption'] ?? 'tls') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
          </div>
          <div><label class="label">Uporabniško ime</label><input class="input" name="smtp_username" value="<?= $val('smtp_username') ?>" autocomplete="off"></div>
          <div><label class="label">Geslo</label><input class="input" type="password" name="smtp_password" autocomplete="new-password" placeholder="<?= $secrets['smtp_password'] ? '•••••••• (shranjeno)' : '' ?>"></div>
        </div>
        <div class="rounded-xl border border-slate-200 p-4 dark:border-white/10">
          <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="reminders_enabled" value="1" <?= ($s['reminders_enabled'] ?? '1') === '1' ? 'checked' : '' ?>> Pošiljaj opozorila pred potekom domen</label>
          <div class="mt-4"><label class="label">Dnevi pred potekom</label><input class="input" name="reminder_days" value="<?= $val('reminder_days', '30,14,7,1') ?>"><p class="help">Ločeno z vejico. Za vsak prag klient prejme največ eno sporočilo. Pošilja jih dnevni cron (<code>bin/cron.php</code>).</p></div>
        </div>
      </div>
      <div class="flex justify-end border-t border-slate-100 px-5 py-4 dark:border-white/5"><button class="btn-primary">Shrani</button></div>
    </form>
    <div class="space-y-6">
      <div class="card p-5">
        <h3 class="card-title">Preizkus in ročni zagon</h3>
        <form method="post" action="/admin/settings/mail/test" class="mt-4"><?= csrf_field() ?><button class="btn-secondary w-full"><?= icon('zap', 'h-4 w-4') ?>Pošlji testno sporočilo meni</button></form>
        <form method="post" action="/admin/settings/mail/reminders" class="mt-2" data-confirm="Pošljem opozorila za domene, ki kmalu potečejo?"><?= csrf_field() ?><button class="btn-secondary w-full"><?= icon('clock', 'h-4 w-4') ?>Pošlji opozorila zdaj</button></form>
      </div>
      <div class="card">
        <div class="card-header"><h3 class="card-title">Zadnja poslana obvestila</h3></div>
        <ul class="divide-y divide-slate-100 dark:divide-white/5">
          <?php foreach ($notifications as $n): ?>
            <li class="px-5 py-3 text-sm">
              <div class="flex items-center gap-2"><span class="h-2 w-2 shrink-0 rounded-full <?= $n['status'] === 'sent' ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span><span class="truncate"><?= e($n['subject']) ?></span></div>
              <div class="mt-0.5 pl-4 text-xs text-slate-400"><?= e($n['email']) ?> · <?= fmt_date($n['created_at'], 'd. m. H:i') ?><?= $n['error'] ? ' · <span class="text-rose-500">' . e($n['error']) . '</span>' : '' ?></div>
            </li>
          <?php endforeach; if (!$notifications): ?><li class="p-6 text-center text-sm text-slate-500">Še ni poslanih obvestil.</li><?php endif; ?>
        </ul>
      </div>
    </div>
  </div>

  <!-- profil -->
  <form x-show="tab === 'profile'" x-cloak method="post" action="/admin/profile" class="card max-w-3xl">
    <?= csrf_field() ?>
    <div class="card-header"><h3 class="card-title">Moj profil</h3></div>
    <div class="space-y-5 p-5">
      <?php $user = $me; require __DIR__ . '/../partials/profile-fields.php'; ?>
      <div><label class="label">Novo geslo</label><input class="input" type="password" name="password" autocomplete="new-password" placeholder="Pustite prazno za brez spremembe"></div>
    </div>
    <div class="flex justify-end border-t border-slate-100 px-5 py-4 dark:border-white/5"><button class="btn-primary">Shrani profil</button></div>
  </form>
</div>
