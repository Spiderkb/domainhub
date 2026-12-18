<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\DB;
use App\Services\DomainService;

final class DashboardController extends Controller
{
    public function index(): string
    {
        return view('admin/dashboard', [
            'title' => 'Pregled',
            'stats' => DomainService::stats(),
            'clients' => (int)DB::value("SELECT COUNT(*) FROM users WHERE role = 'client'"),
            'revenue' => (float)DB::value("SELECT COALESCE(SUM(-amount),0) FROM transactions WHERE type = 'debit' AND created_at >= ?", [date('Y-m-01')]),
            'timeline' => DomainService::expiryTimeline(),
            'expiring' => DB::all("SELECT d.*, u.first_name, u.last_name FROM domains d LEFT JOIN users u ON u.id = d.user_id WHERE d.expires_at IS NOT NULL AND d.expires_at <= ? ORDER BY d.expires_at ASC LIMIT 8", [date('Y-m-d', strtotime('+60 days'))]),
            'byRegistrar' => DB::all('SELECT r.label, r.driver, COUNT(d.id) AS cnt FROM registrars r LEFT JOIN domains d ON d.registrar_id = r.id WHERE r.enabled = 1 GROUP BY r.id, r.label, r.driver ORDER BY cnt DESC'),
            'activity' => DB::all('SELECT a.*, u.first_name, u.last_name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 8'),
        ]);
    }
}
