<?php

namespace App\Http\Controllers\Transaksi;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePenerimaanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PenerimaanController extends Controller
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
        $rows = DB::select('SELECT * FROM v_penerimaan ORDER BY idpenerimaan DESC');
        return view('transaksi.index', [
            'type' => 'penerimaan',
            'config' => ['title' => 'Penerimaan', 'key' => 'idpenerimaan'],
            'rows' => $rows,
        ]);
    }

    private function authorizeCreate(): void
    {
        abort_unless($this->role() === 'gudang', 403);
    }

    public function create(): View
    {
        $this->authorizeCreate();
        $purchases = DB::select("SELECT * FROM v_pengadaan WHERE status IN ('P','S') ORDER BY idpengadaan DESC");
        $unique = [];
        foreach ($purchases as $p) {
            $unique[$p->idpengadaan] = $p;
        }
        $lines = DB::select('SELECT * FROM v_detail_pengadaan ORDER BY iddetail_pengadaan');
        $received = DB::select('SELECT * FROM v_penerimaan');
        $totals = [];
        foreach ($received as $r) {
            $key = $r->idpengadaan.':'.$r->barang_idbarang;
            $totals[$key] = ($totals[$key] ?? 0) + (int) $r->jumlah_terima;
        }
        $available = [];
        foreach ($lines as $line) {
            $remaining = (int) $line->jumlah - ($totals[$line->idpengadaan.':'.$line->idbarang] ?? 0);
            if ($remaining > 0) {
                $available[] = (object) ['line' => $line, 'remaining' => $remaining];
            }
        }
        return view('transaksi.form', [
            'type' => 'penerimaan',
            'options' => ['purchases' => array_values($unique), 'lines' => $available],
        ]);
    }

    public function store(StorePenerimaanRequest $request): RedirectResponse
    {
        $this->authorizeCreate();
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $orders = DB::select(
                "SELECT * FROM pengadaan WHERE idpengadaan = ? AND status IN ('P','S') FOR UPDATE",
                [$data['idpengadaan']]
            );
            abort_unless($orders !== [], 422, 'Pengadaan tidak ditemukan atau sudah selesai/dibatalkan.');
            $seen = [];
            $items = $data['items'];
            $goodsByLine = [];
            foreach ($items as $line) {
                $detail = DB::select(
                    'SELECT * FROM detail_pengadaan WHERE iddetail_pengadaan = ? AND idpengadaan = ? FOR UPDATE',
                    [$line['iddetail_pengadaan'], $data['idpengadaan']]
                );
                abort_unless($detail !== [], 422, 'Barang harus berasal dari pengadaan yang dipilih.');
                $idBarang = (int) $detail[0]->idbarang;
                abort_if(isset($seen[$idBarang]), 422, 'Barang yang sama hanya boleh dimasukkan satu kali.');
                $seen[$idBarang] = true;
                $received = DB::select(
                    'SELECT dp.jumlah_terima FROM detail_penerimaan dp
                     JOIN penerimaan p ON p.idpenerimaan = dp.idpenerimaan
                     WHERE p.idpengadaan = ? AND dp.barang_idbarang = ?',
                    [$data['idpengadaan'], $idBarang]
                );
                $sum = array_sum(array_map(fn($r) => (int) $r->jumlah_terima, $received));
                abort_if($sum + (int) $line['jumlah_terima'] > (int) $detail[0]->jumlah, 422, 'Jumlah diterima melebihi sisa pesanan.');
                $goodsByLine[(int) $line['iddetail_pengadaan']] = $idBarang;
            }

            usort($items, fn($a, $b) =>
                $goodsByLine[(int) $a['iddetail_pengadaan']] <=> $goodsByLine[(int) $b['iddetail_pengadaan']]);
            $goodsToLock = array_values(array_unique($goodsByLine));
            sort($goodsToLock, SORT_NUMERIC);
            foreach ($goodsToLock as $idBarang) {
                DB::select('SELECT * FROM barang WHERE idbarang = ? FOR UPDATE', [$idBarang]);
            }

            DB::statement('CALL sp_tambah_penerimaan(?,?,@p_id)', [$data['idpengadaan'], session('iduser')]);
            $id = (int) (DB::select('SELECT @p_id AS id')[0]->id ?? 0);
            abort_unless($id > 0, 500, 'Prosedur tidak mengembalikan ID penerimaan.');
            foreach ($items as $line) {
                DB::statement('CALL sp_tambah_detail_penerimaan(?,?,?)', [$id, $line['iddetail_pengadaan'], $line['jumlah_terima']]);
            }
        });

        return redirect()->route('transaksi.penerimaan')->with('success', 'Penerimaan berhasil disimpan.');
    }
}
