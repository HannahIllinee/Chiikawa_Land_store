<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoleController extends Controller
{
    private array $config = ['title'=>'Role','view'=>'v_master_role','table'=>'role','key'=>'idrole','fields'=>['nama_role'=>'Nama role']];

    public function index(): View
    {
        $rows=DB::select('SELECT * FROM v_master_role ORDER BY idrole DESC');
        return view('data-master.index',['resource'=>'role','config'=>$this->config,'rows'=>$rows,'lookups'=>[]]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $data=$request->validated();
        DB::statement('INSERT INTO role(nama_role) VALUES(?)',[$data['nama_role']]);
        return redirect()->route('master.role.index')->with('success','Role berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $rows=DB::select('SELECT * FROM v_master_role WHERE idrole = ?',[$id]);abort_unless($rows,404);
        return view('data-master.form',['resource'=>'role','config'=>$this->config,'item'=>$rows[0],'lookups'=>[]]);
    }

    public function update(UpdateRoleRequest $request,int $id): RedirectResponse
    {
        $data=$request->validated();
        abort_unless(DB::select('SELECT * FROM role WHERE idrole = ?',[$id]),404);
        DB::statement('UPDATE role SET nama_role = ? WHERE idrole = ?',[$data['nama_role'],$id]);
        return redirect()->route('master.role.index')->with('success','Role berhasil diperbarui.');
    }
}
