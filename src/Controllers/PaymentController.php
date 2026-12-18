<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Payments\Stripe;

final class PaymentController extends Controller
{
    public function topup(): never
    {
        if (!Stripe::enabled()) $this->fail('Spletno plačevanje trenutno ni na voljo.');
        $amount = (float)str_replace(',', '.', (string)input('amount'));
        try { $url = Stripe::createCheckout(Auth::user(), $amount); }
        catch (\Throwable $e) { $this->fail($e->getMessage()); }
        header('Location: ' . $url, true, 303);
        exit;
    }

    public function success(): never
    {
        try { $amount = Stripe::confirmSession((string)input('session_id', ''), (int)Auth::id()); }
        catch (\Throwable $e) { $amount = null; }
        $amount !== null
            ? $this->ok('Plačilo uspešno. Dobroimetje je povečano za ' . money($amount) . '.', '/client/billing')
            : $this->ok('Plačilo je v obdelavi. Dobroimetje bo posodobljeno, ko Stripe potrdi plačilo.', '/client/billing');
    }

    /** Stripe webhook – brez seje in CSRF, overjen s podpisom. */
    public function webhook(): string
    {
        $code = Stripe::handleWebhook((string)file_get_contents('php://input'), (string)($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? ''));
        http_response_code($code);
        header('Content-Type: application/json');
        return json_encode(['received' => $code === 200]);
    }
}
