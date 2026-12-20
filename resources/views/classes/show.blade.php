@extends('layouts.app')
@section('title', $courseClass->title)
@section('content')
<section class="detail-hero"><div class="container detail-grid">
    <div class="detail-copy"><a class="back-link" href="{{ route('classes.index') }}">← Kembali ke kelas</a><p class="eyebrow">{{ $courseClass->category?->name ?? 'BeautyClass' }} · {{ $courseClass->level }}</p><h1>{{ $courseClass->title }}</h1><p class="detail-lead">{{ $courseClass->description }}</p>
        <div class="detail-instructor"><span class="avatar">{{ mb_substr($courseClass->instructor?->user?->name ?? 'B', 0, 1) }}</span><span><small>Dipandu oleh</small><strong>{{ $courseClass->instructor?->user?->name ?? 'BeautyClass Studio' }}</strong></span></div>
        <div class="detail-stats"><span><strong>{{ $courseClass->duration }} jam</strong><small>Durasi belajar</small></span><span><strong>{{ $courseClass->max_students }} peserta</strong><small>Kapasitas kelas</small></span></div>
    </div>
    <div class="detail-side"><img src="{{ $courseClass->image_url ?: 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=1200&q=85' }}" alt="{{ $courseClass->title }}"><div class="detail-side-body"><span class="eyebrow">Investasi kelas</span><strong class="detail-price">{{ $courseClass->price > 0 ? 'Rp '.number_format($courseClass->price, 0, ',', '.') : 'Gratis' }}</strong>
        @auth
            @if (auth()->user()->role === 'student')
                @if ($pendingPayment)<a class="button button-dark button-wide" href="{{ route('payments.show', $courseClass) }}">Lanjut pembayaran <span>→</span></a>@elseif ($registered)<a class="button button-dark button-wide" href="{{ route('dashboard') }}">Lihat kelas saya <span>→</span></a>@else<form method="POST" action="{{ route('classes.register', $courseClass) }}">@csrf<button class="button button-dark button-wide" type="submit">Daftar kelas <span>↗</span></button></form>@endif
            @else<a class="button button-dark button-wide" href="{{ route('dashboard') }}">Buka dashboard <span>→</span></a>@endif
        @else<a class="button button-dark button-wide" href="{{ route('login', ['redirect' => route('classes.show', $courseClass)]) }}">Login untuk mendaftar <span>↗</span></a>@endauth
        <p class="detail-fineprint">Belajar online · Materi bisa diakses setelah mendaftar</p></div></div>
</div></section>
<section class="section schedule-section"><div class="container detail-lower"><div><p class="eyebrow">Yang akan kamu pelajari</p><h2>Susunan kelas</h2><p class="body-copy">Ikuti sesi belajar terarah, dapatkan materi dari instruktur, dan praktikkan teknik baru dengan ritmemu sendiri.</p></div><div class="schedule-list">@forelse ($courseClass->schedules as $schedule)<div class="schedule-item"><span class="schedule-date">{{ $schedule->starts_at->format('d') }}<small>{{ $schedule->starts_at->translatedFormat('M') }}</small></span><div><strong>{{ $schedule->starts_at->translatedFormat('l, d F Y') }}</strong><span>{{ $schedule->starts_at->format('H:i') }}–{{ $schedule->ends_at->format('H:i') }} · {{ $schedule->location }}</span></div></div>@empty<div class="schedule-item"><span class="schedule-date">BC</span><div><strong>Jadwal segera diumumkan</strong><span>Detail jadwal akan tersedia di dashboard peserta.</span></div></div>@endforelse</div></div></section>
@endsection