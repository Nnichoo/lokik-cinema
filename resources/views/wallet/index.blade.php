@extends('layouts.app')
@section('title','Saldo')
@section('content')
@php($user=auth()->user()->fresh())
<div class="wrap page">
    <h1 class="muted">Saldo virtual</h1>
    <p class="title num" style="font-size:clamp(52px,8vw,96px)">@rupiah($user->saldo)</p>
    <div class="split">
        <section>
            <h2 class="h2">Riwayat</h2>
            @if($history->isEmpty())<p class="empty muted">Belum ada transaksi.</p>@endif
            <ul class="list">
                @foreach($history as $t)
                <li class="item">
                    <div><p class="h3">{{ $t->label() }}</p><p class="muted small num">@if($t->booking){{ $t->booking->showtime->film->judul }}, @endif{{ $t->created_at->translatedFormat('j M Y') }} pukul {{ $t->created_at->format('H:i') }}</p></div>
                    <div style="text-align:right"><strong class="num {{ $t->jenis==='PAYMENT'?'':'plus' }}">{{ $t->jenis==='PAYMENT'?'−':'+' }}@rupiah($t->jumlah)</strong><p class="muted small num">Saldo @rupiah($t->saldo_setelah)</p></div>
                </li>
                @endforeach
            </ul>
            {{ $history->links() }}
        </section>
        @if($user->role==='PELANGGAN')
        <aside class="panel side">
            <form method="post" action="{{ route('wallet.topup') }}">@csrf
                <input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <fieldset><legend class="h2">Isi saldo</legend>
                    <div class="choices">@foreach([50000,100000,200000,300000,500000] as $nominal)<label class="choice"><input type="radio" name="nominal" value="{{ $nominal }}" required @checked($nominal===100000)><span class="num">@rupiah($nominal)</span></label>@endforeach</div>
                </fieldset>
                <button class="btn btn-primary btn-block" style="margin-top:16px">Tambah saldo</button>
            </form>
            <p class="muted small">Saldo langsung bertambah karena ini hanya simulasi.</p>
        </aside>
        @endif
    </div>
</div>
@endsection
