<?php

namespace App\Http\Controllers\Transaksi;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReturRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReturController extends Controller
{
    private function role(): string
    {
        abort_unless(session()->has('iduser'), 401);
        return match (strtolower(trim((string) session('nama_role')))) {
            'admin', 'administrator' => 'admin',
            'kasir' => 'kasir',
            'staf gudang', 'staff gudang', 'gudang' => 'gudang',
            default => '',
        };
    }

    public function index(): View
    {
        $role = $this->role();
        abort_unless(in_array($role, ['admin', 'gudang'], true), 403);
        $rows = DB::select('SELECT * FROM v_retur ORDER BY idretur DESC');
        return view('transaksi.index', [
            'type' => 'retur',
            'config' => ['title' => 'Retur vendor', 'key' => 'idretur'],
            'rows' => $rows,
        ]);
    }

    public function create(): View
    {
        abort_unless($this->role() === 'gudang', 403);
        return view('transaksi.form', [
            'type' => 'retur',
            'options' => [
                'receipts' => DB::select('SELECT * FROM v_penerimaan ORDER BY idpenerimaan DESC'),
                'lines' => DB::select('SELECT * FROM v_detail_penerimaan ORDER BY iddetail_penerimaan'),
            ],
        ]);
    }

    public function store(StoreReturRequest $request): RedirectResponse
    {
        abort_unless($this->role() === 'gudang', 403);
        $data = $request->validated();
        $items = $data['items'];
        $ids = array_map(fn($line) => (string) $line['iddetail_penerimaan'], $items);
        abort_if(count($ids) !== count(array_unique($ids)), 422, 'Detail penerimaan tidak boleh ganda.');

        DB::transaction(function () use ($data, $items) {
            $receipt = DB::select('SELECT * FROM penerimaan WHERE idpenerimaan = ? FOR UPDATE', [$data['idpenerimaan']]);
            abort_unless($receipt !== [], 422, 'Penerimaan tidak ditemukan.');
            $outgoing = [];
            foreach ($items as $line) {
                $received = DB::select(
                    'SELECT * FROM detail_penerimaan WHERE iddetail_penerimaan = ? AND idpenerimaan = ? FOR UPDATE',
                    [$line['iddetail_penerimaan'], $data['idpenerimaan']]
                );
                abort_unless($received !== [], 422, 'Barang retur harus berasal dari penerimaan yang dipilih.');
                $returns = DB::select('SELECT jumlah FROM detail_retur WHERE iddetail_penerimaan = ? FOR UPDATE', [$line['iddetail_penerimaan']]);
                $returned = array_sum(array_map(fn($r) => (int) $r->jumlah, $returns));
                abort_if($returned + (int) $line['jumlah'] > (int) $received[0]->jumlah_terima, 422, 'Jumlah retur melebihi sisa penerimaan.');
                $barang = (int) $received[0]->barang_idbarang;
                $outgoing[$barang] = ($outgoing[$barang] ?? 0) + (int) $line['jumlah'];
            }
            ksort($outgoing, SORT_NUMERIC);
            foreach ($outgoing as $barang => $qty) {
                DB::select('SELECT * FROM barang WHERE idbarang = ? FOR UPDATE', [$barang]);
            }
            foreach ($outgoing as $barang => $qty) {
                $stock = DB::select('SELECT * FROM v_ringkasan_stok WHERE idbarang = ?', [$barang]);
                abort_if(count($stock) !== 1 || (int) $stock[0]->stok_terakhir < $qty, 422, 'Stok tidak mencukupi atau ringkasan stok belum benar.');
            }
            DB::statement('CALL sp_tambah_retur(?,?,@p_id)', [$data['idpenerimaan'], session('iduser')]);
            $id = (int) (DB::select('SELECT @p_id AS id')[0]->id ?? 0);
            abort_unless($id > 0, 500, 'Prosedur tidak mengembalikan ID retur.');
            foreach ($items as $line) {
                DB::statement('CALL sp_tambah_detail_retur(?,?,?,?)', [
                    $id, $line['iddetail_penerimaan'], $line['jumlah'], $line['alasan'],
                ]);
            }
        });

        return redirect()->route('transaksi.retur')->with('success', 'Retur berhasil disimpan.');
    }

    public function finish(int $id): RedirectResponse
    {
        $role = $this->role();
        abort_unless(in_array($role, ['admin', 'gudang'], true), 403);
        DB::transaction(function () use ($id) {
            $rows = DB::select("SELECT * FROM `retur` WHERE idretur = ? AND status = 'P' FOR UPDATE", [$id]);
            abort_unless($rows !== [], 404);
            DB::statement('CALL sp_selesaikan_retur(?)', [$id]);
        });
        return back()->with('success', 'Retur ditandai selesai.');
    }
}
