<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        abort_unless(session()->has('iduser'), 401);
        $role = strtolower(trim((string) session('nama_role')));
        $iduser = session('iduser');

        if (in_array($role, ['admin', 'administrator'], true)) {
            $summary = DB::select(
                "SELECT
                    (SELECT COUNT(*) FROM v_master_barang WHERE status = 1) AS barang_aktif,
                    (SELECT COUNT(DISTINCT idpengadaan) FROM v_pengadaan) AS jumlah_pengadaan,
                    (SELECT COUNT(DISTINCT idpenerimaan) FROM v_penerimaan) AS jumlah_penerimaan,
                    (SELECT COUNT(DISTINCT idpenjualan) FROM v_penjualan) AS jumlah_penjualan,
                    (SELECT COUNT(DISTINCT idretur) FROM v_retur) AS jumlah_retur"
            );
        } elseif ($role === 'kasir') {
            $summary = DB::select(
                "SELECT COUNT(*) AS penjualan_hari_ini, COALESCE(SUM(total_nilai), 0) AS omzet_hari_ini
                 FROM (SELECT DISTINCT idpenjualan, total_nilai FROM v_penjualan
                       WHERE iduser = ? AND DATE(created_at) = CURRENT_DATE) AS penjualan_hari_ini",
                [$iduser]
            );
        } elseif (in_array($role, ['staf gudang', 'staff gudang', 'gudang'], true)) {
            $summary = DB::select(
                "SELECT
                    (SELECT COUNT(DISTINCT idpengadaan) FROM v_pengadaan WHERE user_iduser = ?) AS pengadaan_saya,
                    (SELECT COUNT(DISTINCT idpenerimaan) FROM v_penerimaan WHERE iduser = ?) AS penerimaan_saya,
                    (SELECT COUNT(DISTINCT idretur) FROM v_retur WHERE iduser = ?) AS retur_saya",
                [$iduser, $iduser, $iduser]
            );
        } else {
            $summary = [];
        }

        $stocks = DB::select('SELECT * FROM v_ringkasan_stok WHERE status = 1 ORDER BY nama LIMIT 8');
        return view('dashboard.index', ['summary' => $summary[0] ?? (object) [], 'stocks' => $stocks]);
    }
}
