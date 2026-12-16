@extends('layouts.app')

@section('title', 'Katalog Event — Sistem Event Kampus')

@section('content')
<!-- Editorial Light Hero -->
<section class="hero-editorial py-5">
    <div class="container py-2 py-lg-3">
        <div class="row">
            <div class="col-lg-9">
                <h1 class="display-5 mb-2" style="font-weight: 800; line-height: 1.1; letter-spacing: -0.035em;">
                    Bikin Acara, Pesan Tiket, Semua di <span class="text-accent">Sini.</span>
                </h1>
                <p class="mb-0" style="color: var(--text-secondary); font-size: 1.02rem; max-width: 64ch;">
                    Dari publikasi agenda organisasi kampus hingga reservasi kursi mahasiswa—lebih praktis dengan kuota real-time.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Katalog Event & Unified Search/Filter Bar -->
<section class="container py-4 py-lg-5">
    <!-- Single Unified Search & Filter Bar -->
    <div class="unified-filter-bar mb-4">
        <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2">
            <div class="d-flex align-items-center flex-grow-1 px-2">
                <i class="bi bi-search text-muted me-2" aria-hidden="true"></i>
                <input type="search" id="searchInput" class="form-control unified-search-input py-2 px-0" placeholder="Cari judul atau lokasi event..." aria-label="Cari judul atau lokasi event">
            </div>
            <div class="d-none d-lg-block" style="width: 1px; height: 24px; background-color: var(--border-subtle);"></div>
            <div class="d-flex flex-wrap align-items-center justify-content-between justify-content-lg-end gap-1 px-1 pb-1 pb-lg-0">
                <div class="d-flex flex-wrap align-items-center gap-1" id="homeQuickFilterPills" role="group" aria-label="Filter cepat event">
                    <button type="button" class="filter-pill-btn is-active home-filter-pill" data-pill="all" aria-pressed="true">
                        Semua
                    </button>
                    <button type="button" class="filter-pill-btn home-filter-pill" data-pill="free" aria-pressed="false">
                        Gratis
                    </button>
                    <button type="button" class="filter-pill-btn home-filter-pill" data-pill="paid" aria-pressed="false">
                        Berbayar
                    </button>
                    <button type="button" class="filter-pill-btn home-filter-pill" data-pill="available" aria-pressed="false">
                        Tersedia
                    </button>
                </div>
                <button type="button" class="btn btn-editorial-outline btn-sm btn-icon-action ms-1" id="btnRefreshEvents" title="Muat ulang daftar event" aria-label="Muat ulang daftar event">
                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Event Kampus Tersedia</h2>
            <p class="small mb-0" style="color: var(--text-secondary);">Pilih acara kampus dan amankan kursi Anda sebelum kuota habis.</p>
        </div>
        <span class="mono-meta small fw-semibold tabular-nums px-2 py-1 rounded-2" style="background-color: var(--surface); border: 1px solid var(--border-subtle); color: var(--text-secondary);" id="catalogResultCount">Memuat...</span>
    </div>

    <div id="eventsContainer" class="row g-4">
        <div class="col-12 text-center py-5 text-muted">
            <div class="spinner-border spinner-border-sm text-dark mb-2" role="status"></div>
            <div class="small">Memuat daftar event...</div>
        </div>
    </div>
</section>

<!-- Modal Detail Event -->
<div class="modal fade" id="eventDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content overflow-hidden">
            <div id="detailBanner" class="event-card-banner"></div>
            <div class="modal-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="small fw-semibold text-accent mb-1" id="detailOrganizer">-</div>
                        <h3 class="h4 fw-bold mb-0" id="detailTitle">-</h3>
                    </div>
                    <div id="detailPriceBadge"></div>
                </div>
                <p class="small my-3" style="color: var(--text-secondary); line-height: 1.65;" id="detailDescription">-</p>
                <div class="row g-2 small rounded-3 p-3 mb-4" style="background-color: var(--bg-page); border: 1px solid var(--border-subtle); color: var(--text-secondary);">
                    <div class="col-sm-6 d-flex align-items-center gap-2">
                        <i class="bi bi-calendar3 text-accent" aria-hidden="true"></i>
                        <span class="mono-meta tabular-nums" style="font-size: 0.8rem;" id="detailDate">-</span>
                    </div>
                    <div class="col-sm-6 d-flex align-items-center gap-2">
                        <i class="bi bi-geo-alt text-dark" aria-hidden="true"></i>
                        <span id="detailLocation">-</span>
                    </div>
                    <div class="col-12 d-flex align-items-center gap-2">
                        <i class="bi bi-people text-dark" aria-hidden="true"></i>
                        <span class="mono-meta tabular-nums" style="font-size: 0.8rem;" id="detailQuota">-</span>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-editorial-outline px-3" data-bs-dismiss="modal">Tutup</button>
                    <a href="{{ route('login') }}" id="detailCtaLink" class="btn btn-brand px-4">Klaim Tiket</a>
                    <button type="button" id="detailCtaAction" class="btn btn-brand px-4 d-none">Klaim E-Ticket</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pembayaran & Upload Bukti Transfer (Event Berbayar) -->
<div class="modal fade" id="paidClaimModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content overflow-hidden">
            <div class="modal-header">
                <h5 class="modal-title fw-bold font-display"><i class="bi bi-wallet2 text-accent me-2" aria-hidden="true"></i>Pembayaran E-Ticket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="paidClaimForm">
                <div class="modal-body p-4">
                    <input type="hidden" id="paidEventId">
                    <div class="mb-3">
                        <div class="small text-muted">Event Dipilih</div>
                        <div class="fw-bold text-dark" id="paidEventTitle">-</div>
                        <span class="badge badge-editorial badge-ink mono-meta mt-1" id="paidEventPrice">-</span>
                    </div>
                    <div class="rounded-3 p-3 mb-3" style="background-color: var(--bg-page); border: 1px solid var(--border-subtle);">
                        <div class="small fw-semibold text-accent mb-1"><i class="bi bi-bank me-1" aria-hidden="true"></i>Instruksi Transfer / Rekening Panitia</div>
                        <div class="small text-dark" id="paidEventPaymentInfo" style="white-space: pre-line;">-</div>
                    </div>
                    <div id="paidClaimAlert" class="alert alert-danger d-none small rounded-3"></div>
                    <div class="mb-2">
                        <label for="paymentProofInput" class="form-label small fw-semibold" style="color: var(--text-secondary);">Unggah Bukti Transfer (JPG/JPEG/PNG, maks. 2 MB)</label>
                        <input type="file" id="paymentProofInput" class="form-control form-control-modern" accept="image/jpeg,image/png" required>
                    </div>
                    <div class="form-text small">Kuota kursi Anda langsung diamankan saat bukti bayar dikirim. QR Code aktif setelah diverifikasi panitia.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-editorial-outline px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnSubmitPaidClaim" class="btn btn-brand px-4">
                        <i class="bi bi-upload me-1" aria-hidden="true"></i>Kirim Bukti &amp; Booking Tiket
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const user = window.CampusApi.getUser();
    const token = window.CampusApi.getToken();
    const isPanitiaViewer = Boolean(token && user && user.role === 'panitia');
    const isMahasiswaViewer = Boolean(token && user && user.role === 'mahasiswa');

    const detailModal = new bootstrap.Modal(document.getElementById('eventDetailModal'));
    const paidClaimModal = new bootstrap.Modal(document.getElementById('paidClaimModal'));

    let loadedEventsMap = new Map();
    let claimedEventIds = new Set();
    let rejectedAttemptsByEventId = new Map();
    let waitlistsByEventId = new Map();

    // Sinkronisasi awal dari query string URL
    const initialParams = new URLSearchParams(window.location.search);
    if (initialParams.get('search')) document.getElementById('searchInput').value = initialParams.get('search');
    let activeTicketType = initialParams.get('ticket_type') || '';
    let activeQuotaStatus = initialParams.get('quota_status') || '';

    async function loadStudentState() {
        if (!isMahasiswaViewer) return;

        const [ticketsRes, waitlistsRes] = await Promise.all([
            window.CampusApi.request('/api/my-tickets'),
            window.CampusApi.request('/api/my-waitlists'),
        ]);

        if (ticketsRes.ok) {
            const tickets = ticketsRes.payload?.data || [];
            claimedEventIds = new Set(
                tickets
                    .filter(t => ['CLAIMED', 'CHECKED_IN', 'PENDING_VERIFICATION'].includes(t.status))
                    .map(t => Number(t.event_id))
            );
            rejectedAttemptsByEventId = new Map();
            const visibleRejectedCounts = new Map();
            tickets.forEach(t => {
                const key = String(t.event_id);
                if (t.status === 'REJECTED') {
                    visibleRejectedCounts.set(key, (visibleRejectedCounts.get(key) || 0) + 1);
                }
                const serverCount = Number(t.event_rejected_attempts || 0);
                const currentMax = rejectedAttemptsByEventId.get(key) || 0;
                rejectedAttemptsByEventId.set(key, Math.max(currentMax, serverCount, visibleRejectedCounts.get(key) || 0));
            });
        }

        if (waitlistsRes.ok) {
            waitlistsByEventId = new Map();
            (waitlistsRes.payload?.data || []).forEach(w => {
                waitlistsByEventId.set(String(w.event_id), w);
            });
        }
    }

    function openPaidClaimModal(ev) {
        if (!ev) return;
        document.getElementById('paidClaimAlert').classList.add('d-none');
        document.getElementById('paidClaimForm').reset();
        document.getElementById('paidEventId').value = ev.id;
        document.getElementById('paidEventTitle').textContent = ev.title || 'Event Kampus';
        document.getElementById('paidEventPrice').textContent = `HTM ${window.CampusApi.formatRupiah(ev.price)}`;
        document.getElementById('paidEventPaymentInfo').textContent = ev.payment_info || 'Hubungi panitia penyelenggara untuk informasi rekening pembayaran.';
        paidClaimModal.show();
    }

    async function handleClaimEvent(eventId, triggerBtn = null) {
        const ev = loadedEventsMap.get(String(eventId));
        if (ev && Number(ev.price) > 0) {
            openPaidClaimModal(ev);
            return;
        }

        const originalHtml = triggerBtn ? triggerBtn.innerHTML : '';
        if (triggerBtn) {
            triggerBtn.disabled = true;
            triggerBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengklaim...';
        }

        const { ok, payload } = await window.CampusApi.request(`/api/events/${eventId}/claim`, {
            method: 'POST',
        });

        if (triggerBtn) {
            triggerBtn.disabled = false;
            triggerBtn.innerHTML = originalHtml;
        }

        if (ok) {
            const code = payload?.data?.ticket_code ? ` (${payload.data.ticket_code})` : '';
            window.CampusApi.showToast(
                `E-ticket berhasil diklaim${code}!`,
                'success',
                { label: 'Lihat di Dashboard Mahasiswa', href: '/mahasiswa/dashboard' },
            );
        } else {
            window.CampusApi.showToast(payload?.message || 'Tiket tidak dapat diklaim saat ini.', 'danger');
        }

        await refreshCatalog();
    }

    async function handleJoinWaitlist(eventId, triggerBtn = null) {
        const originalHtml = triggerBtn ? triggerBtn.innerHTML : '';
        if (triggerBtn) {
            triggerBtn.disabled = true;
            triggerBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mendaftar...';
        }

        const { ok, payload } = await window.CampusApi.request(`/api/events/${eventId}/waitlist`, {
            method: 'POST',
        });

        if (triggerBtn) {
            triggerBtn.disabled = false;
            triggerBtn.innerHTML = originalHtml;
        }

        if (ok) {
            window.CampusApi.showToast(
                payload?.message || 'Berhasil masuk antrean Waiting List!',
                'success',
                { label: 'Pantau di Dashboard Mahasiswa', href: '/mahasiswa/dashboard' },
            );
        } else {
            window.CampusApi.showToast(payload?.message || 'Gagal masuk antrean Waiting List.', 'danger');
        }

        await refreshCatalog();
    }

    async function handleLeaveWaitlist(eventId, triggerBtn = null) {
        if (triggerBtn) triggerBtn.disabled = true;

        const { ok, payload } = await window.CampusApi.request(`/api/events/${eventId}/waitlist`, {
            method: 'DELETE',
        });

        if (ok) {
            window.CampusApi.showToast(payload?.message || 'Keluar dari antrean Waiting List.', 'success');
        } else {
            window.CampusApi.showToast(payload?.message || 'Gagal membatalkan antrean.', 'danger');
        }

        await refreshCatalog();
    }

    document.getElementById('paidClaimForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const alertBox = document.getElementById('paidClaimAlert');
        const btn = document.getElementById('btnSubmitPaidClaim');
        const fileInput = document.getElementById('paymentProofInput');
        const eventId = document.getElementById('paidEventId').value;

        alertBox.classList.add('d-none');

        if (!fileInput.files || fileInput.files.length === 0) {
            alertBox.textContent = 'Silakan pilih file gambar bukti transfer terlebih dahulu.';
            alertBox.classList.remove('d-none');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengunggah...';

        const formData = new FormData();
        formData.append('payment_proof', fileInput.files[0]);

        const { ok, payload } = await window.CampusApi.request(`/api/events/${eventId}/claim`, {
            method: 'POST',
            body: formData,
        });

        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-upload me-1" aria-hidden="true"></i>Kirim Bukti &amp; Booking Tiket';

        if (!ok) {
            const errs = payload?.errors ? Object.values(payload.errors).flat().join(' ') : '';
            alertBox.textContent = `${payload?.message || 'Gagal mengirim bukti pembayaran.'} ${errs}`.trim();
            alertBox.classList.remove('d-none');
            return;
        }

        paidClaimModal.hide();
        window.CampusApi.showToast(
            'Bukti transfer terkirim! Menunggu verifikasi panitia.',
            'success',
            { label: 'Cek Status di Dashboard', href: '/mahasiswa/dashboard' },
        );
        await refreshCatalog();
    });

    function syncQuickPills() {
        let activePill = 'all';
        if (activeQuotaStatus === 'available' && !activeTicketType) activePill = 'available';
        else if (activeTicketType === 'free') activePill = 'free';
        else if (activeTicketType === 'paid') activePill = 'paid';

        document.querySelectorAll('.home-filter-pill').forEach(btn => {
            const isActive = btn.dataset.pill === activePill;
            btn.classList.toggle('is-active', isActive);
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
    }

    document.querySelectorAll('.home-filter-pill').forEach(btn => {
        btn.addEventListener('click', () => {
            const pill = btn.dataset.pill;
            if (pill === 'all') {
                activeTicketType = '';
                activeQuotaStatus = '';
            } else if (pill === 'free') {
                activeTicketType = 'free';
                activeQuotaStatus = '';
            } else if (pill === 'paid') {
                activeTicketType = 'paid';
                activeQuotaStatus = '';
            } else if (pill === 'available') {
                activeTicketType = '';
                activeQuotaStatus = 'available';
            }
            syncQuickPills();
            loadEvents();
        });
    });

    function buildEventQuery() {
        const params = new URLSearchParams();
        const search = document.getElementById('searchInput').value.trim();

        if (search) params.set('search', search);
        if (activeTicketType) params.set('ticket_type', activeTicketType);
        if (activeQuotaStatus) params.set('quota_status', activeQuotaStatus);

        const query = params.toString();
        const targetUrl = query ? `${window.location.pathname}?${query}` : window.location.pathname;
        window.history.replaceState({}, '', targetUrl);

        return query ? `?${query}` : '';
    }

    function getAvailabilityBadge(ev) {
        if (ev.available_quota <= 0) {
            return '<span class="badge badge-editorial badge-rose">Waiting List</span>';
        }
        const ratio = ev.total_quota > 0 ? ev.available_quota / ev.total_quota : 0;
        if (ratio <= 0.3 || ev.available_quota <= 3) {
            return '<span class="badge badge-editorial badge-accent">Hampir Habis</span>';
        }
        return '<span class="badge badge-editorial" style="background-color: #FFFFFF; color: #09090B; border: 1px solid #E4E4E7;">Tersedia</span>';
    }

    function buildMahasiswaPrimaryCta(ev) {
        const isSoldOut = ev.available_quota <= 0;
        const alreadyClaimed = claimedEventIds.has(Number(ev.id));
        const myWaitlist = waitlistsByEventId.get(String(ev.id));
        const rejectedAttempts = rejectedAttemptsByEventId.get(String(ev.id)) || 0;

        if (alreadyClaimed) {
            return `<button type="button" class="btn btn-editorial-outline flex-grow-1 py-2 text-success fw-semibold" disabled>
                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Sudah Diklaim
            </button>`;
        }

        if (rejectedAttempts >= 2) {
            return `<button type="button" class="btn btn-outline-danger flex-grow-1 py-2 rounded-2 fw-semibold" disabled>
                <i class="bi bi-slash-circle me-1" aria-hidden="true"></i>Batas Pengajuan Habis (2/2)
            </button>`;
        }

        if (myWaitlist && myWaitlist.status === 'PROMOTED') {
            return `<button type="button" class="btn btn-accent flex-grow-1 py-2 btn-claim-ticket" data-event-id="${ev.id}">
                <i class="bi bi-stars me-1" aria-hidden="true"></i>Dipromosikan — Klaim Sekarang
            </button>`;
        }

        if (myWaitlist && myWaitlist.status === 'WAITING') {
            return `<button type="button" class="btn btn-editorial-outline flex-grow-1 py-2 fw-semibold btn-leave-waitlist-card" data-event-id="${ev.id}">
                <i class="bi bi-hourglass-split text-accent me-1" aria-hidden="true"></i>Antrean #${myWaitlist.position} (Batalkan)
            </button>`;
        }

        if (isSoldOut) {
            return `<button type="button" class="btn btn-editorial-outline flex-grow-1 py-2 fw-semibold btn-join-waitlist" data-event-id="${ev.id}">
                <i class="bi bi-hourglass-top text-accent me-1" aria-hidden="true"></i>Gabung Waiting List
            </button>`;
        }

        return `<button type="button" class="btn btn-brand flex-grow-1 py-2 btn-claim-ticket" data-event-id="${ev.id}">
            <i class="bi bi-ticket-perforated me-1" aria-hidden="true"></i>Klaim E-Ticket
        </button>`;
    }

    async function loadEvents() {
        const container = document.getElementById('eventsContainer');
        const countEl = document.getElementById('catalogResultCount');
        const query = buildEventQuery();
        const { ok, payload } = await window.CampusApi.request(`/api/events${query}`);

        if (!ok) {
            countEl.textContent = 'Gagal memuat';
            container.innerHTML = `<div class="col-12"><div class="alert alert-danger rounded-3">${window.CampusApi.escapeHtml(payload?.message || 'Gagal memuat event.')}</div></div>`;
            return;
        }

        const items = payload?.data?.items || [];
        loadedEventsMap = new Map(items.map(ev => [String(ev.id), ev]));
        countEl.textContent = `${items.length} Event`;

        if (items.length === 0) {
            container.innerHTML = `
                <div class="col-12">
                    <div class="card-elevated text-center py-5 px-3 text-muted">
                        <i class="bi bi-calendar-x fs-2 text-secondary opacity-50 mb-2 d-block" aria-hidden="true"></i>
                        <div class="fw-semibold text-dark mb-1">Tidak ada event ditemukan</div>
                        <div class="small">Coba ubah kata kunci pencarian atau pilih filter lainnya.</div>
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
                ? `style="background-image: linear-gradient(180deg, rgba(9,9,11,0.12) 0%, rgba(9,9,11,0.58) 100%), url('${window.CampusApi.escapeHtml(ev.banner_image_url)}'); background-size: cover; background-position: center;"`
                : '';

            const canManageThisEvent = isPanitiaViewer && Boolean(ev.my_organizer_role);

            let ctaHtml = '';
            if (isPanitiaViewer && !canManageThisEvent) {
                ctaHtml = `
                    <button type="button" class="btn btn-editorial-outline flex-grow-1 py-2 btn-open-detail" data-event-id="${ev.id}">
                        Lihat Detail
                    </button>
                `;
            } else if (canManageThisEvent) {
                ctaHtml = `
                    <button type="button" class="btn btn-editorial-outline btn-icon-action btn-open-detail" data-event-id="${ev.id}" title="Lihat Detail Event" aria-label="Lihat Detail Event">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                    </button>
                    <a href="/panitia/dashboard" class="btn btn-brand flex-grow-1 py-2">
                        Kelola Event <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                `;
            } else if (isMahasiswaViewer) {
                ctaHtml = `
                    <button type="button" class="btn btn-editorial-outline btn-icon-action btn-open-detail" data-event-id="${ev.id}" title="Lihat Detail Event" aria-label="Lihat Detail Event">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                    </button>
                    ${buildMahasiswaPrimaryCta(ev)}
                `;
            } else {
                const guestLabel = isSoldOut ? 'Gabung Waiting List' : 'Klaim Tiket';
                ctaHtml = `
                    <button type="button" class="btn btn-editorial-outline btn-icon-action btn-open-detail" data-event-id="${ev.id}" title="Lihat Detail Event" aria-label="Lihat Detail Event">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                    </button>
                    <a href="/login" class="btn ${isSoldOut ? 'btn-editorial-outline fw-semibold' : 'btn-brand'} flex-grow-1 py-2">
                        ${guestLabel} <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                `;
            }

            return `
                <div class="col-md-6 col-lg-4">
                    <article class="event-card h-100 d-flex flex-column">
                        <div class="event-card-banner ${ev.banner_image_url ? '' : bannerClass} btn-open-detail" role="button" tabindex="0" data-event-id="${ev.id}" ${bannerStyle}>
                            <div class="d-flex justify-content-between align-items-start gap-2 position-relative" style="z-index: 1;">
                                ${window.CampusApi.ticketPriceBadge(ev.price)}
                                ${getAvailabilityBadge(ev)}
                            </div>
                        </div>
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="small fw-semibold text-accent mb-1 text-truncate">
                                ${window.CampusApi.escapeHtml(ev.organizer_name || ev.user?.name || ev.creator?.name || 'Panitia Kampus')}
                            </div>
                            <h3 class="h5 fw-bold mb-2 btn-open-detail" style="cursor: pointer;" role="button" tabindex="0" data-event-id="${ev.id}">${window.CampusApi.escapeHtml(ev.title)}</h3>
                            <p class="small line-clamp-2 flex-grow-1 mb-3" style="color: var(--text-secondary);">${window.CampusApi.escapeHtml(ev.description || 'Tidak ada deskripsi acara.')}</p>
                            <div class="d-flex flex-column gap-1 mb-3 pt-2 border-top" style="border-color: var(--surface-subtle) !important; font-size: 0.8rem; color: var(--text-secondary);">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-calendar3 text-muted" aria-hidden="true"></i>
                                    <span class="mono-meta tabular-nums">${window.CampusApi.formatDate(ev.event_date)}</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-geo-alt text-muted" aria-hidden="true"></i>
                                    <span class="text-truncate">${window.CampusApi.escapeHtml(ev.location)}</span>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-baseline mb-1" style="font-size: 0.76rem;">
                                    <span class="text-muted">Kuota tersisa</span>
                                    <span class="mono-meta fw-semibold tabular-nums ${isSoldOut ? 'text-danger' : 'text-dark'}">${ev.available_quota}/${ev.total_quota} (${pct}%)</span>
                                </div>
                                <div class="quota-progress">
                                    <div class="progress-bar ${barClass}" style="width: ${pct}%; height: 100%;"></div>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                ${ctaHtml}
                            </div>
                        </div>
                    </article>
                </div>
            `;
        }).join('');

        // Bind Mahasiswa direct actions on catalog cards
        container.querySelectorAll('.btn-claim-ticket').forEach(btn => {
            btn.addEventListener('click', () => handleClaimEvent(btn.dataset.eventId, btn));
        });

        container.querySelectorAll('.btn-join-waitlist').forEach(btn => {
            btn.addEventListener('click', () => handleJoinWaitlist(btn.dataset.eventId, btn));
        });

        container.querySelectorAll('.btn-leave-waitlist-card').forEach(btn => {
            btn.addEventListener('click', () => handleLeaveWaitlist(btn.dataset.eventId, btn));
        });

        // Bind Detail Modal
        container.querySelectorAll('.btn-open-detail').forEach(el => {
            const openDetail = () => {
                const ev = loadedEventsMap.get(String(el.dataset.eventId));
                if (!ev) return;

                const bannerEl = document.getElementById('detailBanner');
                bannerEl.className = `event-card-banner ${ev.banner_image_url ? '' : window.CampusApi.eventBannerClass(ev.id)}`;
                if (ev.banner_image_url) {
                    bannerEl.style.backgroundImage = `linear-gradient(180deg, rgba(9,9,11,0.12) 0%, rgba(9,9,11,0.58) 100%), url('${ev.banner_image_url}')`;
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
                document.getElementById('detailQuota').textContent = `Sisa ${ev.available_quota} / ${ev.total_quota} kursi`;

                const detailCtaLink = document.getElementById('detailCtaLink');
                const detailCtaAction = document.getElementById('detailCtaAction');

                detailCtaLink.classList.add('d-none');
                detailCtaAction.classList.add('d-none');
                detailCtaAction.onclick = null;

                if (isPanitiaViewer && !ev.my_organizer_role) {
                    // Panitia luar: hanya lihat detail
                } else if (isPanitiaViewer && ev.my_organizer_role) {
                    detailCtaLink.classList.remove('d-none');
                    detailCtaLink.href = '/panitia/dashboard';
                    detailCtaLink.textContent = 'Kelola di Dashboard';
                } else if (isMahasiswaViewer) {
                    const alreadyClaimed = claimedEventIds.has(Number(ev.id));
                    const myWaitlist = waitlistsByEventId.get(String(ev.id));
                    const rejectedAttempts = rejectedAttemptsByEventId.get(String(ev.id)) || 0;

                    if (alreadyClaimed) {
                        detailCtaLink.classList.remove('d-none');
                        detailCtaLink.href = '/mahasiswa/dashboard';
                        detailCtaLink.textContent = 'Sudah Diklaim — Lihat Tiket';
                    } else if (rejectedAttempts < 2) {
                        detailCtaAction.classList.remove('d-none');
                        if (myWaitlist && myWaitlist.status === 'PROMOTED') {
                            detailCtaAction.className = 'btn btn-accent px-4';
                            detailCtaAction.textContent = 'Dipromosikan — Klaim Sekarang';
                            detailCtaAction.onclick = () => {
                                detailModal.hide();
                                handleClaimEvent(ev.id);
                            };
                        } else if (myWaitlist && myWaitlist.status === 'WAITING') {
                            detailCtaLink.classList.remove('d-none');
                            detailCtaAction.classList.add('d-none');
                            detailCtaLink.href = '/mahasiswa/dashboard';
                            detailCtaLink.textContent = `Antrean #${myWaitlist.position} — Lihat Dashboard`;
                        } else if (ev.available_quota <= 0) {
                            detailCtaAction.className = 'btn btn-accent px-4';
                            detailCtaAction.textContent = 'Gabung Waiting List';
                            detailCtaAction.onclick = () => {
                                detailModal.hide();
                                handleJoinWaitlist(ev.id);
                            };
                        } else {
                            detailCtaAction.className = 'btn btn-brand px-4';
                            detailCtaAction.textContent = Number(ev.price) > 0 ? 'Upload Bukti & Klaim' : 'Klaim E-Ticket';
                            detailCtaAction.onclick = () => {
                                detailModal.hide();
                                handleClaimEvent(ev.id);
                            };
                        }
                    }
                } else {
                    detailCtaLink.classList.remove('d-none');
                    detailCtaLink.href = '/login';
                    detailCtaLink.textContent = ev.available_quota <= 0 ? 'Masuk untuk Waiting List' : 'Masuk untuk Klaim';
                }

                detailModal.show();
            };

            el.addEventListener('click', openDetail);
            el.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openDetail();
                }
            });
        });
    }

    async function refreshCatalog() {
        await loadStudentState();
        await loadEvents();
    }

    document.getElementById('btnRefreshEvents').addEventListener('click', () => {
        refreshCatalog();
    });

    let debounce;
    document.getElementById('searchInput').addEventListener('input', () => {
        clearTimeout(debounce);
        debounce = setTimeout(loadEvents, 300);
    });

    syncQuickPills();
    await refreshCatalog();
});
</script>
@endpush
