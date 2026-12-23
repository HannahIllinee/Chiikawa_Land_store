@extends('layouts.app')
@section('title', $config['title'])
@section('heading', 'Transaksi '.$config['title'])
@section('content')
@php
    $role = strtolower(trim((string) session('nama_role')));
    $admin = in_array($role, ['admin', 'administrator'], true);
    $gudang = in_array($role, ['staf gudang', 'staff gudang', 'gudang'], true);
    $kasir = $role === 'kasir';
    $canCreate = ($type === 'pengadaan' && ($admin || $gudang))
        || (in_array($type, ['penerimaan', 'retur'], true) && $gudang)
        || ($type === 'penjualan' && $kasir);
@endphp
<x-card :title="'Riwayat '.$config['title']">
@if($canCreate)
    <a class="btn btn-primary mb-3" href="{{ route('transaksi.'.$type.'.create') }}">Tambah {{ $config['title'] }}</a>
@endif
<div class="table-responsive">
<table class="table table-striped table-hover">
<thead><tr>
@if(count($rows))
    @foreach(array_keys((array) $rows[0]) as $column)
        <th>{{ str_replace('_', ' ', $column) }}</th>
    @endforeach
@endif
<th>Aksi</th>
</tr></thead>
<tbody>
@forelse($rows as $row)
    <tr>
    @foreach((array) $row as $value)
        <td>{{ $value }}</td>
    @endforeach
    <td>
    @if($type === 'pengadaan' && ($row->status ?? '') === 'P' && ($admin || ($gudang && (string) $row->user_iduser === (string) session('iduser'))))
        <a class="btn btn-sm btn-outline-primary" href="{{ route('pengadaan.edit', $row->idpengadaan) }}">Koreksi</a>
        <form class="d-inline" method="post" action="{{ route('pengadaan.cancel', $row->idpengadaan) }}" onsubmit="return confirm('Batalkan pengadaan ini?')">
            @csrf
            <button class="btn btn-sm btn-outline-danger">Batalkan</button>
        </form>
    @endif
    @if($type === 'retur' && ($row->status ?? '') === 'P' && ($admin || $gudang))
        <form method="post" action="{{ route('retur.finish', $row->idretur) }}">
            @csrf
            <button class="btn btn-sm btn-success">Tandai selesai</button>
        </form>
    @endif
    @if($type === 'penjualan')
        <a class="btn btn-sm btn-outline-primary" href="{{ route('struk.penjualan', $row->idpenjualan) }}">Lihat struk</a>
    @endif
    </td>
    </tr>
@empty
    <tr><td colspan="20">Belum ada transaksi.</td></tr>
@endforelse
</tbody>
</table>
</div>
</x-card>
@endsection
