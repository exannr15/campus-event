@extends('layouts.app')

@section('title', 'Masuk — Sistem Event Kampus')

@section('content')
<section class="auth-shell py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="auth-card p-4 p-sm-5">
                    <div class="text-center mb-4">
                        <div class="brand-logo-icon mx-auto mb-3" style="width: 52px; height: 52px; border-radius: 15px; font-size: 1.45rem;">
                            <i class="bi bi-ticket-perforated-fill"></i>
                        </div>
                        <h1 class="h4 fw-bold mb-1 text-dark">Masuk ke CampusEvent</h1>
                        <p class="text-muted small mb-0">Masuk dengan email pribadi dan kata sandi Anda</p>
                    </div>

                    <div id="loginAlert" class="alert alert-danger d-none small rounded-3" role="alert"></div>

                    <form id="loginForm" novalidate>
                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold small text-secondary">Email Pribadi</label>
                            <input type="email" id="email" class="form-control" placeholder="nama@gmail.com" required>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label fw-semibold small text-secondary">Kata Sandi</label>
                            <input type="password" id="password" class="form-control" placeholder="••••••••" required>
                        </div>
                        <button type="submit" id="btnSubmit" class="btn btn-brand w-100 py-3">
                            Masuk
                        </button>
                    </form>

                    <div class="position-relative text-center my-4">
                        <hr class="text-muted opacity-25">
                        <span class="position-absolute top-50 start-50 translate-middle bg-white px-3 small fw-semibold text-muted">
                            Masuk Cepat dengan Akun Demo
                        </span>
                    </div>

                    <div class="d-grid gap-2 mb-4">
                        <button type="button" class="btn btn-outline-dark btn-sm py-2 rounded-3 fw-semibold btn-lift" id="btnDemoPanitia">
                            <i class="bi bi-shield-lock me-2"></i>Masuk sebagai Panitia (panitia@gmail.com)
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm py-2 rounded-3 fw-semibold btn-lift" id="btnDemoMahasiswa">
                            <i class="bi bi-mortarboard me-2"></i>Masuk sebagai Mahasiswa 1 (mahasiswa1@gmail.com)
                        </button>
                    </div>

                    <div class="text-center small text-muted">
                        Belum punya akun?
                        <a href="{{ route('register') }}" class="fw-semibold text-primary text-decoration-none">Daftar di sini</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const existingToken = window.CampusApi.getToken();
    const existingUser = window.CampusApi.getUser();
    if (existingToken && existingUser) {
        window.location.href = existingUser.role === 'panitia' ? '/panitia/dashboard' : '/mahasiswa/dashboard';
        return;
    }

    const form = document.getElementById('loginForm');
    const alertBox = document.getElementById('loginAlert');
    const btnSubmit = document.getElementById('btnSubmit');
    const passwordInput = document.getElementById('password');
    const btnDemoPanitia = document.getElementById('btnDemoPanitia');
    const btnDemoMahasiswa = document.getElementById('btnDemoMahasiswa');
    let lockoutTimer = null;

    function setFormLocked(locked) {
        btnSubmit.disabled = locked;
        passwordInput.disabled = locked;
        btnDemoPanitia.disabled = locked;
        btnDemoMahasiswa.disabled = locked;
    }

    function startLockoutCountdown(seconds) {
        if (lockoutTimer) {
            clearInterval(lockoutTimer);
        }

        let remaining = Math.max(1, parseInt(seconds, 10) || 60);
        setFormLocked(true);

        const renderLockout = () => {
            alertBox.className = 'alert alert-danger small rounded-3 d-flex align-items-start gap-2';
            alertBox.innerHTML = `
                <i class="bi bi-shield-lock-fill fs-5 flex-shrink-0"></i>
                <div>
                    <div class="fw-bold">Keamanan: Akun Terkunci Sementara</div>
                    <div>Terkunci sementara: coba lagi dalam <strong>${remaining} detik</strong>.</div>
                </div>
            `;
            btnSubmit.innerHTML = `<i class="bi bi-lock-fill me-2"></i>Terkunci (${remaining} dtk)`;
        };

        renderLockout();

        lockoutTimer = setInterval(() => {
            remaining -= 1;

            if (remaining <= 0) {
                clearInterval(lockoutTimer);
                lockoutTimer = null;
                setFormLocked(false);
                btnSubmit.textContent = 'Masuk';
                alertBox.className = 'alert alert-info small rounded-3';
                alertBox.innerHTML = '<i class="bi bi-unlock-fill me-1"></i>Masa tunggu selesai. Anda dapat mencoba masuk kembali.';
                return;
            }

            renderLockout();
        }, 1000);
    }

    async function performLogin(email, password) {
        if (lockoutTimer) return;

        alertBox.classList.add('d-none');
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';

        const { ok, status, payload } = await window.CampusApi.request('/api/login', {
            method: 'POST',
            body: JSON.stringify({ email, password }),
        });

        if (status === 429) {
            startLockoutCountdown(payload?.retry_after ?? 60);
            return;
        }

        btnSubmit.disabled = false;
        btnSubmit.textContent = 'Masuk';

        if (!ok) {
            const msg = payload?.message || 'Gagal masuk. Periksa kembali email dan kata sandi Anda.';
            const remainingAttempts = payload?.remaining_attempts;

            if (status === 401 && typeof remainingAttempts === 'number') {
                const alertStyle = remainingAttempts <= 1 ? 'alert-danger' : 'alert-warning';
                alertBox.className = `alert ${alertStyle} small rounded-3 d-flex align-items-start gap-2`;
                alertBox.innerHTML = `
                    <i class="bi bi-exclamation-triangle-fill fs-5 flex-shrink-0"></i>
                    <div>
                        <div class="fw-semibold">${window.CampusApi.escapeHtml(msg)}</div>
                        <div class="mt-1 opacity-75">
                            ${remainingAttempts > 0
                                ? `Sisa kesempatan sebelum dikunci sementara: <strong>${remainingAttempts} kali</strong>.`
                                : 'Percobaan berikutnya akan mengunci akses login selama 60 detik.'}
                        </div>
                    </div>
                `;
            } else {
                alertBox.className = 'alert alert-danger small rounded-3';
                alertBox.textContent = msg;
            }

            return;
        }

        window.CampusApi.setAuth(payload.data.token, payload.data.user);
        window.location.href = payload.data.user.role === 'panitia'
            ? '/panitia/dashboard'
            : '/mahasiswa/dashboard';
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        performLogin(
            document.getElementById('email').value.trim(),
            document.getElementById('password').value,
        );
    });

    btnDemoPanitia.addEventListener('click', () => {
        document.getElementById('email').value = 'panitia@gmail.com';
        document.getElementById('password').value = 'password123';
        performLogin('panitia@gmail.com', 'password123');
    });

    btnDemoMahasiswa.addEventListener('click', () => {
        document.getElementById('email').value = 'mahasiswa1@gmail.com';
        document.getElementById('password').value = 'password123';
        performLogin('mahasiswa1@gmail.com', 'password123');
    });
});
</script>
@endpush
