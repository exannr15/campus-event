@extends('layouts.app')

@section('title', '404 — Halaman Tidak Ditemukan')

@section('content')
<section class="auth-shell py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5 text-center">
                <div class="auth-card p-5">
                    <div class="brand-logo-icon mx-auto mb-3" style="width: 64px; height: 64px; border-radius: 18px; font-size: 1.8rem;">
                        <i class="bi bi-compass"></i>
                    </div>
                    <div class="display-3 fw-extrabold text-primary font-display mb-2" style="font-weight: 800;">404</div>
                    <h1 class="h4 fw-bold text-dark mb-2">Halaman Tidak Ditemukan</h1>
                    <p class="text-muted small mb-4">
                        Maaf, halaman yang Anda cari tidak tersedia atau telah dipindahkan.
                    </p>
                    <a href="{{ url('/') }}" class="btn btn-brand px-4 py-2">
                        <i class="bi bi-house-door me-2"></i>Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
