@extends('layouts.app')
@section('title','Masuk')
@section('content')
<div class="auth"><div class="auth-form">
    <h1 class="title">Masuk</h1>
    <p class="muted">Belum punya akun? <a class="link" href="{{ route('register') }}">Daftar</a></p>
    <form class="form" method="post" action="{{ route('login.store') }}">@csrf
        <label>Email<input class="field" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" @error('email') aria-invalid="true" @enderror></label>
        <label>Kata sandi<input class="field" type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn btn-primary">Masuk</button>
    </form>
    <p><a class="link" href="{{ route('password.request') }}">Lupa kata sandi?</a></p>
</div>@include('partials.auth-art')</div>
@endsection
