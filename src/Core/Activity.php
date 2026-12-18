<?php
declare(strict_types=1);
namespace App\Core;

final class Activity
{
    public static function log(string $action, string $description, ?int $userId = null, ?int $domainId = null): void
    {
        try {
            DB::insert('activity_log', [
                'user_id' => $userId ?? Auth::id(),
                'domain_id' => $domainId,
                'action' => $action,
                'description' => mb_substr($description, 0, 500),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'cli',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) { /* beleženje ne sme ustaviti zahteve */ }
    }
}
