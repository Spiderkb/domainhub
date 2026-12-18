<p style="margin:0 0 16px">Pozdravljeni, <?= e($user['first_name']) ?>!</p>
<p style="margin:0 0 20px">Hvala za plačilo. Dobroimetje je bilo uspešno napolnjeno.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border-radius:12px;margin-bottom:20px">
  <tr><td style="padding:20px">
    <div style="color:#64748b;font-size:14px">Znesek</div>
    <div style="font-size:26px;font-weight:700;color:#059669">+<?= money($amount) ?></div>
    <div style="margin-top:8px;color:#64748b;font-size:12px">Referenca: <?= e($ref) ?> · <?= date('d. m. Y H:i') ?></div>
  </td></tr>
</table>
<a href="<?= e($appUrl) ?>/client/billing" style="display:inline-block;background:#4f46e5;color:#fff;text-decoration:none;padding:12px 22px;border-radius:10px;font-weight:600">Ogled dobroimetja</a>
