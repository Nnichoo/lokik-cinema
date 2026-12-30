@extends('layouts.app')
@section('title',$film->judul)
@section('content')
<section class="film-top {{ \App\Support\PosterArt::isFullPoster($film)?'full':'' }}" style="--tone:{{ \App\Support\PosterArt::tone($film) }}">
    @if($latar=\App\Support\PosterArt::url($film))<img class="backdrop" src="{{ $latar }}" alt="">@endif
    <div class="wrap">
    @include('partials.poster',['eager'=>true])
    <div class="copy">
        <h1 class="display" style="font-size:clamp(40px,7vw,100px)">{{ $film->judul }}</h1>
        <ul class="facts"><li>{{ $film->genre }}</li>@if($film->tahun)<li>{{ $film->tahun }}</li>@endif<li>{{ $film->durasi_menit }} menit</li><li>{{ $film->rating }}</li></ul>
    </div>
    <p class="lead full">{{ $film->sinopsis }}</p>
</div></section>
<section class="wrap page">
    <h2 class="title">Pilih jadwal</h2>
    @php($hari=$schedules->groupBy(fn($s)=>$s->mulai_at->toDateString()))
    @if($hari->isEmpty())
    <div class="empty"><p class="h3">Belum ada jadwal untuk film ini.</p><a class="btn" href="{{ route('films.index') }}">Lihat film lain</a></div>
    @else
    @if($hari->count()>1)
    <div class="days no-print" role="group" aria-label="Pilih hari">
        @foreach($hari as $tgl=>$list)<button class="day" type="button" aria-controls="hari-{{ $tgl }}" aria-pressed="{{ $tgl===$dipilih?'true':'false' }}">{{ $list->first()->dayLabel() }}</button>@endforeach
    </div>
    @endif
    @foreach($hari as $tgl=>$list)
    <div class="day-block" id="hari-{{ $tgl }}">
        <h3 class="h3">{{ $list->first()->mulai_at->translatedFormat('l, j F Y') }}</h3>
        @foreach($list->groupBy('studio_id') as $jam)
        @php($studio=$jam->first()->studio)
        <div class="studio-row">
            <div><p class="h3">{{ $studio->nama }}</p><p class="muted small">{{ $studio->bioskop }}{{ $studio->typeSuffix() }}</p></div>
            <div class="times">
                @foreach($jam as $s)<a class="time" href="{{ route('seats.show',$s) }}"><strong class="num">{{ $s->mulai_at->format('H:i') }}</strong><span class="num">@rupiah($s->ticketPrice())</span><span class="num">{{ $s->seatsLabel() }}</span></a>@endforeach
            </div>
        </div>
        @endforeach
    </div>
    @endforeach
    @endif
</section>
@if($others->isNotEmpty())
<section class="wrap page" style="padding-top:0">
    <h2 class="h2" style="margin-bottom:24px">Film lain yang tayang</h2>
    <div class="films">@foreach($others as $f)<a class="film" href="{{ route('films.show',$f) }}">@include('partials.poster',['film'=>$f])<h3 class="h3">{{ $f->judul }}</h3><p class="muted small">{{ $f->genre }}</p></a>@endforeach</div>
</section>
@endif
@endsection
