<?php
declare(strict_types=1);
namespace App\Mail;

use App\Core\DB;
use App\Core\Settings;
use App\Core\View;

/** Obvestila klientom: opozorila pred potekom domen, potrdila plačil. */
final class Notifier
{
    /** Dnevi pred potekom, ko se pošlje opozorilo (nastavljivo). */
    public static function reminderDays(): array
    {
        $days = array_map('intval', preg_split('/[\s,;]+/', Settings::get('reminder_days', '30,14,7,1')));
        $days = array_values(array_unique(array_filter($days, fn($d) => $d > 0 && $d <= 365)));
        sort($days);
        return $days;
    }

    public static function enabled(): bool { return Settings::get('reminders_enabled', '1') === '1'; }

    public static function render(string $template, array $data): string
    {
        return View::render('emails/' . $template, $data + ['appName' => config('app_name'), 'appUrl' => rtrim((string)config('app_url'), '/')], 'emails/layout');
    }

    /** Pošlje sporočilo enkrat za dani $ref (idempotentno). Vrne true, če je bilo poslano. */
    public static function once(string $ref, string $kind, array $user, string $subject, string $html, ?int $domainId = null): bool
    {
        if (DB::value('SELECT id FROM notifications WHERE ref = ?', [$ref])) return false;
        $status = 'sent'; $error = null;
        try { Mailer::send($user['email'], $subject, $html); }
        catch (\Throwable $e) { $status = 'failed'; $error = mb_substr($e->getMessage(), 0, 500); }
        DB::insert('notifications', ['user_id' => $user['id'], 'domain_id' => $domainId, 'kind' => $kind, 'ref' => $ref, 'email' => $user['email'], 'subject' => $subject, 'status' => $status, 'error' => $error, 'created_at' => date('Y-m-d H:i:s')]);
        if ($error) throw new \RuntimeException($error);
        return true;
    }

    /**
     * Opozorila pred potekom. Za vsako domeno se izračuna "prag" (najmanjši nastavljeni dan >= preostali dnevi);
     * za vsak prag in datum poteka se pošlje največ eno sporočilo. Vrne [poslano, napak].
     */
    public static function sendExpiryReminders(): array
    {
        if (!self::enabled()) return [0, 0];
        $days = self::reminderDays();
        if (!$days) return [0, 0];
        $max = max($days);
        $rows = DB::all("SELECT d.*, u.id AS uid, u.email, u.first_name, u.last_name FROM domains d JOIN users u ON u.id = d.user_id
                         WHERE u.status = 'active' AND d.status IN ('active', 'expired') AND d.expires_at IS NOT NULL AND d.expires_at BETWEEN ? AND ?",
            [date('Y-m-d'), date('Y-m-d', strtotime("+$max days"))]);
        $sent = $err = 0;
        foreach ($rows as $d) {
            $left = days_until($d['expires_at']);
            $bucket = null;
            foreach ($days as $n) if ($left <= $n) { $bucket = $n; break; }
            if ($bucket === null) continue;
            $tld = DB::one('SELECT renew_price FROM tlds WHERE tld = ?', [substr($d['name'], strpos($d['name'], '.') + 1)]);
            $user = ['id' => $d['uid'], 'email' => $d['email'], 'first_name' => $d['first_name']];
            $subject = $left <= 1 ? "Domena {$d['name']} poteče jutri" : "Domena {$d['name']} poteče čez $left dni";
            $html = self::render('expiry', ['domain' => $d, 'user' => $user, 'days' => $left, 'renewPrice' => $tld['renew_price'] ?? null]);
            try {
                if (self::once("expiry:{$d['id']}:{$d['expires_at']}:$bucket", 'expiry', $user, $subject, $html, (int)$d['id'])) $sent++;
            } catch (\Throwable) { $err++; }
        }
        return [$sent, $err];
    }

    public static function paymentReceived(array $user, float $amount, string $ref): void
    {
        try {
            self::once("payment:$ref", 'payment', $user, 'Potrdilo o plačilu – ' . money($amount), self::render('payment', ['user' => $user, 'amount' => $amount, 'ref' => $ref]));
        } catch (\Throwable) { /* plačilo je knjiženo tudi, če e-pošta ne uspe */ }
    }
}
