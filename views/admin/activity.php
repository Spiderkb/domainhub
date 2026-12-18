<div class="card">
  <div class="card-header"><form class="relative w-full max-w-xs"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('search', 'h-4 w-4') ?></span><input class="input py-2 pl-9" name="q" value="<?= e($q) ?>" placeholder="Išči v dnevniku…"></form></div>
  <div class="overflow-x-auto"><table class="table">
    <thead><tr><th>Čas</th><th>Uporabnik</th><th>Dejanje</th><th>Opis</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $a): ?>
      <tr>
        <td class="whitespace-nowrap text-slate-500"><?= fmt_date($a['created_at'], 'd. m. Y H:i:s') ?></td>
        <td><?= e(trim(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? '')) ?: 'Sistem') ?></td>
        <td><code class="rounded-md px-1.5 py-0.5 text-xs <?= str_contains($a['action'], 'error') || str_contains($a['action'], 'fail') ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400' : 'bg-slate-100 dark:bg-white/5' ?>"><?= e($a['action']) ?></code></td>
        <td class="max-w-md"><?= e($a['description']) ?></td>
        <td class="font-mono text-xs text-slate-400"><?= e($a['ip']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php require __DIR__ . '/../partials/pagination.php'; ?>
</div>
