@extends('layouts.app')

@section('title', 'Katalog Event — Sistem Event Kampus')

@section('content')
<section class="hero-mesh text-white py-5">
    <div class="container py-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge hero-pill rounded-pill px-3 py-2 mb-3 d-inline-flex align-items-center gap-2">
                    <i class="bi bi-stars text-info"></i>
                    <span>Platform E-Ticket Kampus &bull; Kuota Real-Time &amp; QR Sekali Pakai</span>
                </span>
                <h1 class="display-5 fw-extrabold mb-3" style="font-weight: 800; line-height: 1.15;">
                    Temukan &amp; Klaim Tiket Event Kampus Favoritmu
                </h1>
                <p class="lead text-white-50 mb-4" style="max-width: 560px; font-size: 1.08rem;">
                    Jelajahi seminar, konser, dan workshop BEM/Fakultas. Dapatkan e-ticket instan lengkap dengan QR Code digital langsung dari perangkatmu.
                </p>
                <div class="d-flex flex-wrap gap-3" id="heroCta">
                    <a href="{{ route('login') }}" class="btn btn-light btn-lg fw-bold text-primary px-4 rounded-3 btn-lift shadow">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Masuk Sekarang
                    </a>
                    <a href="{{ route('register') }}" class="btn btn-outline-light btn-lg px-4 rounded-3 fw-semibold btn-lift">
                        Daftar Mahasiswa
                    </a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="hero-stat-card h-100">
                            <div class="d-flex align-items-center gap-2 text-info mb-2">
                                <i class="bi bi-calendar-check fs-5"></i>
                                <span class="small text-uppercase fw-semibold opacity-75">Event Aktif</span>
                            </div>
                            <div class="h2 fw-bold mb-0 font-display" id="heroStatEvents">-</div>
                            <div class="small text-white-50 mt-1">Acara kampus dibuka</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="hero-stat-card h-100">
                            <div class="d-flex align-items-center gap-2 text-warning mb-2">
                                <i class="bi bi-ticket-perforated fs-5"></i>
                                <span class="small text-uppercase fw-semibold opacity-75">Kuota Tersisa</span>
                            </div>
                            <div class="h2 fw-bold mb-0 font-display" id="heroStatAvailable">-</div>
                            <div class="small text-white-50 mt-1">Kursi siap diklaim</div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="hero-stat-card d-flex align-items-center justify-content-between">
                            <div>
                                <div class="small text-uppercase fw-semibold text-white-50 mb-1">Total Tiket Terklaim</div>
                                <div class="h3 fw-bold mb-0 font-display" id="heroStatClaimed">-</div>
                            </div>
                            <div class="rounded-3 p-3" style="background: rgba(16, 185, 129, 0.2); color: #6ee7b7;">
                                <i class="bi bi-shield-lock-fill fs-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <span class="text-primary fw-semibold small text-uppercase" style="letter-spacing: 0.06em;">Jelajahi Acara</span>
            <h2 class="h3 fw-bold mb-1 mt-1">Event Kampus Tersedia</h2>
            <p class="text-muted small mb-0">Temukan acara kampus terbaru, filter sesuai preferensimu, dan klaim tiketnya dengan mudah.</p>
        </div>
    </div>

    <div class="filter-bar mb-4">
        <div class="d-flex flex-wrap gap-2 mb-3" id="homeQuickFilterPills">
            <button type="button" class="btn btn-sm rounded-pill px-3 fw-semibold btn-brand home-filter-pill" data-pill="all">
                <i class="bi bi-grid-fill me-1"></i>Semua Event
            </button>
            <button type="button" class="btn btn-sm rounded-pill px-3 fw-semibold btn-outline-secondary home-filter-pill" data-pill="free">
                <i class="bi bi-ticket-perforated me-1"></i>Gratis
            </button>
            <button type="button" class="btn btn-sm rounded-pill px-3 fw-semibold btn-outline-secondary home-filter-pill" data-pill="paid">
                <i class="bi bi-cash-coin me-1"></i>Berbayar (HTM)
            </button>
            <button type="button" class="btn btn-sm rounded-pill px-3 fw-semibold btn-outline-secondary home-filter-pill" data-pill="available">
                <i class="bi bi-check-circle me-1"></i>Kuota Tersedia
            </button>
        </div>
        <div class="row g-2 align-items-center">
            <div class="col-lg-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="search" id="searchInput" class="form-control border-start-0 ps-0" placeholder="Cari judul atau lokasi event...">
                </div>
            </div>
            <div class="col-sm-5 col-lg-3">
                <select id="ticketTypeFilter" class="form-select form-select-sm" aria-label="Filter jenis tiket">
                    <option value="">Semua Jenis Tiket</option>
                    <option value="free">Gratis</option>
                    <option value="paid">Berbayar</option>
                </select>
            </div>
            <div class="col-sm-5 col-lg-3">
                <select id="quotaStatusFilter" class="form-select form-select-sm" aria-label="Filter status kuota">
                    <option value="">Semua Kuota</option>
                    <option value="available">Kuota Tersedia</option>
                </select>
            </div>
            <div class="col-sm-2 col-lg-1 d-grid">
                <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" id="btnRefreshEvents" title="Muat ulang">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>
        </div>
    </div>

    <div id="eventsContainer" class="row g-4">
        <div class="col-12 text-center py-5 text-muted">
            <div class="spinner-border text-primary mb-2" role="status"></div>
            <div>Memuat daftar event...</div>
        </div>
    </div>
</section>

<!-- Modal Detail Event -->
<div class="modal fade" id="eventDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <div id="detailBanner" class="event-card-banner" style="height: 200px;"></div>
            <div class="modal-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="small fw-semibold text-primary mb-1"><i class="bi bi-building me-1"></i><span id="detailOrganizer">-</span></div>
                        <h3 class="h4 fw-bold mb-0 text-dark" id="detailTitle">-</h3>
                    </div>
                    <div id="detailPriceBadge"></div>
                </div>
                <p class="text-muted small my-3" id="detailDescription">-</p>
                <div class="row g-2 small text-secondary bg-light rounded-3 p-3 mb-3">
                    <div class="col-sm-6"><i class="bi bi-calendar-event text-primary me-2"></i><span id="detailDate">-</span></div>
                    <div class="col-sm-6"><i class="bi bi-geo-alt-fill text-danger me-2"></i><span id="detailLocation">-</span></div>
                    <div class="col-12"><i class="bi bi-people-fill text-success me-2"></i><span id="detailQuota">-</span></div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Tutup</button>
                    <a href="{{ route('login') }}" id="detailCtaBtn" class="btn btn-brand px-4">Klaim Tiket</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const user = window.CampusApi.getUser();
    const token = window.CampusApi.getToken();

    if (token && user) {
        const dashUrl = user.role === 'panitia' ? '/panitia/dashboard' : '/mahasiswa/dashboard';
        document.getElementById('heroCta').innerHTML = `
            <a href="${dashUrl}" class="btn btn-light btn-lg fw-bold text-primary px-4 rounded-3 btn-lift shadow">
                <i class="bi bi-speedometer2 me-2"></i>Buka Dashboard ${user.role === 'panitia' ? 'Panitia' : 'Mahasiswa'}
            </a>
        `;
    }

    async function loadHeroStats() {
        const { ok, payload } = await window.CampusApi.request('/api/events?per_page=100');
        if (!ok) return;
        const allItems = payload?.data?.items || [];
        const activeEvents = allItems.filter(e => e.status === 'PUBLISHED').length;
        const availableSeats = allItems.reduce((sum, e) => sum + (Number(e.available_quota) || 0), 0);
        const claimedSeats = allItems.reduce((sum, e) => sum + (Number(e.claimed_count) || 0), 0);

        document.getElementById('heroStatEvents').textContent = activeEvents;
        document.getElementById('heroStatAvailable').textContent = availableSeats;
        document.getElementById('heroStatClaimed').textContent = claimedSeats;
    }

    const detailModal = new bootstrap.Modal(document.getElementById('eventDetailModal'));
    let loadedEventsMap = new Map();

    // Sinkronisasi awal dari query string URL (jika ada)
    const initialParams = new URLSearchParams(window.location.search);
    if (initialParams.get('search')) document.getElementById('searchInput').value = initialParams.get('search');
    if (initialParams.get('ticket_type')) document.getElementById('ticketTypeFilter').value = initialParams.get('ticket_type');
    if (initialParams.get('quota_status')) document.getElementById('quotaStatusFilter').value = initialParams.get('quota_status');

    function syncQuickPills() {
        const ticketType = document.getElementById('ticketTypeFilter').value;
        const quotaStatus = document.getElementById('quotaStatusFilter').value;
        let activePill = 'all';
        if (quotaStatus === 'available' && !ticketType) activePill = 'available';
        else if (ticketType === 'free') activePill = 'free';
        else if (ticketType === 'paid') activePill = 'paid';

        document.querySelectorAll('.home-filter-pill').forEach(btn => {
            const isActive = btn.dataset.pill === activePill;
            btn.classList.toggle('btn-brand', isActive);
            btn.classList.toggle('btn-outline-secondary', !isActive);
        });
    }

    document.querySelectorAll('.home-filter-pill').forEach(btn => {
        btn.addEventListener('click', () => {
            const pill = btn.dataset.pill;
            const tt = document.getElementById('ticketTypeFilter');
            const qs = document.getElementById('quotaStatusFilter');
            if (pill === 'all') {
                tt.value = '';
                qs.value = '';
            } else if (pill === 'free') {
                tt.value = 'free';
                qs.value = '';
            } else if (pill === 'paid') {
                tt.value = 'paid';
                qs.value = '';
            } else if (pill === 'available') {
                tt.value = '';
                qs.value = 'available';
            }
            syncQuickPills();
            loadEvents();
        });
    });

    function buildEventQuery() {
        const params = new URLSearchParams();
        const search = document.getElementById('searchInput').value.trim();
        const ticketType = document.getElementById('ticketTypeFilter').value;
        const quotaStatus = document.getElementById('quotaStatusFilter').value;

        if (search) params.set('search', search);
        if (ticketType) params.set('ticket_type', ticketType);
        if (quotaStatus) params.set('quota_status', quotaStatus);

        const query = params.toString();
        const targetUrl = query ? `${window.location.pathname}?${query}` : window.location.pathname;
        window.history.replaceState({}, '', targetUrl);

        return query ? `?${query}` : '';
    }

    async function loadEvents() {
        const container = document.getElementById('eventsContainer');
        const query = buildEventQuery();
        const { ok, payload } = await window.CampusApi.request(`/api/events${query}`);

        if (!ok) {
            container.innerHTML = `<div class="col-12"><div class="alert alert-danger rounded-4">${window.CampusApi.escapeHtml(payload?.message || 'Gagal memuat event.')}</div></div>`;
            return;
        }

        const items = payload?.data?.items || [];
        loadedEventsMap = new Map(items.map(ev => [String(ev.id), ev]));
        if (items.length === 0) {
            container.innerHTML = `
                <div class="col-12">
                    <div class="card-elevated text-center py-5 px-3 text-muted">
                        <i class="bi bi-calendar-x display-5 text-secondary opacity-50 mb-3 d-block"></i>
                        <div class="fw-semibold text-dark mb-1">Tidak ada event ditemukan</div>
                        <div class="small">Coba ubah kata kunci pencarian atau filter kuota/jenis tiket Anda.</div>
                    </div>
                </div>
            `;
            return;
        }

        container.innerHTML = items.map(ev => {
            const pct = ev.total_quota > 0 ? Math.round((ev.available_quota / ev.total_quota) * 100) : 0;
            const isSoldOut = ev.available_quota <= 0;
            const barClass = window.CampusApi.quotaBarClass(ev.available_quota, ev.total_quota);
            const bannerClass = window.CampusApi.eventBannerClass(ev.id);
            const bannerStyle = ev.banner_image_url
                ? `style="height: 156px; background-image: linear-gradient(180deg, rgba(15,23,42,0.22) 0%, rgba(15,23,42,0.72) 100%), url('${window.CampusApi.escapeHtml(ev.banner_image_url)}'); background-size: cover; background-position: center;"`
                : '';
            const ctaUrl = token && user
                ? (user.role === 'mahasiswa' ? '/mahasiswa/dashboard' : '/panitia/dashboard')
                : '/login';
            const ctaText = token && user
                ? (user.role === 'mahasiswa' ? 'Klaim di Dashboard' : 'Kelola di Dashboard')
                : 'Masuk untuk Klaim';
            const statusLabels = {
                DRAFT: 'Draf',
                PUBLISHED: 'Dibuka',
                CLOSED: 'Ditutup',
                CANCELLED: 'Dibatalkan',
            };
            const statusLabel = statusLabels[ev.status] || ev.status;

            return `
                <div class="col-md-6 col-lg-4">
                    <div class="event-card h-100 d-flex flex-column">
                        <div class="event-card-banner ${ev.banner_image_url ? '' : bannerClass} btn-open-detail" role="button" data-event-id="${ev.id}" ${bannerStyle}>
                            <div class="d-flex justify-content-between align-items-start gap-2 position-relative" style="z-index: 1;">
                                ${window.CampusApi.ticketPriceBadge(ev.price)}
                                <span class="badge badge-glass-light rounded-pill px-2 py-1 fw-semibold">${window.CampusApi.escapeHtml(statusLabel)}</span>
                            </div>
                            <div class="position-relative" style="z-index: 1;">
                                <span class="badge ${isSoldOut ? 'badge-rose' : 'bg-dark bg-opacity-50 text-white'} rounded-pill px-2 py-1 small">
                                    <i class="bi ${isSoldOut ? 'bi-x-circle' : 'bi-people-fill'} me-1"></i>
                                    ${isSoldOut ? 'Kuota Habis' : `Sisa ${ev.available_quota} dari ${ev.total_quota} kursi`}
                                </span>
                            </div>
                        </div>
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="d-flex align-items-center gap-1 small fw-semibold text-primary mb-1">
                                <i class="bi bi-building"></i>
                                <span>${window.CampusApi.escapeHtml(ev.organizer_name || ev.user?.name || ev.creator?.name || 'Panitia Kampus')}</span>
                            </div>
                            <h5 class="fw-bold mb-2 text-dark btn-open-detail" role="button" data-event-id="${ev.id}">${window.CampusApi.escapeHtml(ev.title)}</h5>
                            <p class="text-muted small flex-grow-1 mb-3">${window.CampusApi.escapeHtml(ev.description || 'Tidak ada deskripsi acara.')}</p>
                            <div class="d-flex flex-column gap-2 small text-secondary mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-calendar-event text-primary"></i>
                                    <span>${window.CampusApi.formatDate(ev.event_date)}</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-geo-alt-fill text-danger"></i>
                                    <span>${window.CampusApi.escapeHtml(ev.location)}</span>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-muted">Ketersediaan Kuota</span>
                                    <span class="fw-semibold ${isSoldOut ? 'text-danger' : 'text-dark'}">${pct}%</span>
                                </div>
                                <div class="quota-progress">
                                    <div class="progress-bar ${barClass}" style="width: ${pct}%; height: 100%;"></div>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-secondary rounded-3 btn-open-detail" data-event-id="${ev.id}" title="Detail Event">
                                    <i class="bi bi-info-circle"></i>
                                </button>
                                <a href="${ctaUrl}" class="btn ${isSoldOut ? 'btn-outline-secondary rounded-3' : 'btn-brand'} flex-grow-1 py-2">
                                    ${ctaText} <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        container.querySelectorAll('.btn-open-detail').forEach(el => {
            el.addEventListener('click', () => {
                const ev = loadedEventsMap.get(String(el.dataset.eventId));
                if (!ev) return;

                const bannerEl = document.getElementById('detailBanner');
                bannerEl.className = `event-card-banner ${ev.banner_image_url ? '' : window.CampusApi.eventBannerClass(ev.id)}`;
                if (ev.banner_image_url) {
                    bannerEl.style.backgroundImage = `linear-gradient(180deg, rgba(15,23,42,0.18) 0%, rgba(15,23,42,0.65) 100%), url('${ev.banner_image_url}')`;
                    bannerEl.style.backgroundSize = 'cover';
                    bannerEl.style.backgroundPosition = 'center';
                } else {
                    bannerEl.style.backgroundImage = '';
                }

                document.getElementById('detailOrganizer').textContent = ev.organizer_name || 'Panitia Kampus';
                document.getElementById('detailTitle').textContent = ev.title;
                document.getElementById('detailPriceBadge').innerHTML = window.CampusApi.ticketPriceBadge(ev.price);
                document.getElementById('detailDescription').textContent = ev.description || 'Tidak ada deskripsi acara.';
                document.getElementById('detailDate').textContent = window.CampusApi.formatDate(ev.event_date);
                document.getElementById('detailLocation').textContent = ev.location;
                document.getElementById('detailQuota').textContent = `Sisa ${ev.available_quota} dari ${ev.total_quota} kursi`;
                document.getElementById('detailCtaBtn').href = token && user
                    ? (user.role === 'mahasiswa' ? '/mahasiswa/dashboard' : '/panitia/dashboard')
                    : '/login';

                detailModal.show();
            });
        });
    }

    document.getElementById('btnRefreshEvents').addEventListener('click', () => {
        loadHeroStats();
        loadEvents();
    });
    document.getElementById('ticketTypeFilter').addEventListener('change', () => {
        syncQuickPills();
        loadEvents();
    });
    document.getElementById('quotaStatusFilter').addEventListener('change', () => {
        syncQuickPills();
        loadEvents();
    });

    let debounce;
    document.getElementById('searchInput').addEventListener('input', () => {
        clearTimeout(debounce);
        debounce = setTimeout(loadEvents, 300);
    });

    syncQuickPills();
    loadHeroStats();
    loadEvents();
});
</script>
@endpush
