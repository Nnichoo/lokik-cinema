@extends('layouts.app')
@section('title','Laporan')
@section('content')
@php
    // Round the axis up to a readable step: 1, 2 or 5 times a power of ten.
    $maks=max(1,$harian->max('total'));$p=10**floor(log10($maks));$atas=collect([1,2,5,10])->map(fn($k)=>$k*$p)->first(fn($v)=>$v>=$maks);
    $singkat=fn($n)=>$n>=1000000?'Rp'.str_replace('.',',',(string)round($n/1000000,1)).' jt':($n>=1000?'Rp'.round($n/1000).' rb':'Rp'.$n);
    $jarak=(int)ceil($harian->count()/7);$filmMaks=max(1,(int)$film->max('tiket'));
    $periode=['dari'=>$dari->toDateString(),'sampai'=>$sampai->toDateString()];
@endphp
<div class="wrap page">
    <h1 class="title">Admin</h1>
    @include('partials.admin-nav')
    <form class="filter" action="{{ route('admin.report') }}">
        <label>Dari<input class="field" type="date" name="dari" value="{{ $periode['dari'] }}" max="{{ today()->toDateString() }}"></label>
        <label>Sampai<input class="field" type="date" name="sampai" value="{{ $periode['sampai'] }}" max="{{ today()->toDateString() }}"></label>
        <button class="btn btn-primary">Tampilkan</button>
        <a class="btn" href="{{ route('admin.report',$periode+['format'=>'csv']) }}">Unduh CSV</a>
    </form>
    <dl class="stats money">
        <div><dt>Pendapatan</dt><dd class="num">@rupiah($total)</dd></div><div><dt>Tiket terjual</dt><dd class="num">{{ $tiket }}</dd></div>
        <div><dt>Pesanan lunas</dt><dd class="num">{{ $pesanan }}</dd></div><div><dt>Dana dikembalikan</dt><dd class="num">@rupiah($refund)</dd></div>
    </dl>
    <figure class="chart">
        <figcaption><h2 class="h2">Pendapatan per hari</h2><p class="muted small">Menurut tanggal bayar. Pesanan yang dibatalkan tidak dihitung.</p></figcaption>
        @if($total===0)<p class="empty muted">Belum ada penjualan pada periode ini.</p>
        @else
        <div class="cols" style="--n:{{ $harian->count() }}" role="img" aria-label="Grafik batang pendapatan per hari. Angka lengkap ada di tabel di bawahnya.">
            <div class="grid" aria-hidden="true">@foreach([1,.5,0] as $g)<span style="bottom:{{ $g*100 }}%"><i class="num">{{ $singkat($atas*$g) }}</i></span>@endforeach</div>
            <div class="bars">@foreach($harian as $i=>$h)<div class="col" data-tip="{{ $h['tanggal']->translatedFormat('j M') }}: Rp{{ number_format($h['total'],0,',','.') }}, {{ $h['pesanan'] }} pesanan"><b style="height:{{ round(100*$h['total']/$atas,2) }}%"></b>@if($i%$jarak===0)<small class="num {{ intdiv($i,$jarak)%2?'alt':'' }}">{{ $h['tanggal']->translatedFormat('j M') }}</small>@endif</div>@endforeach</div>
        </div>
        <details class="data"><summary>Lihat sebagai tabel</summary><div class="table-scroll"><table><thead><tr><th>Tanggal</th><th>Pesanan</th><th>Pendapatan</th></tr></thead><tbody>@foreach($harian as $h)<tr><td>{{ $h['tanggal']->translatedFormat('l, j M Y') }}</td><td class="num">{{ $h['pesanan'] }}</td><td class="num">@rupiah($h['total'])</td></tr>@endforeach</tbody></table></div></details>
        @endif
    </figure>
    <div class="charts-2">
        <figure class="chart">
            <figcaption><h2 class="h2">Film terlaris</h2><p class="muted small">Jumlah tiket yang dibayar pada periode ini.</p></figcaption>
            @if($film->isEmpty())<p class="empty muted">Belum ada tiket terjual.</p>@endif
            <ul class="rows">@foreach($film->take(8) as $f)<li><span>{{ $f->judul }}</span><strong class="num">{{ $f->tiket }} tiket</strong><div class="track"><b style="width:{{ round(100*$f->tiket/$filmMaks,2) }}%"></b></div></li>@endforeach</ul>
        </figure>
        <figure class="chart">
            <figcaption><h2 class="h2">Kursi terisi per studio</h2><p class="muted small">Hanya tayangan yang sudah mulai.</p></figcaption>
            @if($studio->isEmpty())<p class="empty muted">Belum ada tayangan yang mulai pada periode ini.</p>@endif
            <ul class="rows">@foreach($studio as $s)<li><span>{{ $s['nama'] }}</span><strong class="num">{{ str_replace('.',',',(string)round($s['persen'],1)) }}%</strong><div class="track full"><b style="width:{{ round($s['persen'],2) }}%"></b></div><small class="muted num">{{ $s['terjual'] }} dari {{ $s['kursi'] }} kursi, {{ $s['tayang'] }} tayangan</small></li>@endforeach</ul>
        </figure>
    </div>
</div>
@endsection
