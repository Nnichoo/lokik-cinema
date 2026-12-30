@extends('layouts.app')
@section('title','Admin')
@section('content')
@php($lama=fn($form,$nama,$awal='')=>old('_form')===$form?old($nama,$awal):$awal)
<div class="wrap page">
    <h1 class="title">Admin</h1>
    <dl class="stats">@foreach(['Film'=>$stats['films'],'Jadwal'=>$stats['schedules'],'Pesanan lunas'=>$stats['bookings'],'Pelanggan'=>$stats['users']] as $nama=>$angka)<div><dt>{{ $nama }}</dt><dd class="num">{{ $angka }}</dd></div>@endforeach</dl>
    @include('partials.admin-nav')

    <section class="tab" id="jadwal">
        <details class="add" @if(old('_form')==='jadwal-baru') open @endif><summary class="btn btn-primary">Tambah jadwal</summary>
        <form class="form form-2" method="post" action="{{ route('admin.schedules.store') }}">@csrf<input type="hidden" name="_form" value="jadwal-baru">
            <label>Film<select class="field" name="film_id" required>@foreach($films->where('is_active',true) as $film)<option value="{{ $film->id }}" @selected($lama('jadwal-baru','film_id')==$film->id)>{{ $film->judul }} ({{ $film->durasi_menit }} menit)</option>@endforeach</select></label>
            <label>Studio<select class="field" name="studio_id" required>@foreach($studios->where('is_active',true) as $studio)<option value="{{ $studio->id }}" @selected($lama('jadwal-baru','studio_id')==$studio->id)>{{ $studio->bioskop }}, {{ $studio->nama }} ({{ $studio->typeLabel() }}, harga ×{{ str_replace('.',',',(string)$studio->multiplier()) }})</option>@endforeach</select></label>
            <label>Waktu tayang<input class="field" type="datetime-local" name="mulai_at" value="{{ $lama('jadwal-baru','mulai_at') }}" min="{{ now()->format('Y-m-d\TH:i') }}" required></label>
            <label>Harga dasar per kursi (Rp)<input class="field" type="number" name="harga_dasar" value="{{ $lama('jadwal-baru','harga_dasar',50000) }}" min="1000" max="10000000" required></label>
            <button class="btn btn-primary full">Simpan jadwal</button>
        </form></details>
        <form class="fill" method="post" action="{{ route('admin.schedules.fill') }}">@csrf<button class="btn">Isi jadwal 7 hari</button><p class="muted small">Mengisi hari studio yang masih kosong dengan film aktif.</p></form>
        <ul class="list">@foreach($schedules as $s)
            <li class="item {{ $s->is_active?'':'off' }}">
                <div><p class="h3">{{ $s->film->judul }}</p><p class="muted small num">{{ $s->mulai_at->translatedFormat('l, j M Y') }}, {{ $s->mulai_at->format('H:i') }}–{{ $s->selesai_at->format('H:i') }}<br>{{ $s->studio->nama }}, harga dasar @rupiah($s->harga_dasar){{ $s->pesanan?", {$s->pesanan} pesanan":'' }}{{ $s->mulai_at->isPast()?', sudah lewat':($s->is_active?'':', nonaktif') }}</p></div>
                @php($terjual=$s->is_active&&$s->mulai_at->isFuture()?$s->pesanan:0)
                <form method="post" action="{{ route('admin.schedules.toggle',$s) }}" @if($terjual) data-confirm="Nonaktifkan jadwal ini? {{ $terjual }} pesanan akan dibatalkan dan saldo pembeli dikembalikan 100%. Pembatalan ini tidak bisa diurungkan." @endif>@csrf @method('PATCH')
                    <input type="hidden" name="aktif" value="{{ $s->is_active?0:1 }}">@if($terjual)<input type="hidden" name="batalkan_pesanan" value="1">@endif
                    <button class="btn btn-sm {{ $terjual?'btn-danger':'' }}">{{ $terjual?"Batalkan {$terjual} pesanan":($s->is_active?'Nonaktifkan':'Aktifkan') }}</button></form>
                @if($s->mulai_at->isFuture())
                <details class="edit" @if(old('_form')==='jadwal-'.$s->id) open @endif><summary>Ubah jadwal</summary>
                <form class="form form-2" method="post" action="{{ route('admin.schedules.update',$s) }}">@csrf @method('PUT')<input type="hidden" name="_form" value="jadwal-{{ $s->id }}">
                    <label>Waktu tayang<input class="field" type="datetime-local" name="mulai_at" value="{{ $lama('jadwal-'.$s->id,'mulai_at',$s->mulai_at->format('Y-m-d\TH:i')) }}" required></label>
                    <label>Harga dasar per kursi (Rp)<input class="field" type="number" name="harga_dasar" value="{{ $lama('jadwal-'.$s->id,'harga_dasar',$s->harga_dasar) }}" min="1000" max="10000000" required></label>
                    <button class="btn btn-primary full">Simpan perubahan</button>
                </form></details>
                @endif
            </li>@endforeach</ul>
        {{ $schedules->links() }}
    </section>

    <section class="tab" id="film">
        <details class="add" @if(old('_form')==='film-baru') open @endif><summary class="btn btn-primary">Tambah film</summary>
        @include('partials.film-form',['kunci'=>'film-baru','film'=>null])</details>
        <ul class="list">@foreach($films as $film)
            <li class="item {{ $film->is_active?'':'off' }}">
                <div><p class="h3">{{ $film->judul }}</p><p class="muted small">{{ $film->genre }}, {{ $film->tahun?$film->tahun.', ':'' }}{{ $film->durasi_menit }} menit, {{ $film->rating }}@if(!$film->is_active), nonaktif @endif</p></div>
                <form method="post" action="{{ route('admin.films.toggle',$film) }}">@csrf @method('PATCH')<button class="btn btn-sm">{{ $film->is_active?'Nonaktifkan':'Aktifkan' }}</button></form>
                <details class="edit" @if(old('_form')==='film-'.$film->id) open @endif><summary>Ubah film</summary>@include('partials.film-form',['kunci'=>'film-'.$film->id])</details>
            </li>@endforeach</ul>
    </section>

    <section class="tab" id="studio">
        <details class="add" @if(old('_form')==='studio-baru') open @endif><summary class="btn btn-primary">Tambah studio</summary>
        <form class="form form-2" method="post" action="{{ route('admin.studios.store') }}">@csrf<input type="hidden" name="_form" value="studio-baru">
            <label>Nama bioskop<input class="field" name="bioskop" value="{{ $lama('studio-baru','bioskop') }}" required maxlength="255"></label>
            <label>Nama studio<input class="field" name="nama" value="{{ $lama('studio-baru','nama') }}" required maxlength="255"></label>
            <label class="full">Tipe<select class="field" name="tipe">@foreach(['REGULAR'=>'Regular (harga ×1)','PREMIERE'=>'Premiere (harga ×1,5)','IMAX'=>'IMAX (harga ×2)'] as $nilai=>$teks)<option value="{{ $nilai }}" @selected($lama('studio-baru','tipe')===$nilai)>{{ $teks }}</option>@endforeach</select></label>
            <label>Jumlah baris (1–20)<input class="field" type="number" name="baris" min="1" max="20" value="{{ $lama('studio-baru','baris',6) }}" required></label>
            <label>Kursi per baris (1–30)<input class="field" type="number" name="kolom" min="1" max="30" value="{{ $lama('studio-baru','kolom',8) }}" required></label>
            <button class="btn btn-primary full">Buat studio dan kursinya</button>
        </form></details>
        <ul class="list">@foreach($studios as $s)
            <li class="item {{ $s->is_active?'':'off' }}">
                <div><p class="h3">{{ $s->nama }}</p><p class="muted small">{{ $s->bioskop }}{{ $s->typeSuffix() }}, {{ $s->baris*$s->kolom }} kursi{{ $s->is_active?"":", nonaktif" }}</p></div>
                <form method="post" action="{{ route('admin.studios.toggle',$s) }}" class="actions-row"><a class="btn btn-sm" href="{{ route('admin.studios.seats',$s) }}">Atur kursi</a>@csrf @method('PATCH')<button class="btn btn-sm">{{ $s->is_active?'Nonaktifkan':'Aktifkan' }}</button></form>
            </li>@endforeach</ul>
    </section>
</div>
@endsection
