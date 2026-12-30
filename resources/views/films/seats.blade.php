@extends('layouts.app')
@section('title','Pilih kursi '.$showtime->film->judul)
@section('content')
@php($studio=$showtime->studio)
@php($tengah=$studio->kolom>=8?intdiv($studio->kolom,2):0)
<div class="wrap page" style="padding-bottom:0">
    <h1 class="title">Pilih kursi</h1>
    <ul class="facts" style="margin-top:12px"><li><a class="link" href="{{ route('films.show',$showtime->film) }}">{{ $showtime->film->judul }}</a></li><li class="num">{{ $showtime->dayLabel() }}, {{ $showtime->mulai_at->format('H:i') }} WIB</li><li>{{ $studio->nama }}{{ $studio->typeSuffix() }}</li></ul>
    <div class="split" style="margin-bottom:64px">
        <form method="post" action="{{ route('bookings.store',$showtime) }}" id="reserve-form" class="hall" data-price="{{ $showtime->ticketPrice() }}">
            @csrf
            @if(!$hold&&(!auth()->check()||auth()->user()->role==='PELANGGAN'))
            <div class="finder" id="finder" hidden><span>Berapa orang? Kami carikan kursi yang berdampingan.</span><div role="group" aria-label="Jumlah orang">@foreach(range(1,6) as $n)<button type="button" data-n="{{ $n }}">{{ $n }}</button>@endforeach</div></div>
            @endif
            <p class="hint" id="hall-hint" hidden>Geser ke samping untuk melihat semua kursi.</p>
            <div class="hall-scroll"><div class="hall-inner">
                <div class="screen" style="--tone:{{ \App\Support\PosterArt::tone($showtime->film) }}"><div class="screen-art {{ \App\Support\PosterArt::isFullPoster($showtime->film)?'full':'' }}">@if($gambar=\App\Support\PosterArt::url($showtime->film))<img src="{{ $gambar }}" alt="">@endif</div><span class="screen-name">Layar</span></div>
                @foreach($studio->seats->sortBy([['baris_label','asc'],['nomor','asc']])->groupBy('baris_label') as $baris=>$kursi)
                <div class="seat-row" role="group" aria-label="Baris {{ $baris }}">
                    <span class="row-name" aria-hidden="true">{{ $baris }}</span>
                    @foreach($kursi as $seat)
                    <label class="seat"><input type="checkbox" name="kursi[]" value="{{ $seat->id }}" data-code="{{ $seat->kode }}" aria-label="Kursi {{ $seat->kode }}" @checked(in_array($seat->id,(array)old('kursi',[]))) @disabled(in_array($seat->id,$occupied)||!$seat->is_active)><span>{{ $seat->nomor }}</span></label>
                    @if($seat->nomor===$tengah)<span class="aisle"></span>@endif
                    @endforeach
                    <span class="row-name" aria-hidden="true">{{ $baris }}</span>
                </div>
                @endforeach
            </div></div>
            <ul class="legend"><li><span class="swatch"></span>Tersedia</li><li><span class="swatch mine"></span>Pilihanmu</li><li><span class="swatch taken"></span>Terisi</li></ul>
            @if($showtime->film->isAdult())
            <label class="check-line adult"><input type="checkbox" name="usia" value="1" required @checked(old('usia'))> Semua penonton di pesanan ini berusia 17 tahun ke atas.</label>
            @endif
        </form>
        <aside class="panel side order">
            @if(auth()->check()&&auth()->user()->role!=='PELANGGAN')
            <p>Akun {{ strtolower(auth()->user()->role) }} tidak dapat memesan tiket.</p>
            @elseif($hold)
            <p>Selesaikan dulu pesananmu yang belum dibayar, atau lepas kursinya.</p>
            <a class="btn btn-primary btn-block" href="{{ route('bookings.show',$hold) }}">Buka pesanan</a>
            @else
            <h2 class="h2 wide">Pesananmu</h2>
            <div class="kv"><span class="muted wide">Kursi</span><strong id="seat-names" aria-live="polite">Belum ada</strong></div>
            <div class="kv wide"><span class="muted">Harga per kursi</span><strong class="num">@rupiah($showtime->ticketPrice())</strong></div>
            <div class="kv"><span class="muted wide">Total</span><strong class="sum num" id="seat-total">Rp0</strong></div>
            <button form="reserve-form" id="seat-submit" class="btn btn-primary btn-block">{{ auth()->check()?'Tahan kursi':'Masuk untuk memesan' }}</button>
            <p class="muted small wide">Kursi ditahan 10 menit selagi kamu membayar. Maksimal 6 kursi.</p>
            @endif
            <p class="err" id="seat-note" role="alert" style="grid-column:1/-1"></p>
        </aside>
    </div>
</div>
@endsection
