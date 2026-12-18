<div class="grid gap-6 xl:grid-cols-3">
  <div class="card xl:col-span-2">
    <div class="card-header"><h3 class="card-title">Končnice</h3><span class="text-xs text-slate-500">Cene so prodajne (s pribitkom), v <?= e(config('currency')) ?></span></div>
    <div class="overflow-x-auto">
      <table class="table">
        <thead><tr><th>TLD</th><th>Registrar</th><th class="text-right">Registracija</th><th class="text-right">Podaljšanje</th><th class="text-right">Prenos</th><th class="text-center">Izpostavljena</th><th class="text-center">Aktivna</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($tlds as $t): ?>
          <tr x-data="{ edit: false }">
            <td x-show="!edit" class="font-semibold text-slate-900 dark:text-white">.<?= e($t['tld']) ?></td>
            <td x-show="!edit"><?= e($t['registrar_label'] ?? 'Privzeti') ?></td>
            <td x-show="!edit" class="text-right tabular-nums"><?= money($t['register_price']) ?></td>
            <td x-show="!edit" class="text-right tabular-nums"><?= money($t['renew_price']) ?></td>
            <td x-show="!edit" class="text-right tabular-nums"><?= money($t['transfer_price']) ?></td>
            <td x-show="!edit" class="text-center"><?= $t['featured'] ? '★' : '' ?></td>
            <td x-show="!edit" class="text-center"><?= $t['enabled'] ? '<span class="text-emerald-600">●</span>' : '<span class="text-slate-300">●</span>' ?></td>
            <td x-show="!edit" class="text-right whitespace-nowrap"><button class="btn-ghost p-1.5" @click="edit = true"><?= icon('edit', 'h-4 w-4') ?></button></td>
            <td x-show="edit" x-cloak colspan="8" class="bg-slate-50 dark:bg-white/[0.02]">
              <form method="post" action="/admin/tlds/<?= $t['id'] ?>" class="grid items-end gap-3 sm:grid-cols-7">
                <?= csrf_field() ?>
                <div class="font-semibold">.<?= e($t['tld']) ?></div>
                <select name="registrar_id" class="input py-2"><option value="">Privzeti</option><?php foreach ($registrars as $r): ?><option value="<?= $r['id'] ?>" <?= $t['registrar_id'] == $r['id'] ? 'selected' : '' ?>><?= e($r['label']) ?></option><?php endforeach; ?></select>
                <input class="input py-2" name="register_price" value="<?= e($t['register_price']) ?>" title="Registracija">
                <input class="input py-2" name="renew_price" value="<?= e($t['renew_price']) ?>" title="Podaljšanje">
                <input class="input py-2" name="transfer_price" value="<?= e($t['transfer_price']) ?>" title="Prenos">
                <div class="flex gap-3 text-xs"><label><input type="checkbox" name="featured" value="1" <?= $t['featured'] ? 'checked' : '' ?>> ★</label><label><input type="checkbox" name="enabled" value="1" <?= $t['enabled'] ? 'checked' : '' ?>> aktivna</label></div>
                <div class="flex justify-end gap-1"><button class="btn-primary py-2">Shrani</button><button type="button" class="btn-ghost py-2" @click="edit = false">×</button></div>
              </form>
            </td>
          </tr>
        <?php endforeach; if (!$tlds): ?><tr><td colspan="8" class="py-12 text-center text-slate-500">Dodajte prvo končnico.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <form method="post" action="/admin/tlds" class="card h-fit">
    <?= csrf_field() ?>
    <div class="card-header"><h3 class="card-title">Nova končnica</h3></div>
    <div class="space-y-4 p-5">
      <div><label class="label">TLD</label><input class="input" name="tld" placeholder="com, si, co.uk" required></div>
      <div><label class="label">Registrar</label><select name="registrar_id" class="input"><option value="">Privzeti registrar</option><?php foreach ($registrars as $r): ?><option value="<?= $r['id'] ?>"><?= e($r['label']) ?></option><?php endforeach; ?></select></div>
      <div class="grid grid-cols-3 gap-3">
        <div><label class="label text-xs">Registracija</label><input class="input" name="register_price" value="0"></div>
        <div><label class="label text-xs">Podaljšanje</label><input class="input" name="renew_price" value="0"></div>
        <div><label class="label text-xs">Prenos</label><input class="input" name="transfer_price" value="0"></div>
      </div>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="featured" value="1" checked class="rounded"> Prikaži v iskanju</label>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="enabled" value="1" checked class="rounded"> Aktivna</label>
      <button class="btn-primary w-full"><?= icon('plus', 'h-4 w-4') ?>Dodaj</button>
    </div>
  </form>
</div>
