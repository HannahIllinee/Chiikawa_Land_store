<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSatuanRequest;
use App\Http\Requests\UpdateSatuanRequest;
use App\Http\Requests\UpdateStatusSatuanRequest;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SatuanController extends Controller
{
    private array $config = ['title'=>'Satuan','view'=>'v_master_satuan','table'=>'satuan','key'=>'idsatuan','fields'=>['nama_satuan'=>'Nama satuan']];

    public function index(): View
    {
        $rows=DB::select('SELECT * FROM v_master_satuan ORDER BY idsatuan DESC');
        return view('data-master.index',['resource'=>'satuan','config'=>$this->config,'rows'=>$rows,'lookups'=>[]]);
    }

    public function store(StoreSatuanRequest $request): RedirectResponse
    {
        $data=$request->validated();
        DB::statement('INSERT INTO satuan(nama_satuan,status) VALUES(?,1)',[$data['nama_satuan']]);
        return redirect()->route('master.satuan.index')->with('success','Satuan berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $rows=DB::select('SELECT * FROM v_master_satuan WHERE idsatuan = ?',[$id]);abort_unless($rows,404);
        return view('data-master.form',['resource'=>'satuan','config'=>$this->config,'item'=>$rows[0],'lookups'=>[]]);
    }

    public function update(UpdateSatuanRequest $request,int $id): RedirectResponse
    {
        $data=$request->validated();
        abort_unless(DB::select('SELECT * FROM satuan WHERE idsatuan = ?',[$id]),404);
        DB::statement('UPDATE satuan SET nama_satuan = ? WHERE idsatuan = ?',[$data['nama_satuan'],$id]);
        return redirect()->route('master.satuan.index')->with('success','Satuan berhasil diperbarui.');
    }

    public function setStatus(UpdateStatusSatuanRequest $request,int $id): RedirectResponse
    {
        $data=$request->validated();
        abort_unless(DB::select('SELECT * FROM satuan WHERE idsatuan = ?',[$id]),404);
        DB::statement('UPDATE satuan SET status = ? WHERE idsatuan = ?',[$data['status'],$id]);
        return back()->with('success','Status satuan berhasil diubah.');
    }
}
