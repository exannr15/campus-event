<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistem Event & E-Ticket Kampus')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-page: #f8fafc;
            --surface: #ffffff;
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --border-subtle: #e2e8f0;
            --brand-blue: #2563eb;
            --brand-indigo: #4f46e5;
            --brand-gradient: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            --accent-emerald: #10b981;
            --accent-amber: #f59e0b;
            --accent-rose: #ef4444;
            --shadow-card: 0 10px 25px -5px rgba(15, 23, 42, 0.06), 0 4px 10px -6px rgba(15, 23, 42, 0.04);
            --shadow-card-hover: 0 20px 35px -8px rgba(37, 99, 235, 0.14), 0 8px 16px -6px rgba(15, 23, 42, 0.06);
        }

        body {
            background-color: var(--bg-page);
            color: var(--text-primary);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            -webkit-font-smoothing: antialiased;
            caret-color: var(--brand-blue);
        }

        ::selection {
            background-color: rgba(37, 99, 235, 0.18);
            color: var(--text-primary);
        }

        :focus-visible {
            outline: 2px solid var(--brand-blue);
            outline-offset: 2px;
        }

        h1, h2, h3, h4, h5, h6, .font-display {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
            letter-spacing: -0.02em;
            text-wrap: balance;
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }

        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .btn-icon-action {
            min-width: 36px;
            min-height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        @media (prefers-reduced-motion: reduce) {
            .event-card,
            .kpi-card,
            .boarding-pass,
            .btn-brand,
            .btn-lift {
                transition: box-shadow 0.15s ease, border-color 0.15s ease, background-color 0.15s ease !important;
            }
            .event-card:hover,
            .kpi-card:hover,
            .boarding-pass:hover,
            .btn-brand:hover:not(:disabled),
            .btn-lift:hover:not(:disabled) {
                transform: none !important;
            }
        }

        code, .font-monospace, .ticket-code-mono {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace !important;
        }

        main {
            flex: 1;
        }

        /* Glassmorphism Sticky Navbar */
        .navbar-glass {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.85);
            padding-top: 0.7rem;
            padding-bottom: 0.7rem;
            z-index: 1030;
        }

        .brand-logo-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: var(--brand-gradient);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            box-shadow: 0 6px 14px -3px rgba(37, 99, 235, 0.45);
        }

        .navbar-brand {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--text-primary) !important;
        }

        .navbar-glass .nav-link {
            color: var(--text-secondary);
            font-weight: 500;
            font-size: 0.92rem;
            padding: 0.45rem 0.85rem !important;
            border-radius: 9px;
            transition: color 0.18s ease, background-color 0.18s ease;
        }

        .navbar-glass .nav-link:hover,
        .navbar-glass .nav-link.active {
            color: var(--brand-blue);
            background-color: rgba(37, 99, 235, 0.08);
        }

        /* Buttons & Micro-interactions */
        .btn-brand {
            background: var(--brand-gradient);
            color: #ffffff !important;
            border: 0;
            font-weight: 600;
            border-radius: 10px;
            box-shadow: 0 8px 18px -6px rgba(37, 99, 235, 0.55);
            transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
        }

        .btn-brand:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px -6px rgba(79, 70, 229, 0.55);
            filter: brightness(1.04);
        }

        .btn-brand:active:not(:disabled) {
            transform: translateY(0);
        }

        .btn-lift {
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .btn-lift:hover:not(:disabled) {
            transform: translateY(-2px);
        }

        /* Hero Mesh Gradient */
        .hero-mesh {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 12% 18%, rgba(56, 189, 248, 0.24) 0%, transparent 42%),
                radial-gradient(circle at 86% 24%, rgba(129, 140, 248, 0.34) 0%, transparent 46%),
                radial-gradient(circle at 55% 92%, rgba(37, 99, 235, 0.28) 0%, transparent 48%),
                linear-gradient(135deg, #0f172a 0%, #1e1b4b 45%, #1d4ed8 100%);
        }

        .hero-pill {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(8px);
            color: #e0f2fe;
            font-size: 0.82rem;
            font-weight: 600;
        }

        .hero-stat-card {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(10px);
            border-radius: 14px;
            padding: 1rem 1.25rem;
        }

        /* Cards */
        .card-elevated {
            background: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            box-shadow: var(--shadow-card);
        }

        .event-card {
            background: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
            transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s ease, border-color 0.22s ease;
        }

        .event-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-card-hover);
            border-color: rgba(37, 99, 235, 0.28);
        }

        .event-card-banner {
            aspect-ratio: 16 / 9;
            width: 100%;
            position: relative;
            padding: 0.9rem 1rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        .hero-search-dock {
            margin-top: -2.25rem;
            position: relative;
            z-index: 10;
            background: #ffffff;
            border: 1px solid var(--border-subtle);
            border-radius: 18px;
            padding: 1rem 1.15rem;
            box-shadow: 0 18px 38px -12px rgba(15, 23, 42, 0.14), 0 4px 12px -4px rgba(15, 23, 42, 0.06);
        }

        .ticket-tab-pill {
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.84rem;
            padding: 0.45rem 0.95rem;
        }

        .event-card-banner::after {
            content: '';
            position: absolute;
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.12);
            top: -52px;
            right: -36px;
            pointer-events: none;
        }

        .event-card-banner::before {
            content: '';
            position: absolute;
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            bottom: -42px;
            left: 18%;
            pointer-events: none;
        }

        .event-banner-1 { background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 55%, #4f46e5 100%); }
        .event-banner-2 { background: linear-gradient(135deg, #312e81 0%, #6366f1 60%, #0ea5e9 100%); }
        .event-banner-3 { background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 58%, #06b6d4 100%); }
        .event-banner-4 { background: linear-gradient(135deg, #1e1b4b 0%, #4338ca 55%, #2563eb 100%); }

        /* Semantic Badges */
        .badge-emerald {
            background-color: #10b981 !important;
            color: #ffffff !important;
        }

        .badge-emerald-soft {
            background-color: #ecfdf5 !important;
            color: #047857 !important;
            border: 1px solid #a7f3d0;
        }

        .badge-rose {
            background-color: #ef4444 !important;
            color: #ffffff !important;
        }

        .badge-amber {
            background-color: #fef3c7 !important;
            color: #b45309 !important;
            border: 1px solid #fde68a;
        }

        .badge-glass-light {
            background: rgba(255, 255, 255, 0.92);
            color: #0f172a;
            backdrop-filter: blur(6px);
        }

        /* Progress Indicators */
        .quota-progress {
            height: 7px;
            border-radius: 999px;
            background-color: #e2e8f0;
            overflow: hidden;
        }

        .quota-bar-high { background: linear-gradient(90deg, #10b981, #059669); }
        .quota-bar-mid { background: linear-gradient(90deg, #f59e0b, #d97706); }
        .quota-bar-low { background: linear-gradient(90deg, #ef4444, #dc2626); }

        /* Boarding Pass / Physical Digital Ticket */
        .boarding-pass {
            position: relative;
            background: #ffffff;
            border: 1px solid var(--border-subtle);
            border-radius: 18px;
            box-shadow: var(--shadow-card);
            overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .boarding-pass:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-card-hover);
        }

        .boarding-pass-active {
            border-left: 5px solid #2563eb;
        }

        .boarding-pass-checked {
            border-left: 5px solid #10b981;
            background: linear-gradient(180deg, #ffffff 0%, #f8fffb 100%);
        }

        .boarding-pass-stub {
            position: relative;
            background: #f8fafc;
            border-top: 2px dashed #cbd5e1;
        }

        @media (min-width: 576px) {
            .boarding-pass-stub {
                border-top: 0;
                border-left: 2px dashed #cbd5e1;
                min-width: 196px;
                max-width: 210px;
            }

            .boarding-pass-stub::before,
            .boarding-pass-stub::after {
                content: '';
                position: absolute;
                left: -12px;
                width: 22px;
                height: 22px;
                border-radius: 50%;
                background: #ffffff;
                border: 1px solid var(--border-subtle);
                z-index: 2;
            }

            .boarding-pass-stub::before {
                top: -12px;
            }

            .boarding-pass-stub::after {
                bottom: -12px;
            }
        }

        .qr-wrapper {
            background: #ffffff;
            padding: 10px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
        }

        /* Panitia KPI & Kiosk */
        .kpi-card {
            background: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            padding: 1.25rem;
            box-shadow: var(--shadow-card);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-card-hover);
        }

        .kpi-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .kiosk-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 65%, #1e3a8a 100%);
            color: #ffffff;
            border-radius: 15px 15px 0 0;
        }

        /* Auth Pages */
        .auth-shell {
            min-height: calc(100vh - 140px);
            display: flex;
            align-items: center;
            background:
                radial-gradient(circle at 15% 20%, rgba(37, 99, 235, 0.08) 0%, transparent 40%),
                radial-gradient(circle at 85% 80%, rgba(79, 70, 229, 0.09) 0%, transparent 45%),
                var(--bg-page);
        }

        .auth-card {
            background: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 20px;
            box-shadow: 0 20px 45px -12px rgba(15, 23, 42, 0.1);
        }

        .auth-card .form-control,
        .auth-card .form-select,
        .form-control-modern,
        .form-select-modern {
            padding: 0.75rem 1rem;
            border-radius: 10px;
            border-color: #cbd5e1;
            font-size: 0.94rem;
        }

        .auth-card .form-control:focus,
        .auth-card .form-select:focus,
        .form-control-modern:focus,
        .form-select-modern:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
        }

        .filter-bar {
            background: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 14px;
            padding: 0.75rem;
            box-shadow: 0 4px 14px -4px rgba(15, 23, 42, 0.05);
        }

        .table-modern thead th {
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            color: #64748b;
            font-weight: 600;
            font-size: 0.74rem;
            letter-spacing: 0.05em;
            padding-top: 0.85rem;
            padding-bottom: 0.85rem;
        }

        .table-modern tbody td {
            padding-top: 0.95rem;
            padding-bottom: 0.95rem;
            border-color: #f1f5f9;
        }

        /* Print / Save PDF E-Ticket */
        #ticketPrintArea {
            display: none;
        }

        @media print {
            body.printing-ticket {
                background: #ffffff !important;
            }
            body.printing-ticket > *:not(#ticketPrintArea) {
                display: none !important;
            }
            body.printing-ticket #ticketPrintArea {
                display: block !important;
                padding: 24px;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-glass sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
                <span class="brand-logo-icon">
                    <i class="bi bi-ticket-perforated-fill"></i>
                </span>
                <span>CampusEvent</span>
            </a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto ms-lg-3 gap-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">
                            <i class="bi bi-grid-1x2 me-1"></i>Katalog Event
                        </a>
                    </li>
                    <li class="nav-item d-none" id="navMahasiswaLink">
                        <a class="nav-link {{ request()->routeIs('mahasiswa.dashboard') ? 'active' : '' }}" href="{{ route('mahasiswa.dashboard') }}">
                            <i class="bi bi-ticket-detailed me-1"></i>Dashboard Mahasiswa
                        </a>
                    </li>
                    <li class="nav-item d-none" id="navPanitiaLink">
                        <a class="nav-link {{ request()->routeIs('panitia.dashboard') ? 'active' : '' }}" href="{{ route('panitia.dashboard') }}">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard Panitia
                        </a>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0" id="navAuthGuest">
                    <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm px-3 py-2 fw-semibold rounded-3">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-brand btn-sm px-3 py-2">Daftar Gratis</a>
                </div>
                <div class="d-none align-items-center gap-2 mt-3 mt-lg-0 dropdown" id="navAuthUser">
                    <button class="btn bg-light border rounded-pill px-3 py-1 d-flex align-items-center gap-2 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle text-primary fs-5"></i>
                        <div class="small lh-sm text-start">
                            <div class="fw-semibold text-dark" id="navUserName">-</div>
                            <span class="badge bg-primary-subtle text-primary text-uppercase" style="font-size: 0.65rem;" id="navUserRole">-</span>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow rounded-4 mt-2 p-2">
                        <li>
                            <button type="button" class="dropdown-item rounded-3 py-2 fw-medium" id="btnOpenProfile">
                                <i class="bi bi-person-gear me-2 text-primary"></i>Profil Saya
                            </button>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <button type="button" class="dropdown-item rounded-3 py-2 fw-medium text-danger" id="btnLogout">
                                <i class="bi bi-box-arrow-right me-2"></i>Keluar
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <main>
        @yield('content')
    </main>

    <footer class="bg-white border-top py-4 mt-5">
        <div class="container text-center small text-muted">
            <span class="fw-bold text-dark font-display">CampusEvent</span>
            <span class="ms-1">&copy; {{ date('Y') }} Sistem Event &amp; E-Ticket Kampus</span>
        </div>
    </footer>

    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index: 1090;"></div>

    <!-- Modal Profil Saya & Ubah Kata Sandi -->
    <div class="modal fade" id="profileModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
                <div class="modal-header border-bottom bg-light">
                    <h5 class="modal-title fw-bold font-display"><i class="bi bi-person-badge text-primary me-2"></i>Profil Saya</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <ul class="nav nav-pills nav-fill mb-4 bg-light p-1 rounded-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active rounded-3 fw-semibold small" data-bs-toggle="pill" data-bs-target="#tabProfileData" type="button">Data Profil</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-3 fw-semibold small" data-bs-toggle="pill" data-bs-target="#tabProfilePassword" type="button">Ubah Kata Sandi</button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Tab Data Profil -->
                        <div class="tab-pane fade show active" id="tabProfileData">
                            <div id="profileAlert" class="alert d-none small rounded-3"></div>
                            <form id="profileForm" novalidate>
                                <div class="mb-3">
                                    <label for="profName" class="form-label small fw-semibold text-secondary">Nama Lengkap</label>
                                    <input type="text" id="profName" class="form-control form-control-modern" minlength="3" maxlength="100" required>
                                </div>
                                <div class="mb-3">
                                    <label for="profEmail" class="form-label small fw-semibold text-secondary">Email</label>
                                    <input type="email" id="profEmail" class="form-control form-control-modern bg-light" disabled>
                                </div>
                                <div id="profPanitiaFields" class="d-none mb-3">
                                    <label for="profOrganization" class="form-label small fw-semibold text-secondary">Nama Organisasi / Himpunan / Fakultas</label>
                                    <input type="text" id="profOrganization" class="form-control form-control-modern" minlength="3" maxlength="255">
                                </div>
                                <div id="profMahasiswaFields" class="d-none">
                                    <div class="mb-3">
                                        <label for="profUniversity" class="form-label small fw-semibold text-secondary">Asal Universitas</label>
                                        <input type="text" id="profUniversity" class="form-control form-control-modern" minlength="4" maxlength="255">
                                    </div>
                                    <div class="mb-3">
                                        <label for="profPhone" class="form-label small fw-semibold text-secondary">Nomor HP</label>
                                        <input type="tel" id="profPhone" class="form-control form-control-modern" minlength="10" maxlength="15">
                                    </div>
                                </div>
                                <button type="submit" id="btnSaveProfile" class="btn btn-brand w-100 py-2">Simpan Perubahan</button>
                            </form>
                        </div>

                        <!-- Tab Ubah Kata Sandi -->
                        <div class="tab-pane fade" id="tabProfilePassword">
                            <div id="passwordAlert" class="alert d-none small rounded-3"></div>
                            <form id="passwordForm" novalidate>
                                <div class="mb-3">
                                    <label for="profCurrentPassword" class="form-label small fw-semibold text-secondary">Kata Sandi Saat Ini</label>
                                    <input type="password" id="profCurrentPassword" class="form-control form-control-modern" required>
                                </div>
                                <div class="mb-3">
                                    <label for="profNewPassword" class="form-label small fw-semibold text-secondary">Kata Sandi Baru</label>
                                    <input type="password" id="profNewPassword" class="form-control form-control-modern" placeholder="Min. 8 karakter (huruf besar, kecil & angka)" minlength="8" required>
                                </div>
                                <div class="mb-4">
                                    <label for="profConfirmPassword" class="form-label small fw-semibold text-secondary">Konfirmasi Kata Sandi Baru</label>
                                    <input type="password" id="profConfirmPassword" class="form-control form-control-modern" minlength="8" required>
                                </div>
                                <button type="submit" id="btnSavePassword" class="btn btn-brand w-100 py-2">Perbarui Kata Sandi</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Printable E-Ticket Container (only visible during @media print) -->
    <div id="ticketPrintArea"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.CampusApi = {
            TOKEN_KEY: 'campus_event_token',
            USER_KEY: 'campus_event_user',

            getToken() {
                return localStorage.getItem(this.TOKEN_KEY);
            },

            getUser() {
                try {
                    const raw = localStorage.getItem(this.USER_KEY);
                    return raw ? JSON.parse(raw) : null;
                } catch {
                    return null;
                }
            },

            setAuth(token, user) {
                localStorage.setItem(this.TOKEN_KEY, token);
                localStorage.setItem(this.USER_KEY, JSON.stringify(user));
                this.syncNavbar();
            },

            clearAuth() {
                localStorage.removeItem(this.TOKEN_KEY);
                localStorage.removeItem(this.USER_KEY);
                this.syncNavbar();
            },

            async request(path, options = {}) {
                const isFormData = options.body instanceof FormData;
                const headers = {
                    'Accept': 'application/json',
                    ...((options.body && !isFormData) ? { 'Content-Type': 'application/json' } : {}),
                    ...(options.headers || {}),
                };

                const token = this.getToken();
                if (token) {
                    headers['Authorization'] = `Bearer ${token}`;
                }

                const response = await fetch(path, { ...options, headers });
                let payload = null;
                try {
                    payload = await response.json();
                } catch {
                    payload = { status: 'error', message: 'Respons server tidak valid.' };
                }

                if (response.status === 401 && token && !path.endsWith('/api/login')) {
                    this.clearAuth();
                }

                return { ok: response.ok, status: response.status, payload };
            },

            async download(path, fallbackFilename = 'unduhan.csv') {
                const headers = { 'Accept': 'text/csv' };
                const token = this.getToken();

                if (token) {
                    headers['Authorization'] = `Bearer ${token}`;
                }

                const response = await fetch(path, { headers });

                if (!response.ok) {
                    let payload = null;
                    try {
                        payload = await response.json();
                    } catch {
                        payload = { status: 'error', message: 'Gagal mengunduh berkas.' };
                    }

                    return { ok: false, status: response.status, payload };
                }

                const disposition = response.headers.get('Content-Disposition') || '';
                const match = disposition.match(/filename="?([^";]+)"?/i);
                const filename = match ? match[1] : fallbackFilename;
                const blob = await response.blob();
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                link.remove();
                URL.revokeObjectURL(url);

                return { ok: true, status: response.status, payload: null };
            },

            async requireRole(expectedRole) {
                const token = this.getToken();
                if (!token) {
                    window.location.href = '/login';
                    return null;
                }

                const { ok, payload } = await this.request('/api/me');
                if (!ok || !payload?.data) {
                    this.clearAuth();
                    window.location.href = '/login';
                    return null;
                }

                const user = payload.data;
                localStorage.setItem(this.USER_KEY, JSON.stringify(user));
                this.syncNavbar();

                if (user.role !== expectedRole) {
                    window.location.href = user.role === 'panitia'
                        ? '/panitia/dashboard'
                        : '/mahasiswa/dashboard';
                    return null;
                }

                return user;
            },

            syncNavbar() {
                const user = this.getUser();
                const token = this.getToken();
                const guestEl = document.getElementById('navAuthGuest');
                const userEl = document.getElementById('navAuthUser');
                const mhsLink = document.getElementById('navMahasiswaLink');
                const pntLink = document.getElementById('navPanitiaLink');

                if (token && user) {
                    guestEl?.classList.add('d-none');
                    userEl?.classList.remove('d-none');
                    userEl?.classList.add('d-flex');
                    document.getElementById('navUserName').textContent = user.name;
                    document.getElementById('navUserRole').textContent = user.role;
                    mhsLink?.classList.toggle('d-none', user.role !== 'mahasiswa');
                    pntLink?.classList.toggle('d-none', user.role !== 'panitia');
                } else {
                    guestEl?.classList.remove('d-none');
                    userEl?.classList.add('d-none');
                    userEl?.classList.remove('d-flex');
                    mhsLink?.classList.add('d-none');
                    pntLink?.classList.add('d-none');
                }
            },

            formatDate(isoString) {
                if (!isoString) return '-';
                return new Date(isoString).toLocaleString('id-ID', {
                    dateStyle: 'medium',
                    timeStyle: 'short',
                });
            },

            formatRupiah(value) {
                return 'Rp ' + (Number(value) || 0).toLocaleString('id-ID');
            },

            ticketPriceBadge(price) {
                const nominal = Number(price) || 0;
                return nominal > 0
                    ? `<span class="badge badge-amber rounded-pill px-2 py-1"><i class="bi bi-cash-coin me-1"></i>HTM ${this.formatRupiah(nominal)}</span>`
                    : '<span class="badge badge-emerald rounded-pill px-2 py-1"><i class="bi bi-ticket-perforated me-1"></i>GRATIS</span>';
            },

            eventBannerClass(eventId) {
                const idx = ((Number(eventId) || 1) % 4) + 1;
                return `event-banner-${idx}`;
            },

            quotaBarClass(available, total) {
                if (available <= 0 || total <= 0) return 'quota-bar-low';
                const ratio = available / total;
                if (ratio <= 0.25) return 'quota-bar-low';
                if (ratio <= 0.55) return 'quota-bar-mid';
                return 'quota-bar-high';
            },

            escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            },

            showToast(message, type = 'primary') {
                const container = document.getElementById('toastContainer');
                const bgMap = {
                    success: 'text-bg-success',
                    danger: 'text-bg-danger',
                    warning: 'text-bg-warning',
                    primary: 'text-bg-primary',
                };
                const toastEl = document.createElement('div');
                toastEl.className = `toast align-items-center border-0 shadow ${bgMap[type] || 'text-bg-primary'}`;
                toastEl.setAttribute('role', 'alert');
                toastEl.innerHTML = `
                    <div class="d-flex">
                        <div class="toast-body fw-medium">${this.escapeHtml(message)}</div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                `;
                container.appendChild(toastEl);
                const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
                toast.show();
                toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
            },
        };

        document.addEventListener('DOMContentLoaded', () => {
            window.CampusApi.syncNavbar();

            document.getElementById('btnLogout')?.addEventListener('click', async () => {
                await window.CampusApi.request('/api/logout', { method: 'POST' });
                window.CampusApi.clearAuth();
                window.location.href = '/login';
            });

            // Modal Profil Saya
            const profileModalEl = document.getElementById('profileModal');
            const profileModal = profileModalEl ? new bootstrap.Modal(profileModalEl) : null;

            document.getElementById('btnOpenProfile')?.addEventListener('click', async () => {
                if (!profileModal) return;
                document.getElementById('profileAlert').classList.add('d-none');
                document.getElementById('passwordAlert').classList.add('d-none');
                document.getElementById('passwordForm').reset();

                const { ok, payload } = await window.CampusApi.request('/api/profile');
                if (!ok || !payload?.data) {
                    window.CampusApi.showToast('Gagal memuat data profil.', 'danger');
                    return;
                }

                const u = payload.data;
                const isPanitia = u.role === 'panitia';
                document.getElementById('profName').value = u.name || '';
                document.getElementById('profEmail').value = u.email || '';
                document.getElementById('profOrganization').value = u.organization_name || '';
                document.getElementById('profUniversity').value = u.university || '';
                document.getElementById('profPhone').value = u.phone || '';
                document.getElementById('profPanitiaFields').classList.toggle('d-none', !isPanitia);
                document.getElementById('profMahasiswaFields').classList.toggle('d-none', isPanitia);

                profileModal.show();
            });

            document.getElementById('profileForm')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const alertBox = document.getElementById('profileAlert');
                const btn = document.getElementById('btnSaveProfile');
                alertBox.classList.add('d-none');
                btn.disabled = true;

                const currentUser = window.CampusApi.getUser();
                const isPanitia = currentUser?.role === 'panitia';
                const body = {
                    name: document.getElementById('profName').value.trim(),
                };
                if (isPanitia) {
                    body.organization_name = document.getElementById('profOrganization').value.trim();
                } else {
                    body.university = document.getElementById('profUniversity').value.trim();
                    body.phone = document.getElementById('profPhone').value.trim();
                }

                const { ok, payload } = await window.CampusApi.request('/api/profile', {
                    method: 'PUT',
                    body: JSON.stringify(body),
                });

                btn.disabled = false;

                if (!ok) {
                    const errs = payload?.errors ? Object.values(payload.errors).flat().join(' ') : '';
                    alertBox.className = 'alert alert-danger small rounded-3';
                    alertBox.textContent = `${payload?.message || 'Gagal memperbarui profil.'} ${errs}`.trim();
                    return;
                }

                localStorage.setItem(window.CampusApi.USER_KEY, JSON.stringify(payload.data));
                window.CampusApi.syncNavbar();
                const greetingEl = document.getElementById('studentGreeting') || document.getElementById('panitiaGreeting');
                if (greetingEl) greetingEl.textContent = payload.data.name;

                alertBox.className = 'alert alert-success small rounded-3';
                alertBox.textContent = payload.message || 'Profil berhasil diperbarui.';
                window.CampusApi.showToast('Profil berhasil diperbarui!', 'success');
            });

            document.getElementById('passwordForm')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const alertBox = document.getElementById('passwordAlert');
                const btn = document.getElementById('btnSavePassword');
                alertBox.classList.add('d-none');
                btn.disabled = true;

                const { ok, payload } = await window.CampusApi.request('/api/profile/password', {
                    method: 'PUT',
                    body: JSON.stringify({
                        current_password: document.getElementById('profCurrentPassword').value,
                        password: document.getElementById('profNewPassword').value,
                        password_confirmation: document.getElementById('profConfirmPassword').value,
                    }),
                });

                btn.disabled = false;

                if (!ok) {
                    const errs = payload?.errors ? Object.values(payload.errors).flat().join(' ') : '';
                    alertBox.className = 'alert alert-danger small rounded-3';
                    alertBox.textContent = `${payload?.message || 'Gagal memperbarui kata sandi.'} ${errs}`.trim();
                    return;
                }

                e.target.reset();
                alertBox.className = 'alert alert-success small rounded-3';
                alertBox.textContent = payload.message || 'Kata sandi berhasil diperbarui.';
                window.CampusApi.showToast('Kata sandi berhasil diperbarui!', 'success');
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
