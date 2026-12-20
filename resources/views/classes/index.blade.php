@extends('layouts.app')
@section('title', 'Kelas kecantikan')
@section('content')
<section class="page-intro"><div class="container"><p class="eyebrow">Temukan kelas yang cocok</p><h1>Belajar jadi versi <em>terbaikmu.</em></h1><p>Praktik langsung bersama instruktur kecantikan berpengalaman.</p></div></section>
<section class="section catalog-section"><div class="container">
    <form class="catalog-toolbar" method="GET" action="{{ route('classes.index') }}">
        <label class="search-field"><span aria-hidden="true">⌕</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kelas atau topik..."></label>
        <label class="filter-select"><span class="sr-only">Kategori</span><select name="category" onchange="this.form.submit()"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>@endforeach</select></label>
        <button class="button button-dark" type="submit">Cari kelas</button>
    </form>
    <div class="catalog-result"><span>{{ $classes->total() }} kelas tersedia</span>@if (request()->filled('category') || request()->filled('q'))<a href="{{ route('classes.index') }}">Hapus filter ×</a>@endif</div>
    <div class="class-grid">
        @forelse ($classes as $class)
            @include('partials.class-card', ['class' => $class])
        @empty
            <div class="empty-panel"><h2>Belum ada kelas yang cocok</h2><p>Coba kata kunci atau kategori lain.</p><a class="text-link" href="{{ route('classes.index') }}">Tampilkan semua kelas →</a></div>
        @endforelse
    </div>
    <div class="pagination-wrap">{{ $classes->links() }}</div>
</div></section>
@endsection