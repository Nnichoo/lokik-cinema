<a class="film" href="{{ route('films.show',array_filter(['film'=>$film,'hari'=>$hari])) }}">
    @include('partials.poster')
    <h3 class="h3">{{ $film->judul }}</h3>
    @if($film->tahun)<p class="muted small num">{{ $film->tahun }}</p>@endif
    <p class="muted small">{{ $film->genre }}<br>{{ $film->durasi_menit }} menit, {{ $film->rating }}</p>
    @if($film->schedules->isEmpty())<p class="small muted next">Belum ada jadwal</p>
    @elseif($hari!=='')<p class="next num">{{ $film->schedules->map(fn($s)=>$s->mulai_at->format('H:i'))->unique()->implode(', ') }}</p>
    @else<p class="next num">{{ $film->schedules[0]->dayLabel() }} {{ $film->schedules[0]->mulai_at->format('H:i') }}</p>@endif
</a>
