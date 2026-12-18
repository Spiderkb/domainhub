<form method="post" action="/client/profile" class="card mx-auto max-w-3xl">
  <?= csrf_field() ?>
  <div class="card-header"><div><h3 class="card-title">Kontaktni podatki</h3><p class="text-xs text-slate-500">Uporabijo se kot podatki imetnika pri novih registracijah.</p></div></div>
  <div class="space-y-5 p-5">
    <?php require __DIR__ . '/../partials/profile-fields.php'; ?>
    <div class="grid gap-5 border-t border-slate-100 pt-5 sm:grid-cols-2 dark:border-white/5">
      <div><label class="label">Novo geslo</label><input class="input" type="password" name="password" autocomplete="new-password" placeholder="Pustite prazno za brez spremembe"></div>
      <div><label class="label">Ponovi geslo</label><input class="input" type="password" name="password_confirmation" autocomplete="new-password"></div>
    </div>
  </div>
  <div class="flex justify-end border-t border-slate-100 px-5 py-4 dark:border-white/5"><button class="btn-primary">Shrani</button></div>
</form>
