<!doctype html>
<html lang="sl" class="h-full">
<head><?php $title = (string)$code; require __DIR__ . '/partials/head.php'; ?></head>
<body class="flex h-full items-center justify-center bg-slate-50 font-sans dark:bg-slate-950">
  <div class="text-center">
    <p class="text-sm font-semibold text-brand-600"><?= e($code) ?></p>
    <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900 dark:text-white"><?= e($message) ?></h1>
    <a href="/" class="btn-primary mt-8">Na začetno stran</a>
  </div>
</body>
</html>
