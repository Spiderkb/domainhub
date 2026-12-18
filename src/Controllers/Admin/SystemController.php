<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Activity;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Settings;
use App\Mail\Mailer;
use App\Mail\Notifier;
use App\Payments\Stripe;

final class SystemController extends Controller
{
    public function activity(): string
    {
        $sql = 'SELECT a.*, u.first_name, u.last_name, u.email, d.name AS domain_name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id LEFT JOIN domains d ON d.id = a.domain_id';
        $p = [];
        if ($q = trim((string)input('q', ''))) { $sql .= ' WHERE a.description LIKE ? OR a.action LIKE ?'; $p = ["%$q%", "%$q%"]; }
        return view('admin/activity', ['title' => 'Dnevnik aktivnosti', 'q' => $q] + $this->paginate($sql . ' ORDER BY a.id DESC', $p, 40));
    }

    public function settings(): string
    {
        return view('admin/settings', [
            'title' => 'Nastavitve', 'me' => Auth::user(),
            'settings' => array_map(fn($v) => $v, Settings::all()),
            'secrets' => array_combine(Settings::SECRET, array_map(fn($k) => Settings::has($k), Settings::SECRET)),
            'notifications' => DB::all('SELECT * FROM notifications ORDER BY id DESC LIMIT 10'),
            'webhookUrl' => rtrim((string)config('app_url'), '/') . '/webhooks/stripe',
        ]);
    }

    public function saveSettings(): never
    {
        Settings::set('default_nameservers', trim((string)input('default_nameservers', '')));
        Settings::set('allow_registration', !empty($_POST['allow_registration']) ? '1' : '0');
        Settings::set('company_name', trim((string)input('company_name', '')));
        Settings::set('support_email', trim((string)input('support_email', '')));
        Activity::log('settings.update', 'Posodobljene sistemske nastavitve');
        $this->ok('Nastavitve shranjene.');
    }

    public function savePayments(): never
    {
        $key = trim((string)input('stripe_secret_key', ''));
        if ($key !== '' && !preg_match('/^(sk|rk)_(test|live)_[A-Za-z0-9]+$/', $key)) $this->fail('Neveljaven Stripe skrivni ključ (sk_test_… ali sk_live_…).');
        $wh = trim((string)input('stripe_webhook_secret', ''));
        if ($wh !== '' && !str_starts_with($wh, 'whsec_')) $this->fail('Webhook skrivnost se začne z whsec_.');
        if ($key !== '') Settings::set('stripe_secret_key', $key);
        if ($wh !== '') Settings::set('stripe_webhook_secret', $wh);
        $min = max(1, (float)str_replace(',', '.', (string)input('stripe_min_amount', '10')));
        $max = max($min, (float)str_replace(',', '.', (string)input('stripe_max_amount', '1000')));
        Settings::set('stripe_min_amount', (string)$min);
        Settings::set('stripe_max_amount', (string)$max);
        Settings::set('stripe_enabled', !empty($_POST['stripe_enabled']) ? '1' : '0');
        Activity::log('settings.payments', 'Posodobljene nastavitve plačil (Stripe)');
        $this->ok('Nastavitve plačil shranjene.', '/admin/settings#payments');
    }

    public function testStripe(): never
    {
        try { $msg = Stripe::testConnection(); } catch (\Throwable $e) { $this->fail($e->getMessage(), '/admin/settings#payments'); }
        $this->ok($msg, '/admin/settings#payments');
    }

    public function saveMail(): never
    {
        $driver = in_array(input('mail_driver'), ['smtp', 'mail', 'log'], true) ? input('mail_driver') : 'log';
        Settings::set('mail_driver', $driver);
        foreach (['mail_from_email', 'mail_from_name', 'smtp_host', 'smtp_port', 'smtp_username'] as $k) Settings::set($k, trim((string)input($k, '')));
        Settings::set('smtp_encryption', in_array(input('smtp_encryption'), ['tls', 'ssl', 'none'], true) ? input('smtp_encryption') : 'tls');
        if (($pw = (string)($_POST['smtp_password'] ?? '')) !== '') Settings::set('smtp_password', $pw);
        $days = array_filter(array_map('intval', preg_split('/[\s,;]+/', (string)input('reminder_days', ''))), fn($d) => $d > 0 && $d <= 365);
        rsort($days);
        Settings::set('reminder_days', implode(',', array_unique($days)) ?: '30,14,7,1');
        Settings::set('reminders_enabled', !empty($_POST['reminders_enabled']) ? '1' : '0');
        Activity::log('settings.mail', 'Posodobljene nastavitve e-pošte');
        $this->ok('Nastavitve e-pošte shranjene.', '/admin/settings#mail');
    }

    public function testMail(): never
    {
        $to = Auth::user()['email'];
        try { Mailer::send($to, 'Testno sporočilo – ' . config('app_name'), Notifier::render('test', [])); }
        catch (\Throwable $e) { $this->fail('Pošiljanje ni uspelo: ' . $e->getMessage(), '/admin/settings#mail'); }
        $this->ok("Testno sporočilo poslano na $to" . (Settings::get('mail_driver', 'log') === 'log' ? ' (način »dnevnik«: zapisano v storage/mail.log)' : '') . '.', '/admin/settings#mail');
    }

    public function runReminders(): never
    {
        [$sent, $err] = Notifier::sendExpiryReminders();
        Activity::log('mail.reminders', "Ročno pošiljanje opozoril: $sent poslanih, $err napak");
        $this->ok("Poslanih opozoril: $sent" . ($err ? ", napak: $err" : '') . '.', '/admin/settings#mail');
    }

    public function payments(): string
    {
        $sql = 'SELECT p.*, u.first_name, u.last_name, u.email FROM payments p JOIN users u ON u.id = p.user_id';
        return view('admin/payments', [
            'title' => 'Plačila',
            'sum' => (float)DB::value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'paid' AND paid_at >= ?", [date('Y-m-01')]),
            'stripe' => Stripe::enabled(), 'testMode' => Stripe::testMode(),
        ] + $this->paginate($sql . ' ORDER BY p.id DESC', [], 30));
    }

    public function saveProfile(): never
    {
        $d = $this->profileData();
        if (DB::value('SELECT id FROM users WHERE email = ? AND id <> ?', [$d['email'], Auth::id()])) $this->fail('E-naslov je že v uporabi.');
        DB::update('users', $d, 'id = ?', [Auth::id()]);
        $this->ok('Profil posodobljen.');
    }
}
