<?php
declare(strict_types=1);
namespace App\Payments;

use App\Core\Activity;
use App\Core\DB;
use App\Core\Http;
use App\Core\Settings;
use App\Mail\Notifier;

/**
 * Stripe Checkout za polnjenje dobroimetja (REST API, brez SDK).
 * Tok: klient izbere znesek → Checkout Session → Stripe stran za plačilo →
 * webhook checkout.session.completed (ali povratek na success URL) → knjiženje dobroimetja (idempotentno).
 */
final class Stripe
{
    private const API = 'https://api.stripe.com/v1';
    private const ZERO_DECIMAL = ['bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga', 'pyg', 'rwf', 'ugx', 'vnd', 'vuv', 'xaf', 'xof', 'xpf'];

    public static function enabled(): bool { return Settings::get('stripe_enabled') === '1' && Settings::has('stripe_secret_key'); }
    public static function testMode(): bool { return str_starts_with((string)Settings::get('stripe_secret_key'), 'sk_test_') || str_starts_with((string)Settings::get('stripe_secret_key'), 'rk_test_'); }
    public static function minAmount(): float { return (float)(Settings::get('stripe_min_amount') ?: 10); }
    public static function maxAmount(): float { return (float)(Settings::get('stripe_max_amount') ?: 1000); }

    private static function currency(): string { return strtolower((string)config('currency', 'EUR')); }

    private static function toMinor(float $amount): int
    {
        return in_array(self::currency(), self::ZERO_DECIMAL, true) ? (int)round($amount) : (int)round($amount * 100);
    }

    private static function fromMinor(int $minor): float
    {
        return in_array(self::currency(), self::ZERO_DECIMAL, true) ? (float)$minor : $minor / 100;
    }

    private static function req(string $method, string $path, array $params = []): array
    {
        $key = Settings::get('stripe_secret_key') ?? throw new \RuntimeException('Stripe ni nastavljen.');
        $headers = ['Authorization' => 'Bearer ' . $key, 'Stripe-Version' => '2024-06-20'];
        if ($method === 'POST') $headers['Idempotency-Key'] = bin2hex(random_bytes(16));
        $res = $method === 'GET'
            ? Http::request('GET', self::API . $path, $headers, null, $params)
            : Http::request('POST', self::API . $path, $headers + ['Content-Type' => 'application/x-www-form-urlencoded'], http_build_query($params));
        $data = $res->json() ?? [];
        if (!$res->ok()) throw new \RuntimeException('Stripe: ' . ($data['error']['message'] ?? "HTTP {$res->status}"));
        return $data;
    }

    public static function testConnection(): string
    {
        $b = self::req('GET', '/balance');
        return 'Povezava s Stripe uspešna (' . (!empty($b['livemode']) ? 'produkcija' : 'testni način') . ').';
    }

    /** Ustvari Checkout Session in vrne URL za preusmeritev. */
    public static function createCheckout(array $user, float $amount): string
    {
        $amount = round($amount, 2);
        if ($amount < self::minAmount() || $amount > self::maxAmount()) {
            throw new \RuntimeException('Znesek mora biti med ' . money(self::minAmount()) . ' in ' . money(self::maxAmount()) . '.');
        }
        $base = rtrim((string)config('app_url'), '/');
        $session = self::req('POST', '/checkout/sessions', [
            'mode' => 'payment',
            'customer_email' => $user['email'],
            'client_reference_id' => (string)$user['id'],
            'success_url' => $base . '/client/billing/success?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $base . '/client/billing?cancelled=1',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => self::currency(),
                    'unit_amount' => self::toMinor($amount),
                    'product_data' => ['name' => 'Polnjenje dobroimetja – ' . config('app_name')],
                ],
            ]],
            'metadata' => ['user_id' => (string)$user['id'], 'purpose' => 'topup'],
            'payment_intent_data' => ['metadata' => ['user_id' => (string)$user['id'], 'purpose' => 'topup']],
        ]);
        DB::insert('payments', ['user_id' => $user['id'], 'provider' => 'stripe', 'provider_ref' => $session['id'], 'amount' => $amount, 'currency' => strtoupper(self::currency()), 'status' => 'pending', 'created_at' => date('Y-m-d H:i:s')]);
        Activity::log('payment.checkout', 'Začeto plačilo ' . money($amount) . ' (Stripe)', (int)$user['id']);
        return $session['url'];
    }

    /** Preveri sejo pri Stripe in knjiži, če je plačana (za povratek na success URL). */
    public static function confirmSession(string $sessionId, int $userId): ?float
    {
        if (!preg_match('/^cs_[A-Za-z0-9_]+$/', $sessionId)) return null;
        $p = DB::one('SELECT * FROM payments WHERE provider_ref = ? AND user_id = ?', [$sessionId, $userId]);
        if (!$p) return null;
        if ($p['status'] === 'paid') return (float)$p['amount'];
        $s = self::req('GET', '/checkout/sessions/' . $sessionId);
        return self::fulfill($s) ? (float)$p['amount'] : null;
    }

    /**
     * Knjiži plačano sejo natanko enkrat. Znesek vzame iz Stripe seje (ne iz brskalnika).
     */
    public static function fulfill(array $session): bool
    {
        if (($session['payment_status'] ?? '') !== 'paid') return false;
        $id = (string)$session['id'];
        return DB::transaction(function () use ($session, $id) {
            $p = DB::one('SELECT * FROM payments WHERE provider_ref = ?', [$id]);
            if (!$p || $p['status'] === 'paid') return false;
            // zaklep: posodobi samo, če je še vedno pending (zaščita pred hkratnim webhookom in povratkom)
            if (DB::run("UPDATE payments SET status = 'paid', paid_at = ? WHERE id = ? AND status = 'pending'", [date('Y-m-d H:i:s'), $p['id']]) !== 1) return false;
            $amount = self::fromMinor((int)$session['amount_total']);
            if (abs($amount - (float)$p['amount']) > 0.009) DB::update('payments', ['amount' => $amount], 'id = ?', [$p['id']]);
            $bal = (float)DB::value('SELECT balance FROM users WHERE id = ?', [$p['user_id']]);
            $new = round($bal + $amount, 2);
            DB::update('users', ['balance' => $new], 'id = ?', [$p['user_id']]);
            DB::insert('transactions', ['user_id' => $p['user_id'], 'type' => 'credit', 'amount' => $amount, 'balance_after' => $new, 'description' => 'Polnjenje dobroimetja (Stripe)', 'created_at' => date('Y-m-d H:i:s')]);
            Activity::log('payment.paid', 'Prejeto plačilo ' . money($amount) . " (Stripe $id)", (int)$p['user_id']);
            return true;
        }) && self::notify($session);
    }

    private static function notify(array $session): bool
    {
        $p = DB::one('SELECT * FROM payments WHERE provider_ref = ?', [$session['id']]);
        $u = $p ? DB::one('SELECT * FROM users WHERE id = ?', [$p['user_id']]) : null;
        if ($u) Notifier::paymentReceived($u, (float)$p['amount'], (string)$session['id']);
        return true;
    }

    /** Preveri podpis webhooka (Stripe-Signature: t=…,v1=…). */
    public static function verifySignature(string $payload, string $header, string $secret, int $tolerance = 300): bool
    {
        $t = null; $sigs = [];
        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') $t = (int)$v;
            if ($k === 'v1') $sigs[] = $v;
        }
        if (!$t || !$sigs || abs(time() - $t) > $tolerance) return false;
        $expected = hash_hmac('sha256', $t . '.' . $payload, $secret);
        foreach ($sigs as $s) if (hash_equals($expected, $s)) return true;
        return false;
    }

    public static function handleWebhook(string $payload, string $signature): int
    {
        $secret = Settings::get('stripe_webhook_secret');
        if (!$secret || !self::verifySignature($payload, $signature, $secret)) return 400;
        $event = json_decode($payload, true);
        $type = $event['type'] ?? '';
        $obj = $event['data']['object'] ?? [];
        if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            self::fulfill($obj);
        } elseif (in_array($type, ['checkout.session.expired', 'checkout.session.async_payment_failed'], true)) {
            DB::run("UPDATE payments SET status = ? WHERE provider_ref = ? AND status = 'pending'", [$type === 'checkout.session.expired' ? 'expired' : 'failed', $obj['id'] ?? '']);
        }
        return 200;
    }
}
