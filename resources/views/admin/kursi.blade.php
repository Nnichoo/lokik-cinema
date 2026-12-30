@extends('layouts.app')
@section('title','Kursi '.$studio->nama)
@section('content')
<div class="wrap page">
    <h1 class="title">Admin</h1>
    @include('partials.admin-nav')
    <h2 class="h2" style="margin-top:32px">Kursi {{ $studio->nama }}</h2>
    <p class="muted" style="margin:6px 0 24px">Pilih kursi yang rusak. Kursi itu tidak dijual sampai kamu melepas tandanya.</p>
    <form class="hall" method="post" action="{{ route('admin.studios.seats.update',$studio) }}">@csrf @method('PUT')
        <div class="hall-scroll"><div class="hall-inner"><p class="muted small" style="margin-bottom:14px">Layar</p>
            @foreach($studio->seats->sortBy([['baris_label','asc'],['nomor','asc']])->groupBy('baris_label') as $baris=>$kursi)
            <div class="seat-row" role="group" aria-label="Baris {{ $baris }}"><span class="row-name" aria-hidden="true">{{ $baris }}</span>
                @foreach($kursi as $k)<label class="seat broken"><input type="checkbox" name="rusak[]" value="{{ $k->id }}" aria-label="Kursi {{ $k->kode }} rusak" @checked(!$k->is_active)><span>{{ $k->nomor }}</span></label>@endforeach
            <span class="row-name" aria-hidden="true">{{ $baris }}</span></div>
            @endforeach
        </div></div>
        <ul class="legend"><li><span class="swatch"></span>Dijual</li><li><span class="swatch rusak"></span>Rusak</li></ul>
        <div class="actions"><button class="btn btn-primary">Simpan kursi</button><a class="btn" href="{{ route('admin.dashboard') }}#studio">Batal</a></div>
    </form>
</div>
@endsection
