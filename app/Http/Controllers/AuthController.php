<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\SetupAdminRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function form(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('iduser')) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Cari username
        $rows = DB::select(
            'SELECT * FROM `user` WHERE username = ? LIMIT 1',
            [$data['username']]
        );

        $user = $rows[0] ?? null;

        // Periksa password
        if (!$user || !hash_equals(
            (string) $user->password,
            (string) $data['password']
        )) {
            return back()->withErrors([
                'username' => 'Username atau password salah.'
            ])->onlyInput('username');
        }

        // Cari role akun
        $roleRows = DB::select(
            'SELECT * FROM role WHERE idrole = ? LIMIT 1',
            [$user->idrole]
        );

        $role = $roleRows[0] ?? null;

        if (!$role) {
            return back()->withErrors([
                'username' => 'Role akun tidak ditemukan.'
            ])->onlyInput('username');
        }

        // Simpan session
        $request->session()->regenerate();

        $request->session()->put([
            'iduser'    => $user->iduser,
            'username'  => $user->username,
            'idrole'    => $user->idrole,
            'nama_role' => $role->nama_role,
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Login berhasil.');
    }

    public function setupForm(): View|RedirectResponse
    {
        $users = DB::select(
            'SELECT * FROM `user` LIMIT 1'
        );

        if ($users) {
            return redirect()->route('login');
        }

        return view('auth.setup');
    }

    public function setup(SetupAdminRequest $request): RedirectResponse
    {
        $users = DB::select(
            'SELECT * FROM `user` LIMIT 1'
        );

        if ($users) {
            return redirect()->route('login');
        }

        $data = $request->validated();

        // Cari role admin
        $roles = DB::select(
            'SELECT * FROM role WHERE nama_role = ? LIMIT 1',
            ['admin']
        );

        $role = $roles[0] ?? null;

        if (!$role) {
            return back()->withErrors([
                'username' => 'Role admin belum tersedia di tabel role.'
            ])->onlyInput('username');
        }

        // Simpan administrator
        DB::statement(
            'INSERT INTO `user` (username, password, idrole)
             VALUES (?, ?, ?)',
            [
                $data['username'],
                $data['password'],
                $role->idrole
            ]
        );

        $users = DB::select(
            'SELECT * FROM `user` WHERE username = ? LIMIT 1',
            [$data['username']]
        );

        $user = $users[0];

        // Margin awal jika belum tersedia
        $margin = DB::select(
            'SELECT * FROM margin_penjualan WHERE status = 1 LIMIT 1'
        );

        if (!$margin) {
            DB::statement(
                'INSERT INTO margin_penjualan (persen, status, iduser)
                 VALUES (10, 1, ?)',
                [$user->iduser]
            );
        }

        // Simpan session admin
        $request->session()->regenerate();

        $request->session()->put([
            'iduser'    => $user->iduser,
            'username'  => $user->username,
            'idrole'    => $role->idrole,
            'nama_role' => $role->nama_role,
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Akun administrator berhasil dibuat.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda berhasil logout.');
    }
}
