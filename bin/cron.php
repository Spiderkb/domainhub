<?php
declare(strict_types=1);
/**
 * Dnevno opravilo (cron):  0 3 * * *  php /pot/do/bin/cron.php
 *  - sinhronizira podatke domen pri registrarjih (najstarejše najprej)
 *  - označi potekle domene
 *  - pošlje e-poštna opozorila pred potekom (nastavitve → E-pošta)
 */
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Activity;
use App\Core\DB;
use App\Services\DomainService;

$limit = (int)($argv[1] ?? 200);
$ok = $err = 0;
foreach (DB::all('SELECT * FROM domains WHERE registrar_id IS NOT NULL AND status NOT IN (\'cancelled\') ORDER BY last_synced_at IS NOT NULL, last_synced_at ASC LIMIT ' . $limit) as $d) {
    try { DomainService::sync($d); $ok++; }
    catch (Throwable $e) { $err++; fwrite(STDERR, "{$d['name']}: {$e->getMessage()}\n"); }
    usleep(200_000); // prijazno do API omejitev
}
$expired = DB::run("UPDATE domains SET status = 'expired' WHERE expires_at < ? AND status = 'active'", [date('Y-m-d')]);
Activity::log('cron.sync', "Cron: $ok sinhroniziranih, $err napak, $expired označenih kot potekle");
[$sent, $mailErr] = App\Mail\Notifier::sendExpiryReminders();
Activity::log('cron.reminders', "Cron: poslanih $sent opozoril, $mailErr napak");
echo "Sinhronizirano: $ok, napak: $err, poteklih: $expired, opozoril: $sent" . ($mailErr ? " (napak pri pošiljanju: $mailErr)" : '') . "\n";
