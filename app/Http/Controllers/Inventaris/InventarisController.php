<?php

namespace App\Http\Controllers\Inventaris;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventarisController extends Controller
{
    public function index(): View
    {
        abort_unless(session()->has('iduser'), 401);
        $role = strtolower(trim((string) session('nama_role')));
        abort_unless(in_array($role, ['admin', 'administrator', 'kasir', 'staf gudang', 'staff gudang', 'gudang'], true), 403);

        $rows = DB::select('SELECT * FROM v_ringkasan_stok ORDER BY nama');
        $ledger = DB::select('SELECT * FROM v_kartu_stok ORDER BY idkartu_stok DESC LIMIT 100');
        return view('inventaris.index', compact('rows', 'ledger'));
    }
}
