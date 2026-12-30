@php($akun=auth()->user())
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0a1e25">
<title>@yield('title','Lokik.Id') — Lokik.Id</title>
<link rel="icon" href="{{ asset('assets/favicon.svg') }}" type="image/svg+xml">
<link rel="preload" href="{{ asset('assets/fonts/archivo.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ filemtime(public_path('assets/app.css')) }}">
<script>document.documentElement.classList.add('js')</script>
<script src="{{ asset('assets/app.js') }}?v={{ filemtime(public_path('assets/app.js')) }}" defer></script>
</head>
<body>
<a class="skip" href="#isi">Langsung ke isi</a>
<header class="site-head"><div class="wrap">
    <a class="brand" href="{{ route('films.index') }}">LOKIK<b>.ID</b></a>
    <nav class="nav" aria-label="Menu utama">
        <a class="wide" href="{{ route('films.index') }}" @if(request()->routeIs('films.*','seats.*')) aria-current="page" @endif>Film</a>
        @if($akun)
            @if($akun->role==='PETUGAS')
                <a href="{{ route('checkin.index') }}" @if(request()->routeIs('checkin.*')) aria-current="page" @endif>Periksa tiket</a>
            @elseif($akun->role==='ADMIN')
                <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.*')) aria-current="page" @endif>Admin</a>
            @else
                <a href="{{ route('bookings.index') }}" @if(request()->routeIs('bookings.*')) aria-current="page" @endif>Tiket<span class="wide"> saya</span></a>
                <a class="num" href="{{ route('wallet.index') }}" @if(request()->routeIs('wallet.*')) aria-current="page" @endif><span class="sr">Saldo </span>@rupiah($akun->saldo)</a>
            @endif
            <a href="{{ route('account.edit') }}" @if(request()->routeIs('account.*')) aria-current="page" @endif>Akun</a>
            <form class="wide" method="post" action="{{ route('logout') }}">@csrf<button>Keluar</button></form>
        @else
            <a href="{{ route('login') }}">Masuk</a>
            <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Daftar</a>
        @endif
    </nav>
</div></header>
<main id="isi">
@php($dibuka=request()->routeIs('bookings.show')?request()->route('booking')?->id:null)
@if($tertunda&&$tertunda->id!==$dibuka)
<div class="notice no-print"><div class="wrap"><p>Kursimu ditahan sampai <strong class="num">{{ $tertunda->expires_at->format('H:i') }}</strong>.</p><a class="btn btn-primary btn-sm" href="{{ route('bookings.show',$tertunda) }}">Lanjut bayar</a></div></div>
@endif
@foreach($batalBioskop as $b)
@if($b->id!==$dibuka)<div class="notice notice-bad no-print" role="alert"><div class="wrap"><p>Bioskop membatalkan jadwal <strong>{{ $b->showtime->film->judul }}</strong>.{{ $b->paid_at?' Saldomu sudah dikembalikan.':'' }}</p><a class="btn btn-sm" href="{{ route('bookings.show',$b) }}">Lihat pesanan</a></div></div>@endif
@endforeach
@if(session('success')||(isset($errors)&&$errors->any()))
<div class="wrap no-print">
    @if(session('success'))<p class="flash flash-ok" role="status">{{ session('success') }}</p>@endif
    @if(isset($errors)&&$errors->any())<div class="flash flash-bad" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
</div>
@endif
@yield('content')
</main>
<footer class="site-foot"><div class="wrap"><span>© {{ date('Y') }} Lokik.Id oleh Lontong Kikil</span><span>Jadwal, harga, dan saldo di situs ini hanya simulasi. Poster milik pemegang hak ciptanya.</span></div></footer>
</body>
</html>
