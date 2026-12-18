<!doctype html>
<html lang="sl" class="h-full">
<head><?php $title = 'Napaka v nastavitvah'; require __DIR__ . '/partials/head.php'; ?></head>
<body class="flex min-h-full items-center justify-center bg-slate-50 p-4 font-sans dark:bg-slate-950">
  <div class="card w-full max-w-xl p-8" style="max-width:36rem;margin:2rem auto;font-family:system-ui,sans-serif">
    <p class="text-sm font-semibold text-rose-600" style="color:#e11d48">Napaka v nastavitvah</p>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 dark:text-white"><?= e($problem) ?></h1>
    <?php if ($detail): ?><pre class="mt-4 overflow-x-auto rounded-xl bg-slate-900 p-3 text-xs text-rose-300" style="white-space:pre-wrap"><?= e($detail) ?></pre><?php endif; ?>
    <div class="mt-6 space-y-3 text-sm text-slate-600 dark:text-slate-300">
      <p class="font-medium text-slate-900 dark:text-white">Kako to popravite (kot skrbnik strežnika):</p>
      <ol class="list-decimal space-y-2 pl-5">
        <li>Z upraviteljem datotek ali FTP izbrišite datoteko <code>config.php</code> v korenski mapi aplikacije.</li>
        <li>Odprite <code>/install</code> in ponovno izvedite namestitev. Obstoječe tabele v bazi se ohranijo in dopolnijo; če uporabite isti e-naslov administratorja, se mu nastavi novo geslo.</li>
        <li>Če želite podatke za bazo samo popraviti, uredite razdelek <code>'db'</code> v <code>config.php</code> (strežnik, ime baze, uporabnik, geslo).</li>
      </ol>
      <p>Podrobnosti napake so zapisane v <code>storage/error.log</code>. Za prikaz napak na zaslonu v <code>config.php</code> začasno nastavite <code>'debug' =&gt; true</code>.</p>
    </div>
  </div>
</body>
</html>
