<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVendorRequest;
use App\Http\Requests\UpdateVendorRequest;
use App\Http\Requests\UpdateStatusVendorRequest;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VendorController extends Controller
{
    private array $config = ['title'=>'Vendor','view'=>'v_master_vendor','table'=>'vendor','key'=>'idvendor','fields'=>['nama_vendor'=>'Nama vendor','badan_hukum'=>'Badan hukum (P/C/U/N)']];

    public function index(): View
    {
        $rows=DB::select('SELECT * FROM v_master_vendor ORDER BY idvendor DESC');
        return view('data-master.index',['resource'=>'vendor','config'=>$this->config,'rows'=>$rows,'lookups'=>[]]);
    }

    public function store(StoreVendorRequest $request): RedirectResponse
    {
        $data=$request->validated();
        DB::statement("INSERT INTO vendor(nama_vendor,badan_hukum,status) VALUES(?,?,'A')",[$data['nama_vendor'],$data['badan_hukum']]);
        return redirect()->route('master.vendor.index')->with('success','Vendor berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $rows=DB::select('SELECT * FROM v_master_vendor WHERE idvendor = ?',[$id]);abort_unless($rows,404);
        return view('data-master.form',['resource'=>'vendor','config'=>$this->config,'item'=>$rows[0],'lookups'=>[]]);
    }

    public function update(UpdateVendorRequest $request,int $id): RedirectResponse
    {
        $data=$request->validated();
        abort_unless(DB::select('SELECT * FROM vendor WHERE idvendor = ?',[$id]),404);
        DB::statement('UPDATE vendor SET nama_vendor = ?, badan_hukum = ? WHERE idvendor = ?',[$data['nama_vendor'],$data['badan_hukum'],$id]);
        return redirect()->route('master.vendor.index')->with('success','Vendor berhasil diperbarui.');
    }

    public function setStatus(UpdateStatusVendorRequest $request,int $id): RedirectResponse
    {
        $data=$request->validated();
        abort_unless(DB::select('SELECT * FROM vendor WHERE idvendor = ?',[$id]),404);
        DB::statement('UPDATE vendor SET status = ? WHERE idvendor = ?',[$data['status'],$id]);
        return back()->with('success','Status vendor berhasil diubah.');
    }
}
