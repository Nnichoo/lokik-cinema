@php($di=request()->routeIs('admin.dashboard')?'':route('admin.dashboard'))
<nav class="tabs" aria-label="Bagian admin">
    <a href="{{ $di }}#jadwal">Jadwal</a><a href="{{ $di }}#film">Film</a><a href="{{ $di }}#studio" @if(request()->routeIs('admin.studios.*')) aria-current="page" @endif>Studio</a>
    <a href="{{ route('admin.orders') }}" @if(request()->routeIs('admin.orders')) aria-current="page" @endif>Pesanan</a>
    <a href="{{ route('admin.report') }}" @if(request()->routeIs('admin.report')) aria-current="page" @endif>Laporan</a>
    <a href="{{ route('admin.staff') }}" @if(request()->routeIs('admin.staff')) aria-current="page" @endif>Petugas</a>
    <a href="{{ route('checkin.index') }}">Periksa tiket</a>
</nav>
