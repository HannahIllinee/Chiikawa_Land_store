@extends('layouts.app')
@section('title', 'Stok dan kartu stok')
@section('heading', 'Stok dan kartu stok')
@section('content')
<x-card title="Ringkasan stok">
<div class="table-responsive"><table class="table table-striped">
<thead><tr><th>Barang</th><th>Satuan</th><th>Harga</th><th>Status</th><th>Stok</th></tr></thead>
<tbody>
@forelse($rows as $row)
<tr>
    <td>{{ $row->nama }}</td>
    <td>{{ $row->nama_satuan }}</td>
    <td>Rp {{ number_format($row->harga, 0, ',', '.') }}</td>
    <td>{{ (int) $row->status === 1 ? 'Aktif' : 'Nonaktif' }}</td>
    <td>{{ $row->stok_terakhir }}</td>
</tr>
@empty
<tr><td colspan="5">Belum ada data ringkasan stok.</td></tr>
@endforelse
</tbody></table></div>
</x-card>
<x-card title="100 pergerakan stok terakhir">
<div class="table-responsive"><table class="table table-striped">
<thead><tr><th>Waktu</th><th>Jenis</th><th>ID transaksi</th><th>Barang</th><th>Masuk</th><th>Keluar</th><th>Saldo</th></tr></thead>
<tbody>
@forelse($ledger as $row)
<tr>
    <td>{{ $row->created_at }}</td>
    <td>{{ $row->jenis_transaksi }}</td>
    <td>{{ $row->idtransaksi }}</td>
    <td>{{ $row->nama }}</td>
    <td>{{ $row->masuk }}</td>
    <td>{{ $row->keluar }}</td>
    <td>{{ $row->stock }}</td>
</tr>
@empty
<tr><td colspan="7">Belum ada pergerakan stok.</td></tr>
@endforelse
</tbody></table></div>
</x-card>
@endsection
