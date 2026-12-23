<?php

namespace App\Http\Controllers\Transaksi;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePenjualanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PenjualanController extends Controller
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
        abort_unless(in_array($role, ['admin', 'kasir'], true), 403);
        $sql = 'SELECT * FROM v_penjualan';
        $params = [];
        if ($role === 'kasir') {
            $sql .= ' WHERE iduser = ?';
            $params[] = session('iduser');
        }
        $rows = DB::select($sql.' ORDER BY idpenjualan DESC', $params);
        return view('transaksi.index', [
            'type' => 'penjualan',
            'config' => ['title' => 'Penjualan', 'key' => 'idpenjualan'],
            'rows' => $rows,
        ]);
    }

    private function authorizeCreate(): void
    {
        abort_unless($this->role() === 'kasir', 403);
    }

    public function create(): View
    {
        $this->authorizeCreate();
        return view('transaksi.form', [
            'type' => 'penjualan',
            'options' => [
                'barang' => DB::select('SELECT * FROM v_ringkasan_stok WHERE status = 1 ORDER BY nama'),
                'margin' => DB::select('SELECT * FROM v_master_margin WHERE status = 1 ORDER BY idmargin_penjualan DESC'),
            ],
        ]);
    }

    public function store(StorePenjualanRequest $request): RedirectResponse
    {
        $this->authorizeCreate();
        $data = $request->validated();
        $items = $data['items'];
        $ids = array_map(fn($item) => (string) $item['idbarang'], $items);
        abort_if(count($ids) !== count(array_unique($ids)), 422, 'Barang yang sama tidak boleh dimasukkan dua kali.');
        usort($items, fn($a, $b) => (int) $a['idbarang'] <=> (int) $b['idbarang']);

        DB::transaction(function () use ($data, $items) {
            $margins = DB::select('SELECT * FROM margin_penjualan WHERE status = 1 ORDER BY idmargin_penjualan DESC FOR UPDATE');
            abort_unless(count($margins) === 1, 422, 'Harus ada tepat satu margin aktif.');
            foreach ($items as $item) {
                $goods = DB::select('SELECT * FROM barang WHERE idbarang = ? FOR UPDATE', [$item['idbarang']]);
                abort_unless(
                    $goods !== [] && (int) $goods[0]->status === 1 && (int) $goods[0]->harga > 0,
                    422, 'Barang harus aktif dan memiliki harga jual.'
                );
            }
            foreach ($items as $item) {
                $stock = DB::select('SELECT * FROM v_ringkasan_stok WHERE idbarang = ?', [$item['idbarang']]);
                abort_if(count($stock) !== 1 || (int) $stock[0]->stok_terakhir < (int) $item['jumlah'], 422, 'Stok tidak mencukupi atau ringkasan stok belum benar.');
            }

            DB::statement('CALL sp_tambah_penjualan(?,?,?,@p_id)', [
                session('iduser'), $margins[0]->idmargin_penjualan, $data['metode_pembayaran'],
            ]);
            $id = (int) (DB::select('SELECT @p_id AS id')[0]->id ?? 0);
            abort_unless($id > 0, 500, 'Prosedur tidak mengembalikan ID penjualan.');
            foreach ($items as $item) {
                DB::statement('CALL sp_tambah_detail_penjualan(?,?,?)', [$id, $item['idbarang'], $item['jumlah']]);
            }
            foreach ($items as $item) {
                $stock = DB::select('SELECT * FROM v_ringkasan_stok WHERE idbarang = ?', [$item['idbarang']]);
                abort_if(count($stock) !== 1 || (int) $stock[0]->stok_terakhir < 0, 422, 'Stok menjadi negatif atau ringkasan stok belum benar.');
            }
        });

        return redirect()->route('transaksi.penjualan')->with('success', 'Penjualan berhasil disimpan.');
    }

    public function receipt(int $id): View
    {
        $role = $this->role();
        abort_unless(in_array($role, ['admin', 'kasir'], true), 403);
        $rows = DB::select('SELECT * FROM v_penjualan WHERE idpenjualan = ? ORDER BY iddetail_penjualan', [$id]);
        abort_unless($rows !== [], 404);
        if ($role === 'kasir') {
            abort_unless((int) $rows[0]->iduser === (int) session('iduser'), 403);
        }
        return view('transaksi.struk', ['rows' => $rows]);
    }
}
