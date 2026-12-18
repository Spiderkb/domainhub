<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Activity;
use App\Core\DB;

final class TldController extends Controller
{
    public function index(): string
    {
        return view('admin/tlds', [
            'title' => 'Končnice in cenik',
            'tlds' => DB::all('SELECT t.*, r.label AS registrar_label FROM tlds t LEFT JOIN registrars r ON r.id = t.registrar_id ORDER BY t.featured DESC, t.tld'),
            'registrars' => DB::all('SELECT id, label FROM registrars WHERE enabled = 1 ORDER BY label'),
        ]);
    }

    private function data(): array
    {
        $num = fn($k) => round(max(0, (float)str_replace(',', '.', (string)input($k, 0))), 2);
        return [
            'registrar_id' => ((int)input('registrar_id')) ?: null,
            'register_price' => $num('register_price'), 'renew_price' => $num('renew_price'), 'transfer_price' => $num('transfer_price'),
            'enabled' => !empty($_POST['enabled']) ? 1 : 0, 'featured' => !empty($_POST['featured']) ? 1 : 0,
        ];
    }

    public function store(): never
    {
        $tld = strtolower(ltrim(trim((string)input('tld')), '.'));
        if (!preg_match('/^[a-z0-9]+(\.[a-z0-9]+)?$/', $tld)) $this->fail('Neveljavna končnica.');
        if (DB::value('SELECT id FROM tlds WHERE tld = ?', [$tld])) $this->fail('Končnica že obstaja.');
        DB::insert('tlds', ['tld' => $tld] + $this->data());
        Activity::log('tld.create', "Dodana končnica .$tld");
        $this->ok(".$tld dodana.");
    }

    public function update(string $id): never
    {
        $t = DB::one('SELECT * FROM tlds WHERE id = ?', [(int)$id]) ?? $this->fail('Ne obstaja.');
        DB::update('tlds', $this->data(), 'id = ?', [$t['id']]);
        Activity::log('tld.update', "Posodobljena končnica .{$t['tld']}");
        $this->ok(".{$t['tld']} posodobljena.");
    }

    public function destroy(string $id): never
    {
        $t = DB::one('SELECT * FROM tlds WHERE id = ?', [(int)$id]) ?? $this->fail('Ne obstaja.');
        DB::run('DELETE FROM tlds WHERE id = ?', [$t['id']]);
        $this->ok(".{$t['tld']} odstranjena.");
    }
}
