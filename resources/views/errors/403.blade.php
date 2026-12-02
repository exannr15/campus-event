@extends('layouts.app')

@section('title', '403 — Akses Ditolak')

@section('content')
<section class="auth-shell py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5 text-center">
                <div class="auth-card p-5">
                    <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center" style="width: 64px; height: 64px; border-radius: 18px; font-size: 1.8rem; background: rgba(239, 68, 68, 0.12); color: #ef4444;">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <div class="display-3 fw-extrabold text-danger font-display mb-2" style="font-weight: 800;">403</div>
                    <h1 class="h4 fw-bold text-dark mb-2">Akses Ditolak</h1>
                    <p class="text-muted small mb-4">
                        Anda tidak memiliki izin untuk mengakses halaman atau sumber daya ini.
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
