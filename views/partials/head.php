<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(App\Core\Csrf::token()) ?>">
<title><?= e(($title ?? '') ? $title . ' · ' : '') ?><?= e(config('app_name')) ?></title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%234f46e5'/><circle cx='16' cy='16' r='8' fill='none' stroke='white' stroke-width='2.5'/><path d='M8 16h16' stroke='white' stroke-width='2.5'/></svg>">
<link rel="stylesheet" href="/assets/fonts/inter.css">
<script>
  // tema pred izrisom, da ni utripanja
  (() => { const t = localStorage.getItem('theme'); if (t === 'dark' || (!t && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark'); })();
</script>
<script src="/assets/vendor/tailwind-browser.js"></script>
<style type="text/tailwindcss">
  @custom-variant dark (&:where(.dark, .dark *));
  @theme {
    --font-sans: 'InterVariable', 'Inter', ui-sans-serif, system-ui, sans-serif;
    --color-brand-50: #eef2ff; --color-brand-100: #e0e7ff; --color-brand-400: #818cf8;
    --color-brand-500: #6366f1; --color-brand-600: #4f46e5; --color-brand-700: #4338ca;
  }
  @layer components {
    .card { @apply rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-900/[0.03] dark:border-white/10 dark:bg-slate-900; }
    .card-header { @apply flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 dark:border-white/5; }
    .card-title { @apply text-sm font-semibold text-slate-900 dark:text-white; }
    .btn { @apply inline-flex items-center justify-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus-visible:ring-offset-slate-950; }
    .btn-primary { @apply inline-flex items-center justify-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus-visible:ring-offset-slate-950 bg-brand-600 text-white shadow-sm shadow-brand-600/20 hover:bg-brand-700; }
    .btn-secondary { @apply inline-flex items-center justify-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus-visible:ring-offset-slate-950 border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:hover:bg-white/10; }
    .btn-danger { @apply inline-flex items-center justify-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus-visible:ring-offset-slate-950 bg-rose-600 text-white hover:bg-rose-700; }
    .btn-ghost { @apply inline-flex items-center justify-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus-visible:ring-offset-slate-950 text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5; }
    .input { @apply block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm transition focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-white/10 dark:bg-slate-950/50 dark:text-white; }
    .label { @apply mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300; }
    .help { @apply mt-1 text-xs text-slate-500 dark:text-slate-400; }
    .table { @apply w-full text-left text-sm; }
    .table th { @apply px-5 py-3 text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400; }
    .table td { @apply px-5 py-3.5 text-slate-700 dark:text-slate-300; }
    .table tbody tr { @apply border-t border-slate-100 transition hover:bg-slate-50/60 dark:border-white/5 dark:hover:bg-white/[0.02]; }
    .nav-link { @apply flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white; }
    .nav-link.active { @apply bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400; }
    .toggle { @apply relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full bg-slate-200 transition dark:bg-white/10; }
    .toggle.on { @apply bg-brand-600; }
    .toggle span { @apply inline-block h-5 w-5 translate-x-0.5 rounded-full bg-white shadow transition; }
    .toggle.on span { @apply translate-x-5.5; }
  }
  [x-cloak] { display: none !important; }
</style>
<script src="/assets/app.js"></script>
<script defer src="/assets/vendor/alpine.min.js"></script>
