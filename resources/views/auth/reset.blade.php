@extends('layouts.app')
@section('title','Kata sandi baru')
@section('content')
<div class="auth"><div class="auth-form">
    <h1 class="title">Kata sandi baru</h1>
    <form class="form" method="post" action="{{ route('password.update') }}">@csrf<input type="hidden" name="token" value="{{ $token }}">
        <label>Email<input class="field" type="email" name="email" value="{{ old('email',$email) }}" required autocomplete="email"></label>
        <label>Kata sandi baru, minimal 8 karakter<input class="field" type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <label>Ulangi kata sandi baru<input class="field" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
        <button class="btn btn-primary">Simpan kata sandi</button>
    </form>
</div>@include('partials.auth-art')</div>
@endsection
