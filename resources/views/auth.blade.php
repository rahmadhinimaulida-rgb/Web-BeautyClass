@extends('layouts.app')
@section('title', $mode === 'login' ? 'Login' : 'Daftar akun')
@section('content')
<section class="auth-page"><div class="auth-photo"><img src="https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=1200&q=85" alt="Perawatan kecantikan"></div><div class="auth-panel"><div class="auth-form-wrap"><p class="eyebrow">{{ $mode === 'login' ? 'Senang melihatmu lagi' : 'Mulai perjalananmu' }}</p><h1>{{ $mode === 'login' ? 'Selamat datang kembali.' : 'Buat ruang untuk dirimu.' }}</h1><p class="auth-subtitle">{{ $mode === 'login' ? 'Masuk dan lanjutkan kelas kecantikanmu.' : 'Daftar gratis untuk menemukan kelas yang kamu suka.' }}</p>
    <form method="POST" action="{{ $mode === 'login' ? route('login.store') : route('register.store') }}" class="stack-form">
        @csrf
        @if ($mode === 'register')<label>Nama lengkap<input type="text" name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="255"></label>@endif
        <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255"></label>
        <label>Kata sandi<input type="password" name="password" autocomplete="{{ $mode === 'login' ? 'current-password' : 'new-password' }}" required minlength="8"></label>
        @if ($mode === 'register')<label>Ulangi kata sandi<input type="password" name="password_confirmation" autocomplete="new-password" required minlength="8"></label>@endif
        @if ($mode === 'login')<label class="remember-row"><input type="checkbox" name="remember" value="1"> Ingat saya</label>@endif
        <button class="button button-dark button-wide" type="submit">{{ $mode === 'login' ? 'Masuk ke akun' : 'Buat akun' }} <span>↗</span></button>
    </form>
    <p class="auth-switch">{{ $mode === 'login' ? 'Belum punya akun?' : 'Sudah punya akun?' }} <a href="{{ $mode === 'login' ? route('register') : route('login') }}">{{ $mode === 'login' ? 'Daftar sekarang' : 'Login' }}</a></p>
    @if ($mode === 'login' && app()->environment(['local', 'testing']))
        <div class="panel-block demo-accounts">
            <p class="eyebrow">Akun demo · lokal saja</p>
            <p><strong>Peserta</strong><br>Email: <code>peserta@beautyclass.test</code><br>Password: <code>password</code></p>
            <p><strong>Admin</strong><br>Email: <code>admin@beautyclass.test</code><br>Password: <code>password</code></p>
        </div>
    @endif
</div></div></section>
@endsection