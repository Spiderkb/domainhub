<a href="/admin/registrars/<?= $registrar['id'] ?>" class="mb-4 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700">← <?= e($registrar['label']) ?></a>
<div class="mb-6 flex flex-wrap items-center gap-4">
  <?= registrar_logo($meta['name'], $meta['color']) ?>
  <div class="flex-1"><h2 class="font-semibold">Diagnostika povezave</h2><p class="text-sm text-slate-500"><?= e(date('d. m. Y H:i:s')) ?> · <?= $registrar['sandbox'] ? 'sandbox' : 'produkcija' ?></p></div>
  <form method="post" action="/admin/registrars/<?= $registrar['id'] ?>/diagnose"><?= csrf_field() ?><button class="btn-secondary"><?= icon('refresh', 'h-4 w-4') ?>Ponovi</button></form>
  <button class="btn-secondary" x-data="{ c: false }" @click="navigator.clipboard.writeText(document.getElementById('diag-text').textContent); c = true; setTimeout(() => c = false, 1500)"><?= icon('copy', 'h-4 w-4') ?><span x-text="c ? 'Kopirano' : 'Kopiraj poročilo'"></span></button>
</div>
<div class="space-y-3">
  <?php foreach ($steps as $i => $s):
    $tone = $s['ok'] === true ? 'text-emerald-600 bg-emerald-50 dark:bg-emerald-500/10' : ($s['ok'] === false ? 'text-rose-600 bg-rose-50 dark:bg-rose-500/10' : 'text-slate-500 bg-slate-100 dark:bg-white/5'); ?>
    <div class="card" x-data="{ open: <?= $s['ok'] === false || $i === array_key_last($steps) ? 'true' : 'false' ?> }">
      <button type="button" class="flex w-full items-center gap-3 px-5 py-4 text-left" @click="open = !open">
        <span class="rounded-lg p-1.5 <?= $tone ?>"><?= icon($s['ok'] === false ? 'x' : ($s['ok'] ? 'check' : 'activity'), 'h-4 w-4') ?></span>
        <span class="flex-1 text-sm font-medium"><?= e($s['title']) ?></span>
        <span class="text-sm text-slate-500"><?= e($s['summary']) ?></span>
      </button>
      <?php if ($s['lines']): ?>
        <pre x-show="open" class="mx-5 mb-5 max-h-[32rem] overflow-auto rounded-xl bg-slate-900 p-4 text-xs leading-relaxed text-slate-200" style="white-space:pre-wrap;word-break:break-all"><?= e(implode("\n", $s['lines'])) ?></pre>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<p class="mt-4 text-xs text-slate-500">Poverilnice (API ključi, podpisi, glave Authorization) so v poročilu zakrite, zato ga lahko varno pošljete podpori registrarja ali gostovanja.</p>
<!-- besedilna različica za kopiranje -->
<div id="diag-text" class="hidden"><?php foreach ($steps as $s): ?>== <?= e($s['title']) ?>: <?= e($s['summary']) . "\n" ?>
<?= e(implode("\n", $s['lines'])) ?>

<?php endforeach; ?></div>
