@extends('layouts.app')
@section('title', 'Pembayaran '.$courseClass->title)
@section('content')
<section class="page-intro"><div class="container"><a class="back-link" href="{{ route('classes.show', $courseClass) }}">← Kembali ke kelas</a><p class="eyebrow">Satu langkah lagi</p><h1>Selesaikan pembayaran kelasmu.</h1><p>{{ $courseClass->title }} · Rp {{ number_format($courseClass->price, 0, ',', '.') }}</p></div></section>
<section class="section material-section"><div class="container material-content">
    @if ($bankName && $bankAccount && $bankHolder)
        <div class="panel-block">
            <p class="eyebrow">Transfer sesuai detail berikut</p>
            <h2>{{ $bankName }}</h2>
            <p><strong>Nomor rekening:</strong> {{ $bankAccount }}</p>
            <p><strong>Nama pemilik:</strong> {{ $bankHolder }}</p>
            <p><strong>Jumlah transfer:</strong> Rp {{ number_format($courseClass->price, 0, ',', '.') }}</p>
        </div>
    @else
        <div class="flash-error" role="alert">Informasi rekening belum diatur. Hubungi admin untuk mendapatkan detail transfer sebelum membayar.</div>
    @endif

    <div class="panel-block">
        <p class="eyebrow">Verifikasi pembayaran</p>
        <h2>{{ $registration->payment_proof_path ? 'Bukti transfer sedang diperiksa' : 'Unggah bukti transfer' }}</h2>
        @if ($registration->payment_proof_path)
            <p class="body-copy">Bukti transfer sudah diterima dan menunggu verifikasi admin. Kamu dapat mengunggah ulang jika perlu mengoreksi bukti.</p>
        @else
            <p class="body-copy">Pendaftaranmu belum dikonfirmasi. Kelas dan materinya akan terbuka setelah admin memverifikasi pembayaran.</p>
        @endif
        <form class="stack-form" method="POST" enctype="multipart/form-data" action="{{ route('payments.proof.store', $courseClass) }}">
            @csrf
            <label>Bukti transfer (JPG, PNG, atau PDF; maks. 10 MB)
                <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" required>
            </label>
            @error('proof')<p class="flash-error" role="alert">{{ $message }}</p>@enderror
            <button class="button button-dark button-wide" type="submit">{{ $registration->payment_proof_path ? 'Ganti bukti transfer' : 'Kirim bukti transfer' }} <span>↗</span></button>
        </form>
    </div>
</div></section>
@endsection
