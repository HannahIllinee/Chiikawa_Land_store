@extends('layouts.app')
@php($title=['pengadaan'=>'Pengadaan barang','penerimaan'=>'Penerimaan barang','penjualan'=>'Penjualan','retur'=>'Retur ke vendor'][$type])
@section('title',$title)
@section('heading',$title)
@section('content')
<x-card :title="$title">
<form method="post" action="{{ route('transaksi.'.$type.'.store') }}" id="transaction-form">@csrf
@if($type==='pengadaan')
 <div class="mb-3"><label class="form-label">Vendor aktif</label><select class="form-select" name="vendor_idvendor" required><option value="">Pilih vendor</option>@foreach($options['vendors'] as $vendor)<option value="{{ $vendor->idvendor }}" @selected(old('vendor_idvendor')==$vendor->idvendor)>{{ $vendor->nama_vendor }}</option>@endforeach</select></div>
 <div id="items-container"></div><button class="btn btn-outline-secondary" type="button" id="add-item">Tambah barang</button>
 <template id="item-template"><div class="row align-items-end item-row"><div class="col-md-5 mb-3"><label>Barang</label><select class="form-select" name="items[__N__][idbarang]" required><option value="">Pilih barang</option>@foreach($options['barang'] as $barang)<option value="{{ $barang->idbarang }}">{{ $barang->nama }} · harga beli saat ini Rp {{ number_format($barang->harga,0,',','.') }}</option>@endforeach</select></div><div class="col-md-2 mb-3"><label>Jumlah</label><input class="form-control" type="number" min="1" name="items[__N__][jumlah]" required></div><div class="col-md-3 mb-3"><label>Harga satuan</label><input class="form-control" type="number" min="0" name="items[__N__][harga_satuan]" required></div><div class="col-md-2 mb-3"><button type="button" class="btn btn-outline-danger remove-item">Hapus baris</button></div></div></template>
@elseif($type==='penerimaan')
 <div class="mb-3"><label>Pengadaan yang belum selesai</label><select class="form-select" name="idpengadaan" id="purchase-select" required><option value="">Pilih pengadaan</option>@foreach($options['purchases'] as $p)<option value="{{ $p->idpengadaan }}" @selected(old('idpengadaan')==$p->idpengadaan)>#{{ $p->idpengadaan }} · {{ $p->nama_vendor }} · status {{ $p->status }}</option>@endforeach</select></div>
 <div id="items-container"></div><button class="btn btn-outline-secondary" type="button" id="add-item">Tambah barang diterima</button>
 <template id="item-template"><div class="row align-items-end item-row"><div class="col-md-7 mb-3"><label>Barang pada pengadaan · sisa pesanan</label><select class="form-select purchase-line" name="items[__N__][iddetail_pengadaan]" required><option value="">Pilih barang</option>@foreach($options['lines'] as $entry)<option data-purchase="{{ $entry->line->idpengadaan }}" value="{{ $entry->line->iddetail_pengadaan }}">{{ $entry->line->nama }} · sisa {{ $entry->remaining }} · harga Rp {{ number_format($entry->line->harga_satuan,0,',','.') }}</option>@endforeach</select></div><div class="col-md-3 mb-3"><label>Jumlah diterima</label><input class="form-control" type="number" min="1" name="items[__N__][jumlah_terima]" required></div><div class="col-md-2 mb-3"><button type="button" class="btn btn-outline-danger remove-item">Hapus baris</button></div></div></template>
@elseif($type==='penjualan')
 <div class="mb-3"><label>Metode pembayaran</label><select class="form-select" name="metode_pembayaran" required><option value="">Pilih metode</option><option @selected(old('metode_pembayaran')==='e-money')>e-money</option><option @selected(old('metode_pembayaran')==='mbanking')>mbanking</option><option @selected(old('metode_pembayaran')==='transfer')>transfer</option></select></div>
 <div id="items-container"></div><button class="btn btn-outline-secondary" type="button" id="add-item">Tambah barang</button>
 <template id="item-template"><div class="row align-items-end item-row"><div class="col-md-6 mb-3"><label>Barang aktif · stok · harga jual</label><select class="form-select sale-item" name="items[__N__][idbarang]" required><option value="">Pilih barang</option>@foreach($options['barang'] as $barang)<option data-price="{{ $barang->harga }}" data-stock="{{ $barang->stok_terakhir }}" value="{{ $barang->idbarang }}">{{ $barang->nama }} · stok {{ $barang->stok_terakhir }} · Rp {{ number_format($barang->harga,0,',','.') }}</option>@endforeach</select></div><div class="col-md-3 mb-3"><label>Jumlah</label><input class="form-control sale-qty" type="number" min="1" name="items[__N__][jumlah]" required></div><div class="col-md-3 mb-3"><button type="button" class="btn btn-outline-danger remove-item">Hapus baris</button></div></div></template>
 <div class="alert alert-info" id="sale-summary">Pilih barang dan jumlah untuk melihat ringkasan transaksi sebelum disimpan.</div>
@else
 <div class="mb-3"><label>Penerimaan asal</label><select class="form-select" id="receipt-select" name="idpenerimaan" required><option value="">Pilih penerimaan</option>@foreach($options['receipts'] as $r)<option value="{{ $r->idpenerimaan }}" @selected(old('idpenerimaan')==$r->idpenerimaan)>#{{ $r->idpenerimaan }} · {{ $r->nama_vendor }} · {{ $r->created_at }}</option>@endforeach</select></div>
 <div id="items-container"></div><button class="btn btn-outline-secondary" type="button" id="add-item">Tambah barang retur</button>
 <template id="item-template"><div class="row align-items-end item-row"><div class="col-md-5 mb-3"><label>Barang dari penerimaan</label><select class="form-select receipt-line" name="items[__N__][iddetail_penerimaan]" required><option value="">Pilih barang</option>@foreach($options['lines'] as $line)<option data-receipt="{{ $line->idpenerimaan }}" value="{{ $line->iddetail_penerimaan }}">{{ $line->nama }} · diterima {{ $line->jumlah_terima }}</option>@endforeach</select></div><div class="col-md-2 mb-3"><label>Jumlah</label><input class="form-control" type="number" min="1" name="items[__N__][jumlah]" required></div><div class="col-md-3 mb-3"><label>Alasan</label><input class="form-control" maxlength="200" name="items[__N__][alasan]" required></div><div class="col-md-2 mb-3"><button type="button" class="btn btn-outline-danger remove-item">Hapus baris</button></div></div></template>
@endif
 <button class="btn btn-primary mt-2" type="submit">{{ $type==='penjualan'?'Konfirmasi & simpan':'Simpan transaksi' }}</button>
</form></x-card>
@endsection
@push('scripts')
<script>
(() => {
 const container=document.getElementById('items-container'), template=document.getElementById('item-template');
 let next=0;const oldItems=@js(old('items',[]));
 const add=(values={})=>{const index=next++;const html=template.innerHTML.replaceAll('__N__',String(index));container.insertAdjacentHTML('beforeend',html);const row=container.lastElementChild;Object.entries(values).forEach(([key,value])=>{const field=row.querySelector(`[name="items[${index}][${key}]"]`);if(field)field.value=value;});filterLines();summary();};
 document.getElementById('add-item').addEventListener('click',add);
 container.addEventListener('click',e=>{if(e.target.classList.contains('remove-item')){e.target.closest('.item-row').remove();filterLines();summary();}});
 const filterLines=()=>{const selected=document.getElementById('purchase-select')?.value;const receipt=document.getElementById('receipt-select')?.value;container.querySelectorAll('.purchase-line').forEach(s=>Array.from(s.options).forEach(o=>{if(o.value)o.hidden=selected&&o.dataset.purchase!==selected;}));container.querySelectorAll('.receipt-line').forEach(s=>Array.from(s.options).forEach(o=>{if(o.value)o.hidden=receipt&&o.dataset.receipt!==receipt;}));};
 document.getElementById('purchase-select')?.addEventListener('change',filterLines);document.getElementById('receipt-select')?.addEventListener('change',filterLines);
 const summary=()=>{const box=document.getElementById('sale-summary');if(!box)return;let subtotal=0;container.querySelectorAll('.item-row').forEach(row=>{const opt=row.querySelector('.sale-item')?.selectedOptions[0],qty=Number(row.querySelector('.sale-qty')?.value||0);subtotal+=Number(opt?.dataset.price||0)*qty;});const ppn=Math.round(subtotal*.11);box.textContent=`Subtotal: Rp ${subtotal.toLocaleString('id-ID')} · PPN 11%: Rp ${ppn.toLocaleString('id-ID')} · Total: Rp ${(subtotal+ppn).toLocaleString('id-ID')}`;};
 container.addEventListener('input',summary);container.addEventListener('change',summary);if(oldItems.length)oldItems.forEach(add);else add();
})();
</script>
@endpush
