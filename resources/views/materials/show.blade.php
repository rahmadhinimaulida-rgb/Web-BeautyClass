@extends('layouts.app')
@section('title', $material->title)
@section('content')
<section class="page-intro"><div class="container"><a class="back-link" href="{{ route('dashboard') }}">← Kembali ke dashboard</a><p class="eyebrow">{{ $material->courseClass->title }}</p><h1>{{ $material->title }}</h1></div></section>
<section class="section material-section"><div class="container material-content">@if ($material->body)<div class="prose">{!! nl2br(e($material->body)) !!}</div>@endif @if ($material->file_path)<a class="button button-dark" href="{{ route('materials.download', $material) }}">Unduh lampiran <span>↓</span></a>@endif @if ($material->content_url)<a class="button button-dark" href="{{ $material->content_url }}" target="_blank" rel="noopener">Buka tautan materi <span>↗</span></a>@endif @if (!$material->body && !$material->content_url && !$material->file_path)<p>Materi ini belum memiliki konten.</p>@endif</div></section>
@endsection