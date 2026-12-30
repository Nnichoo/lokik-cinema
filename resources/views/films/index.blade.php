@extends('layouts.app')
@section('title',$cari!==''?'Cari: '.$cari:(($genre!==''||$hari!==''?trim('Film '.$genre).($hari!==''?' '.lcfirst($days[$hari]):''):'Sedang tayang')))
@section('content')
@if($featured->isNotEmpty())
<section class="hero" style="--tone:{{ \App\Support\PosterArt::tone($featured[0]) }}" aria-label="Film pilihan">
    <h1 class="sr">Film yang sedang tayang di Lokik.Id</h1>
    @foreach($featured as $i=>$f)
    <div class="slide" id="pilihan-{{ $f->id }}" data-tone="{{ \App\Support\PosterArt::tone($f) }}" @if($i) hidden @endif><div class="wrap">
        <div class="hero-copy">
            <h2 class="display">{{ $f->judul }}</h2>
            <ul class="facts"><li>{{ $f->genre }}</li>@if($f->tahun)<li>{{ $f->tahun }}</li>@endif<li>{{ $f->durasi_menit }} menit</li><li>{{ $f->rating }}</li></ul>
            <p class="lead">{{ $f->sinopsis }}</p>
            <div class="times">
                @foreach($f->schedules->take(3) as $s)
                <a class="time" href="{{ route('seats.show',$s) }}"><strong class="num">{{ $s->mulai_at->format('H:i') }}</strong><span>{{ $s->dayLabel() }}, {{ $s->studio->typeLabel() }}</span></a>
                @endforeach
            </div>
            <p><a class="link" href="{{ route('films.show',$f) }}">Semua jadwal {{ $f->judul }}</a></p>
        </div>
        <div class="hero-art {{ \App\Support\PosterArt::isFullPoster($f)?'full':'' }}">@if(\App\Support\PosterArt::isFullPoster($f))<img class="hero-blur" src="{{ \App\Support\PosterArt::url($f) }}" alt="">@endif @include('partials.poster',['film'=>$f,'eager'=>$i===0])</div>
    </div></div>
    @endforeach
    @if($featured->count()>1)
    <div class="picks"><div class="wrap">
        @foreach($featured as $i=>$f)<button class="pick" type="button" aria-controls="pilihan-{{ $f->id }}" aria-pressed="{{ $i?'false':'true' }}" aria-label="Tampilkan {{ $f->judul }}">@include('partials.poster',['film'=>$f,'class'=>'poster-thumb','eager'=>true])</button>@endforeach
    </div></div>
    @endif
</section>
@endif
@if($board->isNotEmpty())
<section class="board"><div class="wrap">
    <h2 class="title">Jadwal di layar</h2>
    @if($board->count()>1)
    <div class="days no-print" role="group" aria-label="Pilih hari jadwal">
        @foreach($board as $tgl=>$list)<button class="day" type="button" aria-controls="papan-{{ $tgl }}" aria-pressed="false">{{ $days[$tgl] }}</button>@endforeach
    </div>
    @endif
    @foreach($board as $tgl=>$list)
    <div class="day-block" id="papan-{{ $tgl }}">
        <h3 class="h3">{{ $days[$tgl] }}</h3>
        <ul>
            @foreach($list as $s)
            <li><a class="board-row" href="{{ route('seats.show',$s) }}">
                <strong class="board-time num">{{ $s->mulai_at->format('H:i') }}</strong>
                <span class="board-film"><b>{{ $s->film->judul }}</b><span>{{ $s->studio->nama }}{{ $s->studio->typeSuffix() }}</span></span>
                <span class="board-seats num">{{ $s->seatsLabel() }}</span>
                <strong class="board-price num">@rupiah($s->ticketPrice())</strong>
            </a></li>
            @endforeach
        </ul>
        <p class="board-more"><a class="link" href="{{ route('films.index',['hari'=>$tgl]) }}#film">Semua film {{ lcfirst($days[$tgl]) }}</a></p>
    </div>
    @endforeach
</div></section>
@endif
<section class="wrap page" id="film">
    <div class="bar">
        <{{ $featured->isNotEmpty()?'h2':'h1' }} class="title">{{ $cari!==''?'Hasil untuk “'.$cari.'”':($hari!==''?($genre?:'Film').' '.lcfirst($days[$hari]):($genre?:'Semua film')) }}</{{ $featured->isNotEmpty()?'h2':'h1' }}>
        <form class="search" role="search" action="{{ route('films.index') }}">
            <label class="sr" for="cari">Cari judul atau genre</label>
            <input class="field" id="cari" type="search" name="cari" value="{{ $cari }}" placeholder="Cari judul atau genre" maxlength="100">
            <button class="btn">Cari</button>
        </form>
    </div>
    @if($days->isNotEmpty())
    <nav class="days picker" aria-label="Hari tayang">
        <a class="day" href="{{ route('films.index',array_filter(['genre'=>$genre])) }}#film" @if($hari===''&&$cari==='') aria-current="true" @endif>Semua hari</a>
        @foreach($days as $tgl=>$nama)<a class="day" href="{{ route('films.index',array_filter(['hari'=>$tgl,'genre'=>$genre])) }}#film" @if($hari===$tgl&&$cari==='') aria-current="true" @endif>{{ $nama }}</a>@endforeach
    </nav>
    @endif
    @if($genres->count()>1)
    <nav class="days genres" aria-label="Genre">
        <a class="day" href="{{ route('films.index',array_filter(['hari'=>$hari])) }}#film" @if($genre===''&&$cari==='') aria-current="true" @endif>Semua genre</a>
        @foreach($genres as $g)<a class="day" href="{{ route('films.index',array_filter(['hari'=>$hari,'genre'=>$g])) }}#film" @if($genre===$g) aria-current="true" @endif>{{ $g }}</a>@endforeach
    </nav>
    @endif
    @if($films->isEmpty())
    <div class="empty">
        @if($cari!==''||$genre!==''||$hari!=='')<p class="h3">Tidak ada film yang cocok.</p><p class="muted">Coba kata yang lebih pendek, atau lihat semua film yang sedang tayang.</p><a class="btn" href="{{ route('films.index') }}">Lihat semua film</a>
        @else<p class="h3">Belum ada film yang tayang.</p><p class="muted">Jadwal baru akan muncul di sini.</p>@endif
    </div>
    @endif
    @forelse($shelves as $nama=>$isi)
    <section class="shelf">
        <h{{ $featured->isNotEmpty()?3:2 }} class="h2">{{ $nama }}</h{{ $featured->isNotEmpty()?3:2 }}>
        <div class="films">@foreach($isi as $film)@include('partials.film-card')@endforeach</div>
    </section>
    @empty
    <div class="films">@foreach($films as $film)@include('partials.film-card')@endforeach</div>
    @endforelse
</section>
@endsection
