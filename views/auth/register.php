<h1 class="text-2xl font-semibold tracking-tight">Ustvarite račun</h1>
<p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Podatki se uporabijo kot kontakt imetnika domen.</p>
<form method="post" action="/register" class="mt-8 space-y-5">
  <?= csrf_field() ?>
  <?php $user = []; require __DIR__ . '/../partials/profile-fields.php'; ?>
  <div class="grid gap-5 sm:grid-cols-2">
    <div><label class="label">Geslo *</label><input class="input" type="password" name="password" minlength="8" required></div>
    <div><label class="label">Ponovi geslo *</label><input class="input" type="password" name="password_confirmation" minlength="8" required></div>
  </div>
  <button class="btn-primary w-full py-2.5">Ustvari račun</button>
</form>
<p class="mt-8 text-center text-sm text-slate-500">Že imate račun? <a href="/login" class="font-medium text-brand-600">Prijava</a></p>
