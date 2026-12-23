@extends('layouts.auth')
@section('title','Login')
@section('content')
<div class="card card-outline card-primary"><div class="card-header text-center"><a class="h1"><b>Chiikawa</b> Land</a></div><div class="card-body"><p class="login-box-msg">Masuk menggunakan username dan password.</p>
<form method="post" action="{{ route('login.store') }}">@csrf
  <div class="input-group mb-3"><input name="username" class="form-control" placeholder="Username" value="{{ old('username') }}" required autofocus><div class="input-group-text"><span class="bi bi-person"></span></div></div>
  <div class="input-group mb-3"><input type="password" name="password" class="form-control" placeholder="Password" required><div class="input-group-text"><span class="bi bi-lock"></span></div></div>
  <button class="btn btn-primary w-100">Masuk</button>
</form></div></div>
@endsection
