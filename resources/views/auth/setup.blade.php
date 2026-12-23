@extends('layouts.auth')
@section('title','Setup Administrator')
@section('content')
<div class="card card-outline card-primary"><div class="card-header text-center"><span class="h2">Administrator Pertama</span></div><div class="card-body"><p class="login-box-msg">Buat akun awal. Halaman ini tertutup otomatis setelah akun dibuat.</p>
<form method="post" action="{{ route('setup.store') }}">@csrf
  <div class="mb-3"><label>Username</label><input name="username" class="form-control" maxlength="45" value="{{ old('username') }}" required></div>
  <div class="mb-3"><label>Password, minimal 8 karakter</label><input type="password" name="password" class="form-control" required></div>
  <div class="mb-3"><label>Ulangi password</label><input type="password" name="password_confirmation" class="form-control" required></div>
  <button class="btn btn-primary w-100">Buat akun</button>
</form></div></div>
@endsection
