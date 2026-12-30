@extends('layouts.app')
@section('title','Pesanan '.$booking->kode_booking)
@section('content')
@php($status=$booking->shownStatus())
@php($tayang=$booking->showtime)
@php($saldo=(int)auth()->user()->saldo)
<div class="wrap page">
    <h1 class="title no-print">{{ ['PENDING'=>'Bayar pesanan','PAID'=>$booking->dipakai_at?'Selamat menonton':'Tiketmu siap','EXPIRED'=>'Waktu bayar habis','CANCELLED'=>$booking->paid_at||$booking->dibatalkan_oleh==='BIOSKOP'?'Pesanan dibatalkan':'Kursi dilepas'][$status] }}</h1>
    <div class="split">
        <article class="ticket {{ $status==='PAID'?'':'void' }}">
            @include('partials.poster',['film'=>$tayang->film,'class'=>'ticket-art','eager'=>true])
            <div>
                <h2 class="title">{{ $tayang->film->judul }}</h2>
                <dl class="ticket-facts">
                    <div><dt>Tanggal</dt><dd>{{ $tayang->mulai_at->translatedFormat('l, j F Y') }}</dd></div>
                    <div><dt>Jam</dt><dd class="num">{{ $tayang->mulai_at->format('H:i') }} WIB</dd></div>
                    <div><dt>Bioskop</dt><dd>{{ $tayang->studio->bioskop }}</dd></div>
                    <div><dt>Studio</dt><dd>{{ $tayang->studio->nama }}{{ $tayang->studio->typeSuffix() }}</dd></div>
                </dl>
            </div>
            <dl class="stub">
                <div><dt>Kursi</dt><dd class="stub-seats">{{ $booking->details->pluck('seat.kode')->join(', ') }}</dd></div>
                @if($status==='PAID')<div class="qr {{ $booking->dipakai_at?'used':'' }}" role="img" aria-label="Kode QR tiket {{ $booking->kode_booking }}">{!! \App\Support\TicketQr::svg($booking) !!}@if($booking->dipakai_at)<span>Sudah dipakai</span>@endif</div>@endif
                <div><dt>Kode booking</dt><dd class="code">{{ $booking->kode_booking }}</dd></div>
            </dl>
        </article>
        <aside class="panel side no-print">
            @if($status==='PENDING')
            <p>Bayar sebelum waktu habis</p>
            <p class="clock" id="countdown" role="timer" data-seconds="{{ max(0,(int)ceil(now()->diffInSeconds($booking->expires_at))) }}">{{ $booking->expires_at->format('H:i') }}</p>
            <div class="kv"><span class="muted">{{ $booking->details->count() }} kursi</span><strong class="num">@rupiah($booking->total)</strong></div>
            <div class="kv"><span class="muted">Saldomu</span><strong class="num">@rupiah($saldo)</strong></div>
            @if($saldo>=$booking->total)
            <div class="kv"><span class="muted">Sisa setelah bayar</span><strong class="num">@rupiah($saldo-$booking->total)</strong></div>
            <form method="post" action="{{ route('bookings.pay',$booking) }}">@csrf<input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><button class="btn btn-primary btn-block">Bayar @rupiah($booking->total)</button></form>
            @else
            <p class="err">Saldomu kurang @rupiah($booking->total-$saldo).</p>
            <a class="btn btn-primary btn-block" href="{{ route('wallet.index') }}">Isi saldo</a>
            <p class="muted small">Kursi tetap ditahan. Setelah mengisi saldo, buka lagi pesanan ini dari Tiket saya.</p>
            @endif
            <form method="post" action="{{ route('bookings.release',$booking) }}">@csrf<button class="btn btn-block">Lepas kursi</button></form>
            @elseif($status==='PAID')
            <div class="kv"><span class="muted">Total dibayar</span><strong class="sum num">@rupiah($booking->total)</strong></div>
            <p class="muted small num">Dibayar {{ $booking->paid_at?->translatedFormat('j F Y') }} pukul {{ $booking->paid_at?->format('H:i') }} WIB. {{ $booking->dipakai_at?'Tiket dipakai masuk pukul '.$booking->dipakai_at->format('H:i').'.':'Tunjukkan QR ini di pintu studio, mulai 60 menit sebelum film.' }}</p>
            <button class="btn btn-primary btn-block" type="button" onclick="print()">Cetak tiket</button>
            @php($batas=$tayang->mulai_at->copy()->subHour())
            @if($booking->dipakai_at)
            @elseif(now()->lte($batas))
            <form method="post" action="{{ route('bookings.cancel',$booking) }}" data-confirm="Batalkan semua kursi di pesanan ini? Saldo kembali 100%.">@csrf<button class="btn btn-danger btn-block">Batalkan pesanan</button></form>
            <p class="muted small num">Bisa dibatalkan sampai {{ $batas->translatedFormat('j F') }} pukul {{ $batas->format('H:i') }} WIB dengan pengembalian penuh.</p>
            @else<p class="muted small">Pesanan tidak bisa dibatalkan lagi karena sudah kurang dari 60 menit sebelum tayang.</p>@endif
            @else
            @if($booking->dibatalkan_oleh==='BIOSKOP')<p>Bioskop membatalkan jadwal ini. Maaf atas perubahannya.</p>@endif
            <p>@if($booking->paid_at)Saldo sebesar @rupiah($booking->total) sudah dikembalikan.@else Kursi sudah dilepas dan saldomu tidak terpotong.@endif</p>
            <a class="btn btn-primary btn-block" href="{{ route('films.show',$tayang->film) }}">Pilih jadwal lagi</a>
            @endif
        </aside>
    </div>
</div>
@endsection
