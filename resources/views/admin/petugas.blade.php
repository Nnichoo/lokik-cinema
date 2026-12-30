@extends('layouts.app')
@section('title','Petugas')
@section('content')
<div class="wrap page">
    <h1 class="title">Admin</h1>
    @include('partials.admin-nav')
    <div class="split">
        <section>
            <h2 class="h2">Petugas pintu</h2>
            <p class="muted" style="margin-top:6px">Petugas hanya bisa memeriksa tiket. Mereka tidak bisa membuka halaman admin lain.</p>
            @if($petugas->isEmpty())<p class="empty muted">Belum ada akun petugas.</p>@endif
            <ul class="list">@foreach($petugas as $p)<li class="item"><div><p class="h3">{{ $p->nama }}</p><p class="muted small">{{ $p->email }}</p></div>
                <form method="post" action="{{ route('admin.staff.destroy',$p) }}" data-confirm="Hapus akses {{ $p->nama }}? Akunnya tidak bisa dipakai lagi.">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Hapus akses</button></form></li>@endforeach</ul>
        </section>
        <aside class="panel side">
            <h2 class="h2">Tambah petugas</h2>
            <form class="form" method="post" action="{{ route('admin.staff.store') }}">@csrf
                <label>Nama<input class="field" name="nama" value="{{ old('nama') }}" required maxlength="100" autocomplete="off"></label>
                <label>Email<input class="field" type="email" name="email" value="{{ old('email') }}" required autocomplete="off"></label>
                <label>Kata sandi awal, minimal 8 karakter<input class="field" type="password" name="password" required minlength="8" autocomplete="new-password"></label>
                <button class="btn btn-primary">Buat akun petugas</button>
            </form>
        </aside>
    </div>
</div>
@endsection
