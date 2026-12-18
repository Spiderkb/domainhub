<div class="overflow-x-auto"><table class="table">
  <thead><tr><th>Datum</th><th>Opis</th><th class="text-right">Znesek</th><th class="text-right">Stanje</th></tr></thead>
  <tbody>
  <?php foreach ($transactions as $t): ?>
    <tr>
      <td class="whitespace-nowrap text-slate-500"><?= fmt_date($t['created_at'], 'd. m. Y H:i') ?></td>
      <td><?= e($t['description']) ?></td>
      <td class="text-right font-medium tabular-nums <?= $t['amount'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white' ?>"><?= $t['amount'] >= 0 ? '+' : '' ?><?= money($t['amount']) ?></td>
      <td class="text-right tabular-nums text-slate-500"><?= money($t['balance_after']) ?></td>
    </tr>
  <?php endforeach; if (!$transactions): ?><tr><td colspan="4" class="py-8 text-center text-slate-500">Ni transakcij.</td></tr><?php endif; ?>
  </tbody>
</table></div>
