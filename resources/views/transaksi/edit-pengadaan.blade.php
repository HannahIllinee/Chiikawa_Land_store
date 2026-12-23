@extends('layouts.app')
@section('title','Koreksi pengadaan')
@section('heading','Koreksi pengadaan #'.$p[0]->idpengadaan)
@section('content')
<x-card title="Koreksi sebelum penerimaan pertama">
<form method="post" action="{{ route('pengadaan.update',$p[0]->idpengadaan) }}">@csrf @method('PUT')
<div class="mb-3"><label>Vendor aktif</label><select class="form-select" name="vendor_idvendor" required>@foreach($vendors as $v)<option value="{{ $v->idvendor }}" @selected($p[0]->vendor_idvendor==$v->idvendor)>{{ $v->nama_vendor }}</option>@endforeach</select></div>
<div id="lines">@foreach($lines as $i=>$line)<div class="row item-row"><input type="hidden" name="items[{{ $i }}][iddetail_pengadaan]" value="{{ $line->iddetail_pengadaan }}"><div class="col-md-5 mb-3"><label>Barang</label><select class="form-select" name="items[{{ $i }}][idbarang]" required>@foreach($goods as $g)<option value="{{ $g->idbarang }}" @selected($line->idbarang==$g->idbarang)>{{ $g->nama }}</option>@endforeach</select></div><div class="col-md-2 mb-3"><label>Jumlah</label><input class="form-control" type="number" min="1" name="items[{{ $i }}][jumlah]" value="{{ $line->jumlah }}" required></div><div class="col-md-3 mb-3"><label>Harga satuan</label><input class="form-control" type="number" min="0" name="items[{{ $i }}][harga_satuan]" value="{{ $line->harga_satuan }}" required></div><div class="col-md-2 mb-3"><button class="btn btn-outline-danger remove" type="button">Hapus baris</button></div></div>@endforeach</div>
<button type="button" class="btn btn-outline-secondary" id="add">Tambah barang</button> <button class="btn btn-primary">Simpan koreksi</button>
</form>
<template id="line-template"><div class="row item-row"><div class="col-md-5 mb-3"><label>Barang</label><select class="form-select" name="items[__N__][idbarang]" required>@foreach($goods as $g)<option value="{{ $g->idbarang }}">{{ $g->nama }}</option>@endforeach</select></div><div class="col-md-2 mb-3"><label>Jumlah</label><input class="form-control" type="number" min="1" name="items[__N__][jumlah]" required></div><div class="col-md-3 mb-3"><label>Harga satuan</label><input class="form-control" type="number" min="0" name="items[__N__][harga_satuan]" required></div><div class="col-md-2 mb-3"><button class="btn btn-outline-danger remove" type="button">Hapus baris</button></div></div></template>
</x-card>
@endsection
@push('scripts')<script>(()=>{let n={{ count($lines) }};const root=document.getElementById('lines');document.getElementById('add').onclick=()=>root.insertAdjacentHTML('beforeend',document.getElementById('line-template').innerHTML.replaceAll('__N__',n++));root.addEventListener('click',e=>{if(e.target.classList.contains('remove'))e.target.closest('.item-row').remove();});})();</script>@endpush
