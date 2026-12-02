@extends('layouts.app')

@section('title', 'Daftar Akun — Sistem Event Kampus')

@section('content')
<section class="auth-shell py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="auth-card p-4 p-sm-5">
                    <div class="text-center mb-4">
                        <div class="brand-logo-icon mx-auto mb-3" style="width: 52px; height: 52px; border-radius: 15px; font-size: 1.45rem;">
                            <i class="bi bi-person-plus-fill"></i>
                        </div>
                        <h1 class="h4 fw-bold mb-1 text-dark">Buat Akun Baru</h1>
                        <p class="text-muted small mb-0">Daftar sebagai Mahasiswa atau Panitia BEM/Fakultas</p>
                    </div>

                    <div id="registerAlert" class="alert alert-danger d-none small rounded-3"></div>

                    <form id="registerForm" novalidate>
                        <div class="mb-3">
                            <label for="role" class="form-label fw-semibold small text-secondary">Peran Akun</label>
                            <select id="role" class="form-select" required>
                                <option value="mahasiswa" selected>Mahasiswa</option>
                                <option value="panitia">Panitia BEM / Himpunan / Fakultas</option>
                            </select>
                            <div class="invalid-feedback" data-error-for="role"></div>
                        </div>

                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold small text-secondary">Nama Lengkap</label>
                            <input type="text" id="name" class="form-control" placeholder="Contoh: Budi Santoso" minlength="3" maxlength="100" pattern="[A-Za-z\s.']+" required>
                            <div class="invalid-feedback" data-error-for="name"></div>
                        </div>

                        <!-- Field Khusus Panitia -->
                        <div id="panitiaFields" class="d-none">
                            <div class="mb-3">
                                <label for="organization_name" class="form-label fw-semibold small text-secondary">Nama Organisasi / Himpunan / Fakultas</label>
                                <input type="text" id="organization_name" class="form-control" placeholder="BEM Fakultas Teknik / Himpunan Sistem Informasi" minlength="3" maxlength="255">
                                <div class="invalid-feedback" data-error-for="organization_name"></div>
                            </div>
                        </div>

                        <!-- Field Khusus Mahasiswa -->
                        <div id="mahasiswaFields">
                            <div class="mb-3">
                                <label for="university" class="form-label fw-semibold small text-secondary">Asal Universitas</label>
                                <input type="text" id="university" class="form-control" placeholder="Contoh: Universitas Indonesia" minlength="4" maxlength="255" required>
                                <div class="invalid-feedback" data-error-for="university"></div>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label for="nim" class="form-label fw-semibold small text-secondary">NIM</label>
                                    <input type="text" id="nim" class="form-control" inputmode="numeric" placeholder="20261234" minlength="6" maxlength="15" pattern="[0-9]{6,15}" required>
                                    <div class="invalid-feedback" data-error-for="nim"></div>
                                </div>
                                <div class="col-sm-6">
                                    <label for="phone" class="form-label fw-semibold small text-secondary">Nomor HP</label>
                                    <input type="tel" id="phone" class="form-control" inputmode="tel" placeholder="081234567890" minlength="10" maxlength="15" pattern="(08|\+628|628)[0-9]{8,12}" required>
                                    <div class="invalid-feedback" data-error-for="phone"></div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold small text-secondary">Email</label>
                            <input type="email" id="email" class="form-control" placeholder="nama@gmail.com" maxlength="255" required>
                            <div class="invalid-feedback" data-error-for="email"></div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold small text-secondary">Kata Sandi</label>
                            <input type="password" id="password" class="form-control" placeholder="Minimal 8 karakter (huruf besar, kecil & angka)" minlength="8" required>
                            <div class="invalid-feedback" data-error-for="password"></div>
                            <div class="bg-light border rounded-3 p-2 mt-2 small" id="passwordStrengthChecklist">
                                <div class="d-flex flex-wrap gap-2" style="font-size: 0.78rem;">
                                    <span class="text-muted" id="pwRuleLen"><i class="bi bi-circle me-1"></i>Min. 8 karakter</span>
                                    <span class="text-muted" id="pwRuleUpper"><i class="bi bi-circle me-1"></i>Huruf besar</span>
                                    <span class="text-muted" id="pwRuleLower"><i class="bi bi-circle me-1"></i>Huruf kecil</span>
                                    <span class="text-muted" id="pwRuleNum"><i class="bi bi-circle me-1"></i>Angka</span>
                                </div>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label fw-semibold small text-secondary">Konfirmasi Kata Sandi</label>
                            <input type="password" id="password_confirmation" class="form-control" placeholder="Ulangi kata sandi" minlength="8" required>
                            <div class="invalid-feedback" data-error-for="password_confirmation"></div>
                        </div>
                        <button type="submit" id="btnRegister" class="btn btn-brand w-100 py-3">
                            Daftar Sekarang
                        </button>
                    </form>

                    <div class="text-center small text-muted mt-4">
                        Sudah punya akun?
                        <a href="{{ route('login') }}" class="fw-semibold text-primary text-decoration-none">Masuk di sini</a>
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
    const form = document.getElementById('registerForm');
    const alertBox = document.getElementById('registerAlert');
    const btnRegister = document.getElementById('btnRegister');
    const roleSelect = document.getElementById('role');
    const mahasiswaFields = document.getElementById('mahasiswaFields');
    const panitiaFields = document.getElementById('panitiaFields');

    const organizationInput = document.getElementById('organization_name');
    const universityInput = document.getElementById('university');
    const nimInput = document.getElementById('nim');
    const phoneInput = document.getElementById('phone');
    const passwordInput = document.getElementById('password');

    // Filter input NIM: angka murni
    nimInput.addEventListener('input', () => {
        nimInput.value = nimInput.value.replace(/[^0-9]/g, '').slice(0, 15);
    });

    // Filter input Nomor HP: hanya angka dan '+' opsional di awal
    phoneInput.addEventListener('input', () => {
        const hasPlus = phoneInput.value.startsWith('+');
        const digits = phoneInput.value.replace(/[^0-9]/g, '').slice(0, 14);
        phoneInput.value = (hasPlus ? '+' : '') + digits;
    });

    // Indikator kekuatan kata sandi real-time
    function updateRuleBadge(el, passed) {
        el.className = passed ? 'text-success fw-semibold' : 'text-muted';
        const icon = el.querySelector('i');
        if (icon) {
            icon.className = passed ? 'bi bi-check-circle-fill me-1' : 'bi bi-circle me-1';
        }
    }

    passwordInput.addEventListener('input', () => {
        const val = passwordInput.value;
        updateRuleBadge(document.getElementById('pwRuleLen'), val.length >= 8);
        updateRuleBadge(document.getElementById('pwRuleUpper'), /[A-Z]/.test(val));
        updateRuleBadge(document.getElementById('pwRuleLower'), /[a-z]/.test(val));
        updateRuleBadge(document.getElementById('pwRuleNum'), /[0-9]/.test(val));
    });

    function clearFieldErrors() {
        form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        form.querySelectorAll('[data-error-for]').forEach(el => {
            el.textContent = '';
        });
    }

    function showFieldErrors(errors) {
        if (!errors || typeof errors !== 'object') return;
        Object.entries(errors).forEach(([field, messages]) => {
            const input = document.getElementById(field);
            const feedback = form.querySelector(`[data-error-for="${field}"]`);
            if (input) input.classList.add('is-invalid');
            if (feedback) feedback.textContent = Array.isArray(messages) ? messages[0] : String(messages);
        });
    }

    function syncRoleFields() {
        const isPanitia = roleSelect.value === 'panitia';

        panitiaFields.classList.toggle('d-none', !isPanitia);
        mahasiswaFields.classList.toggle('d-none', isPanitia);

        organizationInput.required = isPanitia;
        universityInput.required = !isPanitia;
        nimInput.required = !isPanitia;
        phoneInput.required = !isPanitia;
        clearFieldErrors();
    }

    roleSelect.addEventListener('change', syncRoleFields);
    syncRoleFields();

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.classList.add('d-none');
        clearFieldErrors();
        btnRegister.disabled = true;
        btnRegister.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mendaftarkan...';

        const role = roleSelect.value;
        const bodyPayload = {
            name: document.getElementById('name').value.trim(),
            email: document.getElementById('email').value.trim(),
            role,
            password: passwordInput.value,
            password_confirmation: document.getElementById('password_confirmation').value,
        };

        if (role === 'panitia') {
            bodyPayload.organization_name = organizationInput.value.trim();
        } else {
            bodyPayload.university = universityInput.value.trim();
            bodyPayload.nim = nimInput.value.trim();
            bodyPayload.phone = phoneInput.value.trim();
        }

        const { ok, payload } = await window.CampusApi.request('/api/register', {
            method: 'POST',
            body: JSON.stringify(bodyPayload),
        });

        btnRegister.disabled = false;
        btnRegister.textContent = 'Daftar Sekarang';

        if (!ok) {
            showFieldErrors(payload?.errors);
            alertBox.textContent = payload?.message || 'Registrasi gagal. Periksa kembali kolom yang ditandai.';
            alertBox.classList.remove('d-none');
            return;
        }

        window.CampusApi.setAuth(payload.data.token, payload.data.user);
        window.location.href = payload.data.user.role === 'panitia'
            ? '/panitia/dashboard'
            : '/mahasiswa/dashboard';
    });
});
</script>
@endpush
