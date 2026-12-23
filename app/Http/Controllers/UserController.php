<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    private array $config = [
        'title' => 'Pengguna',
        'view' => 'v_master_user',
        'table' => '`user`',
        'key' => 'iduser',
        'fields' => [
            'username' => 'Username',
            'password' => 'Password',
            'idrole' => 'Role',
        ],
    ];

    public function index(): View
    {
        $rows = DB::select(
            'SELECT * FROM v_master_user ORDER BY iduser DESC'
        );

        $lookups = DB::select(
            'SELECT * FROM v_master_role ORDER BY nama_role'
        );

        return view('data-master.index', [
            'resource' => 'user',
            'config' => $this->config,
            'rows' => $rows,
            'lookups' => $lookups,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->assertUsernameAvailable($data['username']);

        $roles = DB::select(
            'SELECT * FROM role WHERE idrole = ?',
            [$data['idrole']]
        );

        abort_unless($roles !== [], 422, 'Role tidak ditemukan.');

        DB::statement(
            'INSERT INTO `user` (username, password, idrole)
             VALUES (?, ?, ?)',
            [
                $data['username'],
                $data['password'],
                $data['idrole'],
            ]
        );

        return redirect()
            ->route('master.user.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $rows = DB::select(
            'SELECT * FROM v_master_user WHERE iduser = ?',
            [$id]
        );

        abort_unless($rows !== [], 404);

        $lookups = DB::select(
            'SELECT * FROM v_master_role ORDER BY nama_role'
        );

        return view('data-master.form', [
            'resource' => 'user',
            'config' => $this->config,
            'item' => $rows[0],
            'lookups' => $lookups,
        ]);
    }

    public function update(
        UpdateUserRequest $request,
        int $id
    ): RedirectResponse {
        $data = $request->validated();

        $users = DB::select(
            'SELECT * FROM `user` WHERE iduser = ?',
            [$id]
        );

        abort_unless($users !== [], 404);

        $this->assertUsernameAvailable($data['username'], $id);

        $roles = DB::select(
            'SELECT * FROM role WHERE idrole = ?',
            [$data['idrole']]
        );

        abort_unless($roles !== [], 422, 'Role tidak ditemukan.');

        if (($data['password'] ?? '') !== '') {
            DB::statement(
                'UPDATE `user`
                 SET username = ?, password = ?, idrole = ?
                 WHERE iduser = ?',
                [
                    $data['username'],
                    $data['password'],
                    $data['idrole'],
                    $id,
                ]
            );
        } else {
            DB::statement(
                'UPDATE `user`
                 SET username = ?, idrole = ?
                 WHERE iduser = ?',
                [
                    $data['username'],
                    $data['idrole'],
                    $id,
                ]
            );
        }

        return redirect()
            ->route('master.user.index')
            ->with('success', 'Pengguna berhasil diperbarui.');
    }

    private function assertUsernameAvailable(
        string $username,
        ?int $exceptId = null
    ): void {
        if ($exceptId === null) {
            $rows = DB::select(
                'SELECT * FROM `user` WHERE username = ?',
                [$username]
            );
        } else {
            $rows = DB::select(
                'SELECT * FROM `user`
                 WHERE username = ? AND iduser <> ?',
                [$username, $exceptId]
            );
        }

        abort_if($rows !== [], 422, 'Username sudah digunakan.');
    }
}
