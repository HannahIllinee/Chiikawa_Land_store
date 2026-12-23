<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMarginPenjualanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MarginPenjualanController extends Controller
{
    private array $config = [
        'title' => 'Margin penjualan',
        'view' => 'v_master_margin',
        'table' => 'margin_penjualan',
        'key' => 'idmargin_penjualan',
        'fields' => [
            'persen' => 'Persentase margin',
        ],
    ];

    public function index(): View
    {
        $rows = DB::select(
            'SELECT * FROM v_master_margin
             ORDER BY idmargin_penjualan DESC'
        );

        return view('data-master.index', [
            'resource' => 'margin',
            'config' => $this->config,
            'rows' => $rows,
            'lookups' => [],
        ]);
    }

    // Tambah margin
    public function store(
        StoreMarginPenjualanRequest $request
    ): RedirectResponse {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $this->lockMargins();

            // Semua margin aktif menjadi nonaktif
            DB::statement(
                'UPDATE margin_penjualan
                 SET status = 0
                 WHERE status = 1'
            );

            // Margin baru otomatis aktif
            DB::statement(
                'INSERT INTO margin_penjualan
                    (persen, status, iduser)
                 VALUES (?, 1, ?)',
                [
                    $data['persen'],
                    session('iduser'),
                ]
            );
        }, 3);

        return redirect()
            ->route('master.margin.index')
            ->with('success', 'Margin baru berhasil ditambahkan.');
    }

    // Buka form edit
    public function edit(int $id): View
    {
        $rows = DB::select(
            'SELECT * FROM v_master_margin
             WHERE idmargin_penjualan = ?',
            [$id]
        );

        abort_unless($rows !== [], 404);

        return view('data-master.form', [
            'resource' => 'margin',
            'config' => $this->config,
            'item' => $rows[0],
            'lookups' => [],
        ]);
    }

    // Simpan perubahan persentase
    public function update(
        StoreMarginPenjualanRequest $request,
        int $id
    ): RedirectResponse {
        $data = $request->validated();

        DB::transaction(function () use ($data, $id) {
            $this->lockMargins();

            $rows = DB::select(
                'SELECT idmargin_penjualan
                 FROM margin_penjualan
                 WHERE idmargin_penjualan = ?',
                [$id]
            );

            abort_unless($rows !== [], 404);

            DB::statement(
                'UPDATE margin_penjualan
                 SET persen = ?
                 WHERE idmargin_penjualan = ?',
                [
                    $data['persen'],
                    $id,
                ]
            );
        }, 3);

        return redirect()
            ->route('master.margin.index')
            ->with('success', 'Margin berhasil diperbarui.');
    }

    // Aktifkan atau nonaktifkan margin
    public function setStatus(
        int $id,
        int $status
    ): RedirectResponse {
        abort_unless(in_array($status, [0, 1], true), 422);

        DB::transaction(function () use ($id, $status) {
            $this->lockMargins();

            $rows = DB::select(
                'SELECT idmargin_penjualan
                 FROM margin_penjualan
                 WHERE idmargin_penjualan = ?',
                [$id]
            );

            abort_unless($rows !== [], 404);

            if ($status === 1) {
                // Nonaktifkan margin lainnya
                DB::statement(
                    'UPDATE margin_penjualan
                     SET status = 0
                     WHERE status = 1
                     AND idmargin_penjualan <> ?',
                    [$id]
                );
            }

            // Ubah status margin yang dipilih
            DB::statement(
                'UPDATE margin_penjualan
                 SET status = ?
                 WHERE idmargin_penjualan = ?',
                [$status, $id]
            );
        }, 3);

        return redirect()
            ->route('master.margin.index')
            ->with(
                'success',
                $status === 1
                    ? 'Margin berhasil diaktifkan.'
                    : 'Margin berhasil dinonaktifkan.'
            );
    }

    private function lockMargins(): void
    {
        DB::select(
            'SELECT idmargin_penjualan
             FROM margin_penjualan
             ORDER BY idmargin_penjualan
             FOR UPDATE'
        );
    }
}
