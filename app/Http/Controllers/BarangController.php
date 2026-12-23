<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBarangRequest;
use App\Http\Requests\UpdateBarangRequest;
use App\Http\Requests\UpdateStatusBarangRequest;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BarangController extends Controller
{
    private array $config = ['title'=>'Barang','view'=>'v_master_barang','table'=>'barang','key'=>'idbarang','fields'=>['jenis'=>'Jenis (S/M/B/H)','nama'=>'Nama barang','idsatuan'=>'Satuan']];

    public function index(): View
    {
        $rows=DB::select('SELECT * FROM v_master_barang ORDER BY idbarang DESC');
        $lookups=DB::select('SELECT * FROM v_master_satuan WHERE status = 1 ORDER BY nama_satuan');
        return view('data-master.index',['resource'=>'barang','config'=>$this->config,'rows'=>$rows,'lookups'=>$lookups]);
    }

    public function store(StoreBarangRequest $request): RedirectResponse
    {
        $data=$request->validated();
        abort_unless(DB::select('SELECT * FROM satuan WHERE idsatuan = ? AND status = 1',[$data['idsatuan']]),422,'Pilih satuan yang aktif.');
        DB::statement('INSERT INTO barang(jenis,nama,idsatuan,status,harga) VALUES(?,?,?,1,0)',[$data['jenis'],$data['nama'],$data['idsatuan']]);
        return redirect()->route('master.barang.index')->with('success','Barang berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $rows=DB::select('SELECT * FROM v_master_barang WHERE idbarang = ?',[$id]);abort_unless($rows,404);
        $lookups=DB::select('SELECT * FROM v_master_satuan ORDER BY nama_satuan');
        return view('data-master.form',['resource'=>'barang','config'=>$this->config,'item'=>$rows[0],'lookups'=>$lookups]);
    }

    public function update(UpdateBarangRequest $request,int $id): RedirectResponse
    {
        $data=$request->validated();
        abort_unless(DB::select('SELECT * FROM barang WHERE idbarang = ?',[$id]),404);
        abort_unless(DB::select('SELECT * FROM satuan WHERE idsatuan = ? AND status = 1',[$data['idsatuan']]),422,'Pilih satuan yang aktif.');
        DB::statement('UPDATE barang SET jenis = ?, nama = ?, idsatuan = ? WHERE idbarang = ?',[$data['jenis'],$data['nama'],$data['idsatuan'],$id]);
        return redirect()->route('master.barang.index')->with('success','Barang berhasil diperbarui.');
    }

    public function setStatus(UpdateStatusBarangRequest $request,int $id): RedirectResponse
    {
        $data=$request->validated();
        abort_unless(DB::select('SELECT * FROM barang WHERE idbarang = ?',[$id]),404);
        DB::statement('UPDATE barang SET status = ? WHERE idbarang = ?',[$data['status'],$id]);
        return back()->with('success','Status barang berhasil diubah.');
    }
}
