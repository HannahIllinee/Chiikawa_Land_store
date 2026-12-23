@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Dashboard '.session('nama_role'))
@section('content')
<div class="row">
@foreach((array) $summary as $label => $value)
    <div class="col-sm-6 col-xl-3">
        <x-card :title="ucwords(str_replace('_', ' ', $label))">
            <h2>{{ is_numeric($value) ? number_format($value, 0, ',', '.') : $value }}</h2>
        </x-card>
    </div>
@endforeach
</div>
<x-card title="Ringkasan stok aktif">
<div class="table-responsive">
<table class="table table-striped">
<thead><tr><th>Barang</th><th>Satuan</th><th>Harga jual</th><th>Stok</th></tr></thead>
<tbody>
@forelse($stocks as $item)
    <tr>
        <td>{{ $item->nama }}</td>
        <td>{{ $item->nama_satuan }}</td>
        <td>Rp {{ number_format($item->harga, 0, ',', '.') }}</td>
        <td>{{ $item->stok_terakhir }}</td>
    </tr>
@empty
    <tr><td colspan="4">Belum ada barang aktif.</td></tr>
@endforelse
</tbody>
</table>
</div>
</x-card>
@endsection
