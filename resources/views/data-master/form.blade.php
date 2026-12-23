@extends('layouts.app')
@section('title','Ubah '.$config['title'])
@section('heading','Ubah '.$config['title'])
@section('content')
<x-card :title="'Ubah '.$config['title']">
<form method="post" action="{{ route('master.'.$resource.'.update',$item->{$config['key']}) }}">@csrf @method('PUT')
@foreach($config['fields'] as $name=>$label)
 @if($resource==='margin') @continue @endif
 @if($name==='password') @continue @endif
 <div class="mb-3"><label class="form-label">{{ $label }}</label>
 @if($name==='idsatuan'||$name==='idrole')<select class="form-select" name="{{ $name }}" required>@foreach($lookups as $option)<option value="{{ $name==='idsatuan'?$option->idsatuan:$option->idrole }}" @selected($item->{$name}==($name==='idsatuan'?$option->idsatuan:$option->idrole))>{{ $name==='idsatuan'?$option->nama_satuan:$option->nama_role }}</option>@endforeach</select>
 @else<input class="form-control" name="{{ $name }}" value="{{ old($name,$item->{$name}) }}" maxlength="255" required>@endif</div>
@endforeach
@if($resource==='user')<div class="mb-3"><label>Password baru (kosongkan jika tidak diubah)</label><input class="form-control" type="password" name="password" maxlength="100"></div>@endif
<button class="btn btn-primary">Simpan perubahan</button> <a class="btn btn-secondary" href="{{ route('master.'.$resource.'.index') }}">Batal</a>
</form></x-card>
@endsection
