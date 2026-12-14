@extends('layouts.app')

@section('title', '403 Akses Ditolak — CampusEvent')

@section('content')
@php
    $dashboardUrl = auth()->user()?->role?->value === 'panitia'
        ? route('panitia.dashboard')
        : route('mahasiswa.dashboard');
    $errorMessage = isset($exception) && $exception->getMessage() !== ''
        ? $exception->getMessage()
        : 'Akses ditolak. Anda tidak memiliki izin untuk mengakses halaman ini.';
@endphp

<section class="auth-shell py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card-elevated p-4 p-sm-5 text-center">
                    <div class="mono-meta fw-bold text-accent mb-2" style="font-size: 3.5rem; line-height: 1; letter-spacing: -0.04em;">
                        403
                    </div>
                    <h1 class="h4 fw-bold mb-2">Akses Ditolak</h1>
                    <p class="small mb-4 mx-auto" style="color: var(--text-secondary); max-width: 46ch; line-height: 1.65;">
                        {{ $errorMessage }}
                    </p>
                    <a href="{{ $dashboardUrl }}" id="btnErrorBackDashboard" class="btn btn-brand px-4 py-2">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const user = window.CampusApi?.getUser?.();
    const backBtn = document.getElementById('btnErrorBackDashboard');
    if (backBtn && user?.role === 'panitia') {
        backBtn.setAttribute('href', '/panitia/dashboard');
    } else if (backBtn && user?.role === 'mahasiswa') {
        backBtn.setAttribute('href', '/mahasiswa/dashboard');
    }
});
</script>
@endpush
