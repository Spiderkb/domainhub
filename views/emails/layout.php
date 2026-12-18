<!doctype html>
<html lang="sl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 12px"><tr><td align="center">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px">
    <tr><td style="padding:0 4px 16px;font-size:15px;font-weight:600;color:#4f46e5">● <?= e($appName) ?></td></tr>
    <tr><td style="background:#ffffff;border-radius:16px;padding:32px;border:1px solid #e2e8f0;font-size:15px;line-height:1.6"><?= $content ?></td></tr>
    <tr><td style="padding:16px 4px;font-size:12px;color:#64748b">To sporočilo je poslal sistem <?= e($appName) ?>. <?php if ($s = App\Core\Settings::get('support_email')): ?>Vprašanja: <a href="mailto:<?= e($s) ?>" style="color:#4f46e5"><?= e($s) ?></a><?php endif; ?></td></tr>
  </table>
</td></tr></table>
</body></html>
