@php($gambar=\App\Support\PosterArt::url($film))
<span class="poster {{ $class??'' }}" style="--tone:{{ \App\Support\PosterArt::tone($film) }}"><span class="poster-name" aria-hidden="true">{{ $film->judul }}</span>@if($gambar)<img src="{{ $gambar }}" alt="" @if(empty($eager)) loading="lazy" @endif>@endif</span>
