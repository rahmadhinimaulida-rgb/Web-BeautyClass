<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'BeautyClass') · BeautyClass</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/beauty.css') }}">
    @stack('head')
</head>
<body>
    <header class="site-header">
        <div class="container nav-wrap">
            <a class="brand" href="{{ route('home') }}"><span class="brand-mark">b.</span><span>beauty<span class="brand-light">class</span></span></a>
            <button class="menu-toggle" type="button" aria-label="Buka navigasi" onclick="document.body.classList.toggle('nav-open')"><span></span><span></span></button>
            <nav class="main-nav" aria-label="Navigasi utama">
                <a class="{{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
                <a class="{{ request()->routeIs('classes.*') ? 'active' : '' }}" href="{{ route('classes.index') }}">Kelas</a>
                <a class="{{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">Tentang Kami</a>
                @auth
                    <a href="{{ route('dashboard') }}">Dashboard</a>
                    <form method="POST" action="{{ route('logout') }}" class="nav-logout">@csrf<button class="nav-login" type="submit">Keluar</button></form>
                @else
                    <a class="nav-login" href="{{ route('login') }}">Login <span aria-hidden="true">↗</span></a>
                @endauth
            </nav>
        </div>
    </header>
    @if (session('success'))
        <div class="container"><div class="flash-success" role="status">{{ session('success') }}</div></div>
    @endif
    @if ($errors->any())
        <div class="container"><div class="flash-error" role="alert">{{ $errors->first() }}</div></div>
    @endif
    <main>@yield('content')</main>
    <footer class="site-footer">
        <div class="container footer-inner"><a class="brand" href="{{ route('home') }}"><span class="brand-mark">b.</span><span>beauty<span class="brand-light">class</span></span></a><p>Belajar merawat diri, tumbuh dengan percaya diri.</p><span>© {{ date('Y') }} BeautyClass</span></div>
    </footer>
    @stack('scripts')
</body>
</html>