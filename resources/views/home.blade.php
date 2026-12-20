@extends('layouts.app')
@section('title', 'Kelas kecantikan online')
@section('content')
<section class="hero">
    <img class="hero-photo" src="https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9?auto=format&fit=crop&w=2200&q=90" alt="Sesi belajar makeup dan kecantikan" fetchpriority="high">
    <div class="hero-shade"></div>
    <div class="container hero-content">
        <p class="eyebrow eyebrow-light"><span></span> Belajar · Rawat · Bersinar</p>
        <h1>BeautyClass</h1>
        <p class="hero-copy">Ruang belajar kecantikan untuk versi terbaik dirimu. Mulai dari langkah pertama, belajar langsung dari ahlinya.</p>
        <div class="hero-actions"><a class="button button-light" href="{{ route('classes.index') }}">Jelajahi kelas <span>↗</span></a><a class="hero-secondary" href="{{ route('about') }}">Kenali BeautyClass <span>→</span></a></div>
        <div class="hero-note"><span class="hero-note-line"></span><span>Belajar dengan ahli kecantikan pilihan</span></div>
    </div>
    <div class="hero-counter"><strong>01</strong><span> / 04</span></div>
</section>

<section class="section categories-section">
    <div class="container">
        <div class="section-heading"><div><p class="eyebrow">Pilih minatmu</p><h2>Mulai dari yang kamu suka</h2></div><a class="text-link" href="{{ route('classes.index') }}">Semua kelas <span>↗</span></a></div>
        <div class="category-grid">
            @php($categoryImages = ['makeup' => 'photo-1522335789203-aabd1fc54bc9', 'skincare' => 'photo-1608248543803-ba4f8c70ae0b', 'facial' => 'photo-1570172619644-dfd03ed5d881', 'nail-art' => 'photo-1604654894610-df63bc536371'])
            @foreach ($categories as $category)
                <a class="category-item" href="{{ route('classes.index', ['category' => $category->slug]) }}">
                    <span class="category-thumb"><img src="https://images.unsplash.com/{{ $categoryImages[$category->slug] ?? 'photo-1487412947147-5cebf100ffc2' }}?auto=format&fit=crop&w=260&q=80" alt="" loading="lazy"></span>
                    <span class="category-copy"><strong>{{ $category->name }}</strong><small>{{ $category->classes_count }} kelas</small></span><span class="category-arrow">↗</span>
                </a>
            @endforeach
            @if ($categories->isEmpty())
                <p class="empty-state">Kelas baru sedang disiapkan.</p>
            @endif
        </div>
    </div>
</section>

<section class="section featured-section">
    <div class="container">
        <div class="section-heading"><div><p class="eyebrow">Belajar sesuatu yang baru</p><h2>Kelas pilihan minggu ini</h2></div><a class="text-link" href="{{ route('classes.index') }}">Lihat semua kelas <span>↗</span></a></div>
        <div class="class-grid">
            @forelse ($classes as $class)
                @include('partials.class-card', ['class' => $class])
            @empty
                <p class="empty-state">Kelas sedang disiapkan. Kembali lagi sebentar ya.</p>
            @endforelse
        </div>
    </div>
</section>

<section class="quote-band"><div class="container quote-inner"><span class="quote-mark">“</span><p>Kecantikan bukan tentang menjadi orang lain. Ini tentang mengenal diri sendiri dengan lebih baik.</p><span class="quote-credit">Ruang belajar BeautyClass</span></div></section>
<section class="section cta-section"><div class="container cta-inner"><div><p class="eyebrow">Langkah kecil, hasil nyata</p><h2>Siap mulai perjalanan kecantikanmu?</h2></div><a class="button button-dark" href="{{ route('register') }}">Buat akun gratis <span>↗</span></a></div></section>
@endsection