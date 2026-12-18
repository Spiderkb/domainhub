<?php $user = $client ?? []; ?>
<form method="post" action="<?= $client ? '/admin/clients/' . $client['id'] : '/admin/clients' ?>" class="card mx-auto max-w-3xl">
  <?= csrf_field() ?>
  <div class="card-header"><h2 class="card-title"><?= $client ? 'Uredi podatke klienta' : 'Nov klient' ?></h2></div>
  <div class="space-y-5 p-5">
    <?php require __DIR__ . '/../partials/profile-fields.php'; ?>
    <div class="grid gap-5 sm:grid-cols-2">
      <div><label class="label">Geslo <?= $client ? '<span class="font-normal text-slate-400">(prazno = brez spremembe)</span>' : '*' ?></label><input class="input" type="password" name="password" autocomplete="new-password" <?= $client ? '' : 'required minlength="8"' ?>></div>
      <?php if ($client): ?>
      <div><label class="label">Status</label><select class="input" name="status"><option value="active">Aktiven</option><option value="suspended" <?= $client['status'] === 'suspended' ? 'selected' : '' ?>>Suspendiran</option></select></div>
      <?php endif; ?>
    </div>
  </div>
  <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-white/5">
    <a href="<?= $client ? '/admin/clients/' . $client['id'] : '/admin/clients' ?>" class="btn-secondary">Prekliči</a>
    <button class="btn-primary">Shrani</button>
  </div>
</form>
