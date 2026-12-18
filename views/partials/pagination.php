<?php if (($pages ?? 1) > 1):
  $qs = $_GET; ?>
<div class="flex items-center justify-between border-t border-slate-100 px-5 py-3 text-sm dark:border-white/5">
  <span class="text-slate-500">Stran <?= $page ?> od <?= $pages ?> · <?= $total ?> zapisov</span>
  <div class="flex gap-2">
    <?php if ($page > 1): $qs['page'] = $page - 1; ?><a class="btn-secondary py-1.5" href="?<?= e(http_build_query($qs)) ?>">Nazaj</a><?php endif; ?>
    <?php if ($page < $pages): $qs['page'] = $page + 1; ?><a class="btn-secondary py-1.5" href="?<?= e(http_build_query($qs)) ?>">Naprej</a><?php endif; ?>
  </div>
</div>
<?php endif; ?>
