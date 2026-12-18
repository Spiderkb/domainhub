<?php $v = fn($k) => e(App\Core\Session::getOld($k) ?? ($user[$k] ?? '')); ?>
<div class="grid gap-5 sm:grid-cols-2">
  <div><label class="label">Ime *</label><input class="input" name="first_name" value="<?= $v('first_name') ?>" required></div>
  <div><label class="label">Priimek *</label><input class="input" name="last_name" value="<?= $v('last_name') ?>" required></div>
  <div><label class="label">E-pošta *</label><input class="input" type="email" name="email" value="<?= $v('email') ?>" required></div>
  <div><label class="label">Podjetje</label><input class="input" name="company" value="<?= $v('company') ?>"></div>
  <div><label class="label">Telefon</label><input class="input" name="phone" value="<?= $v('phone') ?>" placeholder="+386.41123456"><p class="help">Oblika, ki jo zahtevajo registri: +koda.številka</p></div>
  <div><label class="label">Država (ISO)</label><input class="input uppercase" name="country" maxlength="2" value="<?= $v('country') ?: 'SI' ?>"></div>
  <div class="sm:col-span-2"><label class="label">Naslov</label><input class="input" name="address" value="<?= $v('address') ?>"></div>
  <div><label class="label">Poštna številka</label><input class="input" name="zip" value="<?= $v('zip') ?>"></div>
  <div><label class="label">Kraj</label><input class="input" name="city" value="<?= $v('city') ?>"></div>
  <div class="sm:col-span-2"><label class="label">Regija / zvezna država</label><input class="input" name="state" value="<?= $v('state') ?>"></div>
</div>
