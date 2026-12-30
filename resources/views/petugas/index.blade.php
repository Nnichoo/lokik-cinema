@extends('layouts.app')
@section('title','Periksa tiket')
@section('content')
<div class="wrap page">
    <h1 class="title">Periksa tiket</h1>
    <div class="split">
        <section>
            @if($booking)
            @php($hasil=$booking->entryState())
            <article class="check check-{{ $hasil }}">
                <h2 class="title">{{ ['sah'=>'Tiket sah','dipakai'=>'Sudah dipakai','batal'=>'Tiket dibatalkan','belum-bayar'=>'Belum dibayar','terlalu-awal'=>'Belum waktunya masuk','selesai'=>'Film sudah selesai'][$hasil] }}</h2>
                @if($hasil==='dipakai')<p class="num">Dipakai masuk {{ $booking->dipakai_at->translatedFormat('j F') }} pukul {{ $booking->dipakai_at->format('H:i') }}.</p>
                @elseif($hasil==='terlalu-awal')<p class="num">Pintu dibuka {{ $booking->showtime->mulai_at->copy()->subHour()->translatedFormat('l, j F') }} pukul {{ $booking->showtime->mulai_at->copy()->subHour()->format('H:i') }}.</p>@endif
                <dl class="ticket-facts">
                    <div><dt>Film</dt><dd>{{ $booking->showtime->film->judul }} ({{ $booking->showtime->film->rating }})</dd></div>
                    <div><dt>Tayang</dt><dd class="num">{{ $booking->showtime->dayLabel() }}, {{ $booking->showtime->mulai_at->format('H:i') }}</dd></div>
                    <div><dt>Studio</dt><dd>{{ $booking->showtime->studio->nama }}{{ $booking->showtime->studio->typeSuffix() }}</dd></div>
                    <div><dt>Atas nama</dt><dd>{{ $booking->user->nama }}</dd></div>
                    <div><dt>{{ $booking->details->count() }} orang, kursi</dt><dd class="stub-seats">{{ $booking->details->pluck('seat.kode')->join(', ') }}</dd></div>
                </dl>
                @if($hasil==='sah')<form method="post" action="{{ route('checkin.store') }}">@csrf<input type="hidden" name="kode" value="{{ $booking->kode_booking }}"><button class="btn btn-primary btn-block" autofocus>Izinkan {{ $booking->details->count() }} orang masuk</button></form>@endif
            </article>
            @elseif($dicari)
            <article class="check check-batal" role="alert"><h2 class="title">Tiket tidak ditemukan</h2><p>Periksa lagi kodenya. Contoh yang benar: LKK-AB12CD34EF56.</p></article>
            @else
            <p class="lead">Pindai QR di tiket pelanggan, atau ketik kode bookingnya.</p>
            @endif
        </section>
        <aside class="panel side">
            <form class="form" id="scan-form" action="{{ route('checkin.index') }}">
                <label>Kode booking<input class="field" id="scan-code" name="kode" required maxlength="300" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="LKK-…"></label>
                <button class="btn btn-primary">Periksa</button>
            </form>
            <div class="scan" id="scan" hidden>
                <video id="scan-video" playsinline muted hidden></video>
                <button class="btn btn-block" type="button" id="scan-start" hidden>Pindai dengan kamera</button>
                <label class="btn btn-block" id="scan-photo">Foto QR<input class="sr" type="file" accept="image/*" capture="environment"></label>
                <p class="small" id="scan-note" role="status"></p>
            </div>
        </aside>
    </div>
</div>
<script src="{{ asset('assets/vendor/jsqr.js') }}" defer></script>
<script src="{{ asset('assets/scan.js') }}?v={{ filemtime(public_path('assets/scan.js')) }}" defer></script>
@endsection
