@extends('layouts.app')
@section('title','Daftar')
@section('content')
<div class="auth"><div class="auth-form">
    <h1 class="title">Buat akun</h1>
    <p class="muted">Akun baru mendapat saldo virtual Rp500.000. Sudah punya akun? <a class="link" href="{{ route('login') }}">Masuk</a></p>
    <form class="form" method="post" action="{{ route('register.store') }}">@csrf
        <label>Nama lengkap<input class="field" name="nama" value="{{ old('nama') }}" required maxlength="100" autocomplete="name" @error('nama') aria-invalid="true" @enderror></label>
        <label>Email<input class="field" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" @error('email') aria-invalid="true" @enderror></label>
        <label>Kata sandi, minimal 8 karakter<input class="field" type="password" name="password" required minlength="8" autocomplete="new-password" @error('password') aria-invalid="true" @enderror></label>
        <label>Ulangi kata sandi<input class="field" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
        <button class="btn btn-primary">Buat akun</button>
    </form>
</div>@include('partials.auth-art')</div>
@endsection
