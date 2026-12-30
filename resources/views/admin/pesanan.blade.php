@extends('layouts.app')
@section('title','Pesanan')
@section('content')
<div class="wrap page">
    <h1 class="title">Admin</h1>
    @include('partials.admin-nav')
    <form class="filter" action="{{ route('admin.orders') }}">
        <label>Cari<input class="field" type="search" name="cari" value="{{ $cari }}" maxlength="100" placeholder="Kode booking, nama, atau email"></label>
        <label>Status<select class="field" name="status"><option value="">Semua</option>@foreach(['PENDING'=>'Menunggu pembayaran','PAID'=>'Lunas','EXPIRED'=>'Kedaluwarsa','CANCELLED'=>'Dibatalkan'] as $k=>$v)<option value="{{ $k }}" @selected($status===$k)>{{ $v }}</option>@endforeach</select></label>
        <button class="btn btn-primary">Cari</button>
    </form>
    <p class="muted" role="status">{{ $pesanan->total() }} pesanan</p>
    <ul class="list">@foreach($pesanan as $b)
        <li class="item">
            <div><p class="h3">{{ $b->showtime->film->judul }}</p>
                <p class="muted small num">{{ $b->showtime->mulai_at->translatedFormat('l, j M Y') }} pukul {{ $b->showtime->mulai_at->format('H:i') }}, {{ $b->showtime->studio->nama }}, kursi {{ $b->details->pluck('seat.kode')->join(', ') }}<br>{{ $b->user->nama }} ({{ $b->user->email }})<br><span class="code">{{ $b->kode_booking }}</span><br>Dipesan {{ $b->created_at->translatedFormat('j M Y') }} pukul {{ $b->created_at->format('H:i') }}{{ $b->dipakai_at?', masuk pukul '.$b->dipakai_at->format('H:i'):'' }}</p></div>
            <div class="end"><strong class="num">@rupiah($b->total)</strong><p class="status status-{{ $b->shownStatus() }}">{{ $b->statusLabel() }}</p></div>
        </li>@endforeach</ul>
    @if($pesanan->isEmpty())<p class="empty muted">Tidak ada pesanan yang cocok.</p>@endif
    {{ $pesanan->links() }}
</div>
@endsection
