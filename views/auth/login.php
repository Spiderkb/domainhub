<div class="mb-8 lg:hidden flex items-center gap-2 font-semibold"><span class="rounded-xl bg-brand-600 p-1.5 text-white"><?= icon('globe') ?></span><?= e(config('app_name')) ?></div>
<h1 class="text-2xl font-semibold tracking-tight">Prijava</h1>
<p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Vpišite se v nadzorno ploščo za upravljanje domen.</p>
<form method="post" action="/login" class="mt-8 space-y-5">
  <?= csrf_field() ?>
  <div>
    <label class="label" for="email">E-pošta</label>
    <input class="input" id="email" name="email" type="email" value="<?= old('email') ?>" required autofocus autocomplete="username">
  </div>
  <div x-data="{ show: false }">
    <label class="label" for="password">Geslo</label>
    <div class="relative">
      <input class="input pr-10" id="password" name="password" :type="show ? 'text' : 'password'" required autocomplete="current-password">
      <button type="button" @click="show = !show" class="absolute inset-y-0 right-3 text-slate-400 hover:text-slate-600"><?= icon('eye', 'h-4 w-4') ?></button>
    </div>
  </div>
  <button class="btn-primary w-full py-2.5">Prijava <?= icon('arrow-right', 'h-4 w-4') ?></button>
</form>
<?php if (App\Core\DB::value("SELECT value FROM settings WHERE name = 'allow_registration'") !== '0'): ?>
<p class="mt-8 text-center text-sm text-slate-500">Še nimate računa? <a href="/register" class="font-medium text-brand-600 hover:text-brand-700">Ustvarite ga</a></p>
<?php endif; ?>
