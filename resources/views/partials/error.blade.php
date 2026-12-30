@extends('layouts.app')
@section('title',$judul)
@section('content')<div class="wrap page"><div class="empty"><h1 class="title">{{ $judul }}</h1><p class="lead muted">{{ $pesan }}</p><a class="btn btn-primary" href="{{ route('films.index') }}">Lihat film yang tayang</a></div></div>@endsection
