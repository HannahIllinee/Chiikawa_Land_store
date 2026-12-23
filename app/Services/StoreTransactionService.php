<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StoreTransactionService
{
    public function stockFor(string $idbarang): int
    {
        $masuk = (int) DB::table('kartu_stok')->where('idbarang', $idbarang)->sum('masuk');
        $keluar = (int) DB::table('kartu_stok')->where('idbarang', $idbarang)->sum('keluar');

        return $masuk - $keluar;
    }

    public function createPengadaan(array $data, string $userId): void
    {
        DB::transaction(function () use ($data, $userId): void {
            $vendor = DB::table('vendor')->where('idvendor', $data['vendor_idvendor'])->where('status', 1)->lockForUpdate()->first();
            if (! $vendor) {
                throw ValidationException::withMessages(['vendor_idvendor' => 'Vendor tidak ditemukan atau sedang nonaktif.']);
            }

            $items = collect($data['items'])->sortBy('idbarang');
            foreach ($items as $item) {
                $barang = DB::table('barang')->where('idbarang', $item['idbarang'])->where('status', 1)->lockForUpdate()->first();
                if (! $barang) {
                    throw ValidationException::withMessages(['items' => 'Pilih barang yang terdaftar dan aktif.']);
                }
            }

            $this->callProcedure('sp_tambah_pengadaan', [
                $data['idpengadaan'], $userId, $data['vendor_idvendor'],
            ]);

            foreach ($items as $item) {
                $this->callProcedure('sp_tambah_detail_pengadaan', [
                    $item['iddetail_pengadaan'], $data['idpengadaan'], $item['idbarang'],
                    (int) $item['harga_satuan'], (int) $item['jumlah'],
                ]);
            }
        });
    }

    public function createPenerimaan(array $data, string $userId): void
    {
        DB::transaction(function () use ($data, $userId): void {
            $pengadaan = DB::table('pengadaan')->where('idpengadaan', $data['idpengadaan'])->where('status', 1)->lockForUpdate()->first();
            if (! $pengadaan) {
                throw ValidationException::withMessages(['idpengadaan' => 'Pengadaan tidak ditemukan atau nonaktif.']);
            }

            $ordered = DB::table('detail_pengadaan')->where('idpengadaan', $pengadaan->idpengadaan)->get()->keyBy('idbarang');
            if ($ordered->isEmpty()) {
                throw ValidationException::withMessages(['idpengadaan' => 'Pengadaan belum memiliki detail barang.']);
            }

            $receivedSoFar = DB::table('detail_penerimaan')
                ->join('penerimaan', 'penerimaan.idpenerimaan', '=', 'detail_penerimaan.idpenerimaan')
                ->where('penerimaan.idpengadaan', $pengadaan->idpengadaan)
                ->get(['detail_penerimaan.barang_idbarang', 'detail_penerimaan.jumlah_terima'])
                ->groupBy('barang_idbarang')
                ->map(fn ($lines) => (int) $lines->sum('jumlah_terima'));

            $items = collect($data['items'])->sortBy('idbarang');
            foreach ($items as $item) {
                $orderLine = $ordered->get($item['idbarang']);
                if (! $orderLine) {
                    throw ValidationException::withMessages(['items' => 'Barang penerimaan harus berasal dari pengadaan yang dipilih.']);
                }
                $received = (int) $receivedSoFar->get($item['idbarang'], 0);
                if ($received + (int) $item['jumlah_terima'] > (int) $orderLine->jumlah) {
                    throw ValidationException::withMessages(['items' => 'Jumlah diterima melebihi sisa barang pada pengadaan.']);
                }
                DB::table('barang')->where('idbarang', $item['idbarang'])->lockForUpdate()->first();
            }

            $this->callProcedure('sp_tambah_penerimaan', [
                $data['idpenerimaan'], $pengadaan->idpengadaan, $userId,
            ]);

            foreach ($items as $item) {
                $this->callProcedure('sp_tambah_detail_penerimaan', [
                    $item['iddetail_penerimaan'], $item['idkartu_stok'], $data['idpenerimaan'],
                    $item['idbarang'], (int) $item['jumlah_terima'], (int) $item['harga_satuan_terima'],
                ]);
            }
        });
    }

    public function createPenjualan(array $data, string $userId): void
    {
        DB::transaction(function () use ($data, $userId): void {
            $margin = DB::table('margin_penjualan')->where('idmargin_penjualan', $data['idmargin_penjualan'])->where('status', 1)->lockForUpdate()->first();
            if (! $margin) {
                throw ValidationException::withMessages(['idmargin_penjualan' => 'Pilih satu margin penjualan yang aktif.']);
            }

            $items = collect($data['items'])->sortBy('idbarang');
            foreach ($items as $item) {
                $barang = DB::table('barang')->where('idbarang', $item['idbarang'])->where('status', 1)->lockForUpdate()->first();
                if (! $barang) {
                    throw ValidationException::withMessages(['items' => 'Barang tidak ditemukan atau nonaktif.']);
                }
                if ($this->stockFor($barang->idbarang) < (int) $item['jumlah']) {
                    throw ValidationException::withMessages(['items' => "Stok {$barang->nama_barang} tidak mencukupi."]);
                }
            }

            $this->callProcedure('sp_tambah_penjualan', [
                $data['idpenjualan'], $userId, $margin->idmargin_penjualan,
            ]);

            foreach ($items as $item) {
                $this->callProcedure('sp_tambah_detail_penjualan', [
                    $item['iddetail_penjualan'], $item['idkartu_stok'], $data['idpenjualan'],
                    $item['idbarang'], (int) $item['jumlah'],
                ]);
            }
        });
    }

    public function createRetur(array $data, string $userId): void
    {
        DB::transaction(function () use ($data, $userId): void {
            $receipt = DB::table('penerimaan')->where('idpenerimaan', $data['idpenerimaan'])->lockForUpdate()->first();
            if (! $receipt) {
                throw ValidationException::withMessages(['idpenerimaan' => 'Penerimaan tidak ditemukan.']);
            }

            $lines = collect($data['items'])->sortBy('iddetail_penerimaan');
            $outgoingByGood = [];
            foreach ($lines as $line) {
                $receivedLine = DB::table('detail_penerimaan')
                    ->where('iddetail_penerimaan', $line['iddetail_penerimaan'])
                    ->where('idpenerimaan', $receipt->idpenerimaan)
                    ->first();
                if (! $receivedLine) {
                    throw ValidationException::withMessages(['items' => 'Barang retur harus berasal dari penerimaan yang dipilih.']);
                }

                $returned = (int) DB::table('detail_retur')->where('iddetail_penerimaan', $receivedLine->iddetail_penerimaan)->sum('jumlah');
                if ($returned + (int) $line['jumlah'] > (int) $receivedLine->jumlah_terima) {
                    throw ValidationException::withMessages(['items' => 'Jumlah retur melebihi jumlah barang yang diterima.']);
                }
                $outgoingByGood[$receivedLine->barang_idbarang] = ($outgoingByGood[$receivedLine->barang_idbarang] ?? 0) + (int) $line['jumlah'];
            }

            ksort($outgoingByGood);
            foreach ($outgoingByGood as $idbarang => $quantity) {
                DB::table('barang')->where('idbarang', $idbarang)->lockForUpdate()->first();
                if ($this->stockFor((string) $idbarang) < $quantity) {
                    throw ValidationException::withMessages(['items' => 'Stok saat ini tidak cukup untuk memproses retur.']);
                }
            }

            $this->callProcedure('sp_tambah_retur', [
                $data['idretur'], $receipt->idpenerimaan, $userId,
            ]);

            foreach ($lines as $line) {
                $this->callProcedure('sp_tambah_detail_retur', [
                    $line['iddetail_retur'], $line['idkartu_stok'], $data['idretur'],
                    $line['iddetail_penerimaan'], (int) $line['jumlah'], $line['alasan'],
                ]);
            }
        });
    }

    private function callProcedure(string $name, array $parameters): void
    {
        $allowed = [
            'sp_tambah_pengadaan',
            'sp_tambah_detail_pengadaan',
            'sp_tambah_penerimaan',
            'sp_tambah_detail_penerimaan',
            'sp_tambah_penjualan',
            'sp_tambah_detail_penjualan',
            'sp_tambah_retur',
            'sp_tambah_detail_retur',
        ];
        if (! in_array($name, $allowed, true)) {
            throw new \InvalidArgumentException('Prosedur tidak dikenal.');
        }

        $placeholders = implode(', ', array_fill(0, count($parameters), '?'));
        DB::statement("CALL {$name}({$placeholders})", $parameters);
    }
}
