@extends('layouts.app')
@section('title','Lupa kata sandi')
@section('content')
<div class="auth"><div class="auth-form">
    <h1 class="title">Lupa kata sandi</h1>
    <p class="muted">Kami kirim tautan ke emailmu untuk membuat kata sandi baru.</p>
    <form class="form" method="post" action="{{ route('password.email') }}">@csrf
        <label>Email<input class="field" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
        <button class="btn btn-primary">Kirim tautan</button>
    </form>
    <p><a class="link" href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
</div>@include('partials.auth-art')</div>
@endsection
