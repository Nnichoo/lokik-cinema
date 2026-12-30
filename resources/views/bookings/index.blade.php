@extends('layouts.app')
@section('title','Tiket saya')
@section('content')
<div class="wrap page">
    <h1 class="title">Tiket saya</h1>
    <nav class="tabs" aria-label="Jenis tiket"><a href="{{ route('bookings.index') }}" @if(!$lalu) aria-current="page" @endif>Akan datang ({{ $jumlah }})</a><a href="{{ route('bookings.index',['lihat'=>'lalu']) }}" @if($lalu) aria-current="page" @endif>Riwayat</a></nav>
    @if($bookings->isEmpty())
    <div class="empty"><p class="h3">{{ $lalu?'Belum ada riwayat tiket.':'Tidak ada tiket yang akan datang.' }}</p><a class="btn btn-primary" href="{{ route('films.index') }}">Pilih film</a></div>
    @endif
    <ul class="list" style="margin-top:20px">
        @foreach($bookings as $b)
        <li><a class="booking" href="{{ route('bookings.show',$b) }}">
            @include('partials.poster',['film'=>$b->showtime->film,'class'=>'poster-thumb'])
            <div><h2 class="h3">{{ $b->showtime->film->judul }}</h2><p class="muted small num">{{ $b->showtime->mulai_at->translatedFormat('l, j F Y') }} pukul {{ $b->showtime->mulai_at->format('H:i') }}<br>{{ $b->showtime->studio->nama }}, kursi {{ $b->details->pluck('seat.kode')->join(', ') }}</p></div>
            <div class="end"><strong class="num">@rupiah($b->total)</strong><p class="status status-{{ $b->shownStatus() }}">{{ $b->statusLabel() }}</p></div>
        </a></li>
        @endforeach
    </ul>
    {{ $bookings->links() }}
</div>
@endsection
