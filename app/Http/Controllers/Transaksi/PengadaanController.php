<?php

namespace App\Http\Controllers\Transaksi;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePengadaanRequest;
use App\Http\Requests\UpdatePengadaanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengadaanController extends Controller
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

    private function authorizeManage(int $owner): void
    {
        $role = $this->role();
        abort_unless(
            $role === 'admin' || ($role === 'gudang' && $owner === (int) session('iduser')),
            403
        );
    }

    private function authorizeCreate(): void
    {
        abort_unless(in_array($this->role(), ['admin', 'gudang'], true), 403);
    }

    public function index(): View
    {
        $this->authorizeCreate();
        $sql = 'SELECT * FROM v_pengadaan';
        $params = [];
        if ($this->role() === 'gudang') {
            $sql .= ' WHERE user_iduser = ?';
            $params[] = session('iduser');
        }
        $rows = DB::select($sql.' ORDER BY idpengadaan DESC', $params);
        return view('transaksi.index', [
            'type' => 'pengadaan',
            'config' => ['title' => 'Pengadaan', 'key' => 'idpengadaan'],
            'rows' => $rows,
        ]);
    }

    public function create(): View
    {
        $this->authorizeCreate();
        return view('transaksi.form', [
            'type' => 'pengadaan',
            'options' => [
                'vendors' => DB::select("SELECT * FROM v_master_vendor WHERE status IN ('A','1') ORDER BY nama_vendor"),
                'barang' => DB::select('SELECT * FROM v_master_barang WHERE status = 1 ORDER BY nama'),
            ],
        ]);
    }

    public function store(StorePengadaanRequest $request): RedirectResponse
    {
        $this->authorizeCreate();
        $data = $request->validated();
        $items = $this->sortedItems($data['items']);

        DB::transaction(function () use ($data, $items) {
            $vendor = DB::select(
                "SELECT * FROM vendor WHERE idvendor = ? AND status IN ('A','1') FOR UPDATE",
                [$data['vendor_idvendor']]
            );
            abort_unless($vendor !== [], 422, 'Vendor harus aktif.');

            foreach ($items as $item) {
                $goods = DB::select('SELECT * FROM barang WHERE idbarang = ? FOR UPDATE', [$item['idbarang']]);
                abort_unless($goods !== [] && (int) $goods[0]->status === 1, 422, 'Barang harus aktif.');
            }

            DB::statement('CALL sp_tambah_pengadaan(?,?,@p_id)', [session('iduser'), $data['vendor_idvendor']]);
            $id = (int) (DB::select('SELECT @p_id AS id')[0]->id ?? 0);
            abort_unless($id > 0, 500, 'Prosedur tidak mengembalikan ID pengadaan.');

            foreach ($items as $item) {
                DB::statement('CALL sp_tambah_detail_pengadaan(?,?,?,?)', [
                    $id, $item['idbarang'], $item['jumlah'], $item['harga_satuan'],
                ]);
            }
        });

        return redirect()->route('transaksi.pengadaan')->with('success', 'Pengadaan berhasil disimpan.');
    }

    public function edit(int $id): View
    {
        $this->authorizeCreate();
        $p = DB::select("SELECT * FROM v_pengadaan WHERE idpengadaan = ? AND status = 'P' LIMIT 1", [$id]);
        abort_unless($p !== [], 404);
        $this->authorizeManage((int) $p[0]->user_iduser);
        $receipts = DB::select('SELECT * FROM penerimaan WHERE idpengadaan = ?', [$id]);
        abort_if($receipts !== [], 403, 'Pengadaan yang sudah diterima tidak bisa dikoreksi.');
        $vendors = DB::select("SELECT * FROM v_master_vendor WHERE status IN ('A','1') ORDER BY nama_vendor");
        $goods = DB::select('SELECT * FROM v_master_barang WHERE status = 1 ORDER BY nama');
        $lines = DB::select('SELECT * FROM v_detail_pengadaan WHERE idpengadaan = ? ORDER BY iddetail_pengadaan', [$id]);
        return view('transaksi.edit-pengadaan', compact('p', 'vendors', 'goods', 'lines'));
    }

    public function update(UpdatePengadaanRequest $request, int $id): RedirectResponse
    {
        $this->authorizeCreate();
        $data = $request->validated();
        $items = $this->sortedItems($data['items']);

        DB::transaction(function () use ($data, $items, $id) {
            $p = DB::select("SELECT * FROM pengadaan WHERE idpengadaan = ? AND status = 'P' FOR UPDATE", [$id]);
            abort_unless($p !== [], 422, 'Pengadaan tidak dapat dikoreksi.');
            $this->authorizeManage((int) $p[0]->user_iduser);
            $receipts = DB::select('SELECT * FROM penerimaan WHERE idpengadaan = ?', [$id]);
            abort_if($receipts !== [], 422, 'Pengadaan yang sudah diterima tidak dapat dikoreksi.');
            $vendor = DB::select("SELECT * FROM vendor WHERE idvendor = ? AND status IN ('A','1') FOR UPDATE", [$data['vendor_idvendor']]);
            abort_unless($vendor !== [], 422, 'Vendor harus aktif.');
            DB::statement('CALL sp_koreksi_pengadaan(?,?)', [$id, $data['vendor_idvendor']]);

            $current = DB::select('SELECT * FROM detail_pengadaan WHERE idpengadaan = ? FOR UPDATE', [$id]);
            $submitted = array_map(fn($line) => (int) ($line['iddetail_pengadaan'] ?? 0), $items);
            foreach ($current as $old) {
                if (!in_array((int) $old->iddetail_pengadaan, $submitted, true)) {
                    DB::statement("CALL sp_koreksi_detail_pengadaan('D',?,?,?,?)", [$old->iddetail_pengadaan, 0, 0, 0]);
                }
            }

            foreach ($items as $line) {
                $goods = DB::select('SELECT * FROM barang WHERE idbarang = ? AND status = 1 FOR UPDATE', [$line['idbarang']]);
                abort_unless($goods !== [], 422, 'Barang harus aktif.');
                if (!empty($line['iddetail_pengadaan'])) {
                    $detail = DB::select(
                        'SELECT * FROM detail_pengadaan WHERE iddetail_pengadaan = ? AND idpengadaan = ? FOR UPDATE',
                        [$line['iddetail_pengadaan'], $id]
                    );
                    abort_unless($detail !== [], 422, 'Detail bukan milik pengadaan ini.');
                    DB::statement("CALL sp_koreksi_detail_pengadaan('U',?,?,?,?)", [
                        $line['iddetail_pengadaan'], $line['idbarang'], $line['jumlah'], $line['harga_satuan'],
                    ]);
                } else {
                    DB::statement('CALL sp_tambah_detail_pengadaan(?,?,?,?)', [
                        $id, $line['idbarang'], $line['jumlah'], $line['harga_satuan'],
                    ]);
                }
            }
        });

        return redirect()->route('transaksi.pengadaan')->with('success', 'Koreksi pengadaan berhasil disimpan.');
    }

    public function cancel(int $id): RedirectResponse
    {
        $this->authorizeCreate();
        DB::transaction(function () use ($id) {
            $p = DB::select('SELECT * FROM pengadaan WHERE idpengadaan = ? FOR UPDATE', [$id]);
            abort_unless($p !== [], 404);
            $this->authorizeManage((int) $p[0]->user_iduser);
            abort_unless($p[0]->status === 'P', 422, 'Hanya pengadaan berstatus P yang bisa dibatalkan.');
            $receipts = DB::select('SELECT * FROM penerimaan WHERE idpengadaan = ?', [$id]);
            abort_if($receipts !== [], 422, 'Pengadaan yang sudah diterima tidak bisa dibatalkan.');
            DB::statement('CALL sp_batal_pengadaan(?)', [$id]);
        });
        return back()->with('success', 'Pengadaan dibatalkan.');
    }

    private function sortedItems(array $items): array
    {
        $ids = array_map(fn($item) => (string) $item['idbarang'], $items);
        abort_if(count($ids) !== count(array_unique($ids)), 422, 'Barang yang sama tidak boleh dimasukkan dua kali.');
        usort($items, fn($a, $b) => (int) $a['idbarang'] <=> (int) $b['idbarang']);
        return $items;
    }
}
