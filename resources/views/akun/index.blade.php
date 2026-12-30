@extends('layouts.app')
@section('title','Akun')
@section('content')
@php($u=auth()->user())
<div class="wrap page">
    <h1 class="title">Akun</h1>
    <div class="account">
        <section><h2 class="h2">Profil</h2>
            <form class="form" method="post" action="{{ route('account.update') }}">@csrf @method('PUT')
                <label>Nama lengkap<input class="field" name="nama" value="{{ old('nama',$u->nama) }}" required maxlength="100" autocomplete="name" @error('nama') aria-invalid="true" @enderror></label>
                <label>Email<input class="field" type="email" name="email" value="{{ old('email',$u->email) }}" required autocomplete="email" @error('email') aria-invalid="true" @enderror></label>
                <button class="btn btn-primary">Simpan profil</button>
            </form></section>
        <section><h2 class="h2">Kata sandi</h2>
            <form class="form" method="post" action="{{ route('account.password') }}">@csrf @method('PUT')
                <label>Kata sandi lama<input class="field" type="password" name="password_lama" required autocomplete="current-password" @error('password_lama') aria-invalid="true" @enderror></label>
                <label>Kata sandi baru, minimal 8 karakter<input class="field" type="password" name="password" required minlength="8" autocomplete="new-password" @error('password') aria-invalid="true" @enderror></label>
                <label>Ulangi kata sandi baru<input class="field" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
                <button class="btn btn-primary">Ganti kata sandi</button>
            </form></section>
    </div>
    <form method="post" action="{{ route('logout') }}" style="margin-top:40px">@csrf<button class="btn">Keluar dari akun</button></form>
</div>
@endsection
