<?php $color = $days <= 7 ? '#e11d48' : '#d97706'; ?>
<p style="margin:0 0 16px">Pozdravljeni, <?= e($user['first_name']) ?>!</p>
<p style="margin:0 0 20px">Vaša domena bo kmalu potekla:</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border-radius:12px;margin-bottom:20px">
  <tr><td style="padding:20px">
    <div style="font-size:22px;font-weight:700"><?= e($domain['name']) ?></div>
    <div style="margin-top:6px;color:<?= $color ?>;font-weight:600">Poteče <?= fmt_date($domain['expires_at']) ?> (<?= $days <= 0 ? 'danes' : "čez $days " . ($days === 1 ? 'dan' : 'dni') ?>)</div>
    <?php if ($renewPrice !== null): ?><div style="margin-top:6px;color:#64748b;font-size:14px">Podaljšanje: <?= money($renewPrice) ?> / leto</div><?php endif; ?>
  </td></tr>
</table>
<?php if ($domain['auto_renew']): ?>
  <p style="margin:0 0 20px">Samodejno podaljšanje je <strong>vklopljeno</strong>. Preverite, da imate na računu dovolj dobroimetja.</p>
<?php else: ?>
  <p style="margin:0 0 20px">Samodejno podaljšanje je <strong>izklopljeno</strong>. Če domene ne podaljšate, bo po poteku prenehala delovati (spletna stran in e-pošta), kasneje pa jo lahko registrira kdo drug.</p>
<?php endif; ?>
<a href="<?= e($appUrl) ?>/client/domains/<?= (int)$domain['id'] ?>#renew" style="display:inline-block;background:#4f46e5;color:#fff;text-decoration:none;padding:12px 22px;border-radius:10px;font-weight:600">Podaljšaj domeno</a>
