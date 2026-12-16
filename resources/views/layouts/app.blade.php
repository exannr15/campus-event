<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistem Event & E-Ticket Kampus')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-page: #F8F9FA;
            --surface: #FFFFFF;
            --surface-subtle: #F4F4F5;
            --text-primary: #09090B;
            --text-secondary: #52525B;
            --text-muted: #71717A;
            --border-subtle: #E4E4E7;
            --border-strong: #D4D4D8;
            --brand-primary: #09090B;
            --brand-primary-hover: #27272A;
            --brand-accent: #EA580C;
            --brand-accent-hover: #C2410C;
            --brand-accent-soft: #FFF7ED;
            --brand-accent-border: #FDBA74;
            --accent-emerald: #059669;
            --accent-amber: #D97706;
            --accent-rose: #DC2626;
            --shadow-card: 0 1px 2px rgba(9, 9, 11, 0.04);
            --shadow-card-hover: 0 10px 24px -8px rgba(9, 9, 11, 0.08), 0 2px 6px -2px rgba(9, 9, 11, 0.04);
            --bs-primary: #09090B;
            --bs-primary-rgb: 9, 9, 11;
            --bs-link-color: #EA580C;
            --bs-link-hover-color: #C2410C;
        }

        html, body {
            overflow-x: clip;
        }

        body {
            background-color: var(--bg-page);
            color: var(--text-primary);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            caret-color: var(--brand-accent);
        }

        ::selection {
            background-color: rgba(234, 88, 12, 0.16);
            color: var(--text-primary);
        }

        :focus-visible {
            outline: 2px solid var(--brand-accent);
            outline-offset: 2px;
        }

        h1, h2, h3, h4, h5, h6, .font-display {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
            letter-spacing: -0.025em;
            text-wrap: balance;
            color: var(--text-primary);
        }

        .text-accent {
            color: var(--brand-accent) !important;
        }

        .bg-accent-soft {
            background-color: var(--brand-accent-soft) !important;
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
            min-width: 34px;
            min-height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                transition-duration: 0.01ms !important;
                animation-duration: 0.01ms !important;
            }
        }

        code, .font-monospace, .ticket-code-mono, .mono-meta {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace !important;
        }

        main {
            flex: 1;
        }

        /* Editorial Flat Navbar */
        .navbar-editorial {
            background-color: var(--surface);
            border-bottom: 1px solid var(--border-subtle);
            padding-top: 0.65rem;
            padding-bottom: 0.65rem;
            z-index: 1030;
        }

        .brand-logo-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background-color: var(--brand-primary);
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
        }

        .navbar-brand {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 1.05rem;
            letter-spacing: -0.035em;
            color: var(--text-primary) !important;
        }

        .brand-dot {
            display: inline-block;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background-color: var(--brand-accent);
            margin-left: 2px;
            vertical-align: baseline;
        }

        .navbar-editorial .nav-link {
            position: relative;
            color: var(--text-secondary);
            font-weight: 500;
            font-size: 0.875rem;
            padding: 0.45rem 0.75rem !important;
            border-radius: 6px;
            transition: color 0.15s ease;
        }

        .navbar-editorial .nav-link:hover {
            color: var(--text-primary);
        }

        .navbar-editorial .nav-link.active {
            color: var(--text-primary);
            font-weight: 600;
        }

        @media (min-width: 992px) {
            .navbar-editorial .nav-link.active::after {
                content: '';
                position: absolute;
                left: 0.75rem;
                right: 0.75rem;
                bottom: -0.7rem;
                height: 2px;
                background-color: var(--brand-accent);
                border-radius: 2px 2px 0 0;
            }
        }

        @media (max-width: 991.98px) {
            .navbar-editorial .nav-link.active {
                background-color: var(--surface-subtle);
            }
        }

        .nav-user-trigger {
            background-color: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 8px;
            padding: 0.3rem 0.65rem;
            color: var(--text-primary);
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .nav-user-trigger:hover,
        .nav-user-trigger:focus {
            border-color: var(--border-strong);
            background-color: var(--surface-subtle);
        }

        .nav-role-tag {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.62rem;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--brand-accent);
            background-color: var(--brand-accent-soft);
            border: 1px solid var(--brand-accent-border);
            padding: 0.08rem 0.4rem;
            border-radius: 4px;
        }

        /* Editorial Buttons */
        .btn-brand {
            background-color: var(--brand-primary);
            color: #FFFFFF !important;
            border: 1px solid var(--brand-primary);
            font-weight: 600;
            font-size: 0.875rem;
            border-radius: 8px;
            transition: background-color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
        }

        .btn-brand:hover:not(:disabled) {
            background-color: var(--brand-primary-hover);
            border-color: var(--brand-primary-hover);
            color: #FFFFFF !important;
        }

        .btn-brand:active:not(:disabled) {
            background-color: #18181B;
        }

        .btn-accent {
            background-color: var(--brand-accent);
            color: #FFFFFF !important;
            border: 1px solid var(--brand-accent);
            font-weight: 600;
            font-size: 0.875rem;
            border-radius: 8px;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .btn-accent:hover:not(:disabled) {
            background-color: var(--brand-accent-hover);
            border-color: var(--brand-accent-hover);
            color: #FFFFFF !important;
        }

        .btn-editorial-outline {
            background-color: var(--surface);
            color: var(--text-primary);
            border: 1px solid var(--border-subtle);
            font-weight: 500;
            font-size: 0.875rem;
            border-radius: 8px;
            transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
        }

        .btn-editorial-outline:hover:not(:disabled) {
            background-color: var(--surface-subtle);
            border-color: var(--border-strong);
            color: var(--text-primary);
        }

        .btn-lift {
            transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
        }

        /* Editorial Light Hero */
        .hero-editorial {
            background-color: var(--surface);
            border-bottom: 1px solid var(--border-subtle);
            background-image: radial-gradient(#E4E4E7 1px, transparent 1px);
            background-size: 24px 24px;
            background-position: -1px -1px;
        }

        /* Unified Search & Filter Bar */
        .unified-filter-bar {
            background-color: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            padding: 0.5rem;
            box-shadow: var(--shadow-card);
        }

        .unified-search-input {
            border: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            font-size: 0.9rem;
            color: var(--text-primary);
        }

        .unified-search-input:focus {
            outline: none;
            box-shadow: none !important;
        }

        .unified-search-input::placeholder {
            color: var(--text-muted);
        }

        .filter-pill-btn {
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 500;
            padding: 0.42rem 0.85rem;
            border: 1px solid transparent;
            background-color: transparent;
            color: var(--text-secondary);
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
            white-space: nowrap;
        }

        .filter-pill-btn:hover {
            background-color: var(--surface-subtle);
            color: var(--text-primary);
        }

        .filter-pill-btn.is-active {
            background-color: var(--brand-primary);
            color: #FFFFFF;
            border-color: var(--brand-primary);
            font-weight: 600;
        }

        /* Surfaces & Cards */
        .card-elevated {
            background-color: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            box-shadow: var(--shadow-card);
        }

        .event-card {
            background-color: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }

        .event-card:hover {
            border-color: var(--border-strong);
            box-shadow: var(--shadow-card-hover);
        }

        .event-card-banner {
            aspect-ratio: 16 / 9;
            width: 100%;
            position: relative;
            padding: 0.75rem 0.85rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            border-bottom: 1px solid var(--border-subtle);
        }

        .event-card-banner::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: linear-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 28px 28px;
            pointer-events: none;
        }

        .event-banner-1 { background-color: #18181B; }
        .event-banner-2 { background-color: #27272A; }
        .event-banner-3 { background-color: #1C1917; }
        .event-banner-4 { background-color: #292524; }

        .ticket-tab-pill {
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.82rem;
            padding: 0.4rem 0.8rem;
            border: 1px solid var(--border-subtle);
            background-color: var(--surface);
            color: var(--text-secondary);
        }

        .ticket-tab-pill:hover {
            background-color: var(--surface-subtle);
            color: var(--text-primary);
        }

        .ticket-tab-pill.btn-brand {
            background-color: var(--brand-primary);
            color: #FFFFFF !important;
            border-color: var(--brand-primary);
            font-weight: 600;
        }

        /* Semantic Badges */
        .badge-editorial {
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.01em;
            padding: 0.28rem 0.6rem;
            border-radius: 6px;
        }

        .badge-ink {
            background-color: #09090B !important;
            color: #FFFFFF !important;
            border: 1px solid #09090B;
        }

        .badge-accent {
            background-color: var(--brand-accent-soft) !important;
            color: var(--brand-accent-hover) !important;
            border: 1px solid var(--brand-accent-border);
        }

        .badge-emerald {
            background-color: #ECFDF5 !important;
            color: #047857 !important;
            border: 1px solid #A7F3D0;
        }

        .badge-emerald-soft {
            background-color: #ECFDF5 !important;
            color: #047857 !important;
            border: 1px solid #A7F3D0;
        }

        .badge-rose {
            background-color: #FEF2F2 !important;
            color: #B91C1C !important;
            border: 1px solid #FECACA;
        }

        .badge-amber {
            background-color: #FFFBEB !important;
            color: #B45309 !important;
            border: 1px solid #FDE68A;
        }

        .badge-neutral {
            background-color: var(--surface-subtle) !important;
            color: var(--text-secondary) !important;
            border: 1px solid var(--border-subtle);
        }

        /* 3px Hairline Progress Indicators */
        .quota-progress {
            height: 3px;
            border-radius: 999px;
            background-color: var(--border-subtle);
            overflow: hidden;
        }

        .quota-bar-high { background-color: var(--brand-primary); }
        .quota-bar-mid { background-color: var(--brand-accent); }
        .quota-bar-low { background-color: var(--accent-rose); }

        /* Digital Boarding Pass */
        .boarding-pass {
            position: relative;
            background-color: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 14px;
            box-shadow: var(--shadow-card);
            overflow: hidden;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }

        .boarding-pass:hover {
            border-color: var(--border-strong);
            box-shadow: var(--shadow-card-hover);
        }

        .boarding-pass-checked {
            background-color: #FCFFFD;
            border-color: #BBF7D0;
        }

        .boarding-pass-stub {
            position: relative;
            background-color: #FAFAFA;
            border-top: 2px dashed var(--border-strong);
        }

        @media (min-width: 576px) {
            .boarding-pass-stub {
                border-top: 0;
                border-left: 2px dashed var(--border-strong);
                min-width: 196px;
                max-width: 214px;
            }

            .boarding-pass-stub::before,
            .boarding-pass-stub::after {
                content: '';
                position: absolute;
                left: -11px;
                width: 20px;
                height: 20px;
                border-radius: 50%;
                background-color: var(--bg-page);
                border: 1px solid var(--border-subtle);
                z-index: 2;
            }

            .boarding-pass-stub::before {
                top: -11px;
            }

            .boarding-pass-stub::after {
                bottom: -11px;
            }
        }

        .qr-wrapper {
            background-color: var(--surface);
            padding: 10px;
            border-radius: 10px;
            border: 1px solid var(--border-subtle);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* Panitia Operational SaaS KPI & Scanner Kiosk */
        .kpi-card {
            background-color: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            padding: 1.25rem 1.35rem;
            box-shadow: var(--shadow-card);
            transition: border-color 0.15s ease;
        }

        .kpi-card:hover {
            border-color: var(--border-strong);
        }

        .kpi-label {
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        .kpi-value {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1.85rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.15;
            color: var(--text-primary);
        }

        .kiosk-panel {
            background-color: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }

        .kiosk-header {
            background-color: #09090B;
            color: #FFFFFF;
            border-bottom: 1px solid #27272A;
        }

        /* Auth Pages */
        .auth-shell {
            min-height: calc(100vh - 140px);
            display: flex;
            align-items: center;
            background-color: var(--bg-page);
            background-image: radial-gradient(#E4E4E7 1px, transparent 1px);
            background-size: 24px 24px;
        }

        .auth-card {
            background-color: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            box-shadow: var(--shadow-card-hover);
        }

        .auth-card .form-control,
        .auth-card .form-select,
        .form-control-modern,
        .form-select-modern {
            padding: 0.65rem 0.9rem;
            border-radius: 8px;
            border-color: var(--border-strong);
            font-size: 0.9rem;
            color: var(--text-primary);
        }

        .auth-card .form-control:focus,
        .auth-card .form-select:focus,
        .form-control-modern:focus,
        .form-select-modern:focus {
            border-color: var(--brand-accent);
            box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.14);
        }

        .filter-bar {
            background-color: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            padding: 0.65rem;
            box-shadow: var(--shadow-card);
        }

        .modal-content {
            border: 1px solid var(--border-subtle) !important;
            border-radius: 14px !important;
            box-shadow: 0 24px 48px -12px rgba(9, 9, 11, 0.18) !important;
        }

        .modal-header {
            background-color: var(--surface) !important;
            border-bottom: 1px solid var(--border-subtle) !important;
        }

        .modal-footer {
            border-top: 1px solid var(--border-subtle) !important;
        }

        .nav-pills .nav-link.active {
            background-color: var(--brand-primary);
            color: #FFFFFF;
        }

        .nav-pills .nav-link {
            color: var(--text-secondary);
        }

        .table-modern thead th {
            background-color: var(--bg-page);
            border-bottom: 1px solid var(--border-subtle);
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.72rem;
            letter-spacing: 0.06em;
            padding-top: 0.8rem;
            padding-bottom: 0.8rem;
        }

        .table-modern tbody td {
            padding-top: 0.9rem;
            padding-bottom: 0.9rem;
            border-color: var(--surface-subtle);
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
    <nav class="navbar navbar-expand-lg navbar-editorial sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
                <span class="brand-logo-icon" aria-hidden="true">
                    <i class="bi bi-ticket-perforated-fill"></i>
                </span>
                <span>CampusEvent<span class="brand-dot" aria-hidden="true"></span></span>
            </a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto ms-lg-4 gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">
                            Katalog Event
                        </a>
                    </li>
                    <li class="nav-item d-none" id="navMahasiswaLink">
                        <a class="nav-link {{ request()->routeIs('mahasiswa.dashboard') ? 'active' : '' }}" href="{{ route('mahasiswa.dashboard') }}">
                            Dashboard Mahasiswa
                        </a>
                    </li>
                    <li class="nav-item d-none" id="navPanitiaLink">
                        <a class="nav-link {{ request()->routeIs('panitia.dashboard') ? 'active' : '' }}" href="{{ route('panitia.dashboard') }}">
                            Dashboard Panitia
                        </a>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0" id="navAuthGuest">
                    <a href="{{ route('login') }}" class="btn btn-editorial-outline btn-sm px-3 py-2">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-brand btn-sm px-3 py-2">Daftar</a>
                </div>
                <div class="d-none align-items-center gap-2 mt-3 mt-lg-0 dropdown" id="navAuthUser">
                    <button class="btn nav-user-trigger d-flex align-items-center gap-2 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 26px; height: 26px; background-color: #09090B; color: #FFFFFF; font-size: 0.78rem;">
                            <i class="bi bi-person-fill" aria-hidden="true"></i>
                        </span>
                        <div class="small lh-sm text-start">
                            <div class="fw-semibold text-dark" style="font-size: 0.82rem;" id="navUserName">-</div>
                        </div>
                        <span class="nav-role-tag" id="navUserRole">-</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end border shadow-sm rounded-3 mt-2 p-1" style="border-color: var(--border-subtle) !important; min-width: 190px;">
                        <li>
                            <button type="button" class="dropdown-item rounded-2 py-2 small fw-medium" id="btnOpenProfile">
                                <i class="bi bi-person-gear me-2 text-secondary" aria-hidden="true"></i>Profil Saya
                            </button>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <button type="button" class="dropdown-item rounded-2 py-2 small fw-medium text-danger" id="btnLogout">
                                <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Keluar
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

    <footer class="bg-white border-top py-4 mt-5" style="border-color: var(--border-subtle) !important;">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
            <div>
                <span class="fw-bold text-dark font-display">CampusEvent</span>
                <span class="ms-2">&copy; {{ date('Y') }} Sistem Event &amp; E-Ticket Kampus</span>
            </div>
            <span class="mono-meta" style="font-size: 0.74rem;">Ticketing &amp; QR Check-In Platform</span>
        </div>
    </footer>

    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index: 1090;"></div>

    <!-- Modal Profil Saya & Ubah Kata Sandi -->
    <div class="modal fade" id="profileModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content overflow-hidden">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold font-display"><i class="bi bi-person-badge text-accent me-2" aria-hidden="true"></i>Profil Saya</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <ul class="nav nav-pills nav-fill mb-4 p-1 rounded-3" style="background-color: var(--surface-subtle);" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active rounded-2 fw-semibold small" data-bs-toggle="pill" data-bs-target="#tabProfileData" type="button">Data Profil</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-2 fw-semibold small" data-bs-toggle="pill" data-bs-target="#tabProfilePassword" type="button">Ubah Kata Sandi</button>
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

                const response = await fetch(path, { credentials: 'same-origin', ...options, headers });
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

            async download(path, fallbackFilename = 'unduhan.csv', accept = 'text/csv') {
                const headers = { 'Accept': accept };
                const token = this.getToken();

                if (token) {
                    headers['Authorization'] = `Bearer ${token}`;
                }

                const response = await fetch(path, { credentials: 'same-origin', headers });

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
                    ? `<span class="badge badge-editorial badge-ink mono-meta">${this.formatRupiah(nominal)}</span>`
                    : '<span class="badge badge-editorial badge-emerald mono-meta">GRATIS</span>';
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

            showToast(message, type = 'primary', action = null) {
                const container = document.getElementById('toastContainer');
                const bgMap = {
                    success: 'text-bg-success',
                    danger: 'text-bg-danger',
                    warning: 'text-bg-warning',
                    primary: 'text-bg-dark',
                };
                const toastEl = document.createElement('div');
                toastEl.className = `toast align-items-center border-0 shadow ${bgMap[type] || 'text-bg-dark'}`;
                toastEl.setAttribute('role', 'alert');
                const actionHtml = action && action.href && action.label
                    ? `<div class="mt-2"><a href="${this.escapeHtml(action.href)}" class="btn btn-sm btn-light fw-semibold py-1 px-2 rounded-2 text-dark text-decoration-none">${this.escapeHtml(action.label)} <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a></div>`
                    : '';
                toastEl.innerHTML = `
                    <div class="d-flex">
                        <div class="toast-body fw-medium">${this.escapeHtml(message)}${actionHtml}</div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
                    </div>
                `;
                container.appendChild(toastEl);
                const toast = new bootstrap.Toast(toastEl, { delay: action ? 6000 : 4000 });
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
