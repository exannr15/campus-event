@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa — Sistem Event Kampus')

@section('content')
<div class="container py-4 py-lg-5">
    <!-- Header Portal Mahasiswa -->
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 pb-4 mb-4 border-bottom" style="border-color: var(--border-subtle) !important;">
        <div>
            <h1 class="h3 fw-bold mb-1">Dashboard Mahasiswa</h1>
            <p class="small mb-0 d-flex flex-wrap align-items-center gap-2" style="color: var(--text-secondary);">
                <span>Selamat datang, <strong class="text-dark" id="studentGreeting">-</strong></span>
                <span class="mono-meta badge-editorial badge-neutral" id="studentNim">NIM: -</span>
            </p>
        </div>
        <button type="button" class="btn btn-editorial-outline btn-sm px-3 py-2" id="btnReloadAll">
            <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Perbarui Data
        </button>
    </div>

    <div id="claimFeedback" class="alert d-none mb-4 rounded-3"></div>

    <!-- Section 1: Daftar Event Kampus -->
    <div class="mb-5">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
            <div>
                <h2 class="h5 fw-bold mb-1">Daftar Event Kampus</h2>
                <p class="small mb-0" style="color: var(--text-secondary);">Klaim e-ticket langsung dengan kuota real-time.</p>
            </div>
        </div>

        <!-- Unified Search & Filter Bar -->
        <div class="unified-filter-bar mb-4">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2">
                <div class="d-flex align-items-center flex-grow-1 px-2">
                    <i class="bi bi-search text-muted me-2" aria-hidden="true"></i>
                    <input type="search" id="eventSearch" class="form-control unified-search-input py-2 px-0" placeholder="Cari judul atau lokasi event..." aria-label="Cari judul atau lokasi event">
                </div>
                <div class="d-none d-lg-block" style="width: 1px; height: 24px; background-color: var(--border-subtle);"></div>
                <div class="d-flex flex-wrap align-items-center gap-1 px-1 pb-1 pb-lg-0" id="mhsQuickFilterPills" role="group" aria-label="Filter cepat event">
                    <button type="button" class="filter-pill-btn is-active mhs-filter-pill" data-pill="all" aria-pressed="true">
                        Semua
                    </button>
                    <button type="button" class="filter-pill-btn mhs-filter-pill" data-pill="free" aria-pressed="false">
                        Gratis
                    </button>
                    <button type="button" class="filter-pill-btn mhs-filter-pill" data-pill="paid" aria-pressed="false">
                        Berbayar
                    </button>
                    <button type="button" class="filter-pill-btn mhs-filter-pill" data-pill="available" aria-pressed="false">
                        Tersedia
                    </button>
                </div>
            </div>
        </div>

        <div id="eventsGrid" class="row g-4">
            <div class="col-12 text-center py-5 text-muted">
                <div class="spinner-border spinner-border-sm text-dark me-2" role="status"></div>
                <span class="small">Memuat daftar event...</span>
            </div>
        </div>
    </div>

    <!-- Section 2: Antrean Waiting List -->
    <div id="myWaitlistsSection" class="d-none mb-5">
        <div class="card-elevated p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Antrean Waiting List Saya</h2>
                    <small style="color: var(--text-secondary);">Sistem FIFO otomatis mempromosikan Anda saat ada kuota kosong.</small>
                </div>
                <span class="badge badge-editorial badge-accent">FIFO Queue</span>
            </div>
            <div id="myWaitlistsGrid" class="row g-3"></div>
        </div>
    </div>

    <!-- Section 3: Tiket Saya (Digital Boarding Pass) -->
    <div>
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <h2 class="h5 fw-bold mb-1">Tiket Saya</h2>
                <p class="small mb-0" style="color: var(--text-secondary);">Tunjukkan digital boarding pass QR Code di bawah ini kepada panitia saat registrasi ulang.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="d-flex flex-wrap gap-1" id="ticketStatusTabs" role="group" aria-label="Filter status tiket">
                    <button type="button" class="btn btn-sm ticket-tab-pill btn-brand ticket-tab-btn" data-tab="all">Semua</button>
                    <button type="button" class="btn btn-sm ticket-tab-pill ticket-tab-btn" data-tab="active">Tiket Aktif</button>
                    <button type="button" class="btn btn-sm ticket-tab-pill ticket-tab-btn" data-tab="pending">Menunggu Verifikasi</button>
                    <button type="button" class="btn btn-sm ticket-tab-pill ticket-tab-btn" data-tab="rejected">Ditolak / Batal</button>
                </div>
                <span class="mono-meta badge-editorial badge-neutral tabular-nums" id="myTicketCount">0 Tiket</span>
            </div>
        </div>

        <div id="myTicketsGrid" class="row g-4">
            <div class="col-12 text-center py-5 text-muted">
                <div class="spinner-border spinner-border-sm text-dark me-2" role="status"></div>
                <span class="small">Memuat tiket Anda...</span>
            </div>
        </div>
    </div>
</div>

<!-- Modal E-Sertifikat Digital (Khusus Tiket CHECKED_IN) -->
<div class="modal fade" id="certificateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content overflow-hidden">
            <div class="modal-header">
                <h5 class="modal-title fw-bold font-display"><i class="bi bi-award text-accent me-2" aria-hidden="true"></i>E-Sertifikat Kehadiran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div id="certificatePreview" class="rounded-3 p-4 p-md-5 text-center bg-white" style="border: 2px solid #09090B;">
                    <div class="mono-meta small text-uppercase fw-bold text-accent mb-2" style="letter-spacing: 0.16em;">Sertifikat Partisipasi</div>
                    <div class="small text-muted mb-3">Diberikan kepada</div>
                    <h3 class="h2 fw-bold text-dark font-display mb-1" id="certStudentName">-</h3>
                    <div class="small mb-4" style="color: var(--text-secondary);" id="certStudentMeta">-</div>
                    <div class="small text-muted mb-1">Atas partisipasi aktif dan kehadiran terverifikasi pada acara</div>
                    <h4 class="h4 fw-bold text-dark font-display mb-2" id="certEventTitle">-</h4>
                    <div class="small mb-4" style="color: var(--text-secondary);" id="certEventMeta">-</div>
                    <div class="pt-3 border-top d-flex flex-wrap justify-content-between align-items-center small text-muted gap-2" style="border-color: var(--border-subtle) !important;">
                        <span>Penyelenggara: <strong class="text-dark" id="certOrganizer">-</strong></span>
                        <span class="ticket-code-mono text-dark fw-semibold" id="certCode">-</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-editorial-outline px-3" data-bs-dismiss="modal">Tutup</button>
                <button type="button" id="btnPrintCertificate" class="btn btn-brand px-4">
                    <i class="bi bi-download me-1" aria-hidden="true"></i>Cetak / Simpan PDF E-Sertifikat
                </button>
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
                        <label for="paymentProofInput" class="form-label small fw-semibold" style="color: var(--text-secondary);">Unggah Bukti Transfer (JPG/PNG/WEBP, maks. 2 MB)</label>
                        <input type="file" id="paymentProofInput" class="form-control form-control-modern" accept="image/jpeg,image/png,image/webp" required>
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

<!-- Modal Perbesar QR Code -->
<div class="modal fade" id="qrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content overflow-hidden">
            <div class="modal-header">
                <h5 class="modal-title fw-bold font-display" id="qrModalTitle">QR Code E-Ticket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center py-4 px-4">
                <div id="qrModalCanvas" class="qr-wrapper mb-3"></div>
                <div class="small text-muted text-uppercase fw-semibold mb-1" style="font-size: 0.7rem; letter-spacing: 0.08em;">Kode Unik Tiket</div>
                <div class="fw-bold ticket-code-mono user-select-all rounded-3 py-2 px-3 d-inline-block mb-3" style="background-color: var(--bg-page); border: 1px solid var(--border-subtle);" id="qrModalCode">-</div>
                <div>
                    <span class="badge badge-editorial" id="qrModalStatus">-</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const user = await window.CampusApi.requireRole('mahasiswa');
    if (!user) return;

    document.getElementById('studentGreeting').textContent = user.name;
    document.getElementById('studentNim').textContent = `NIM: ${user.nim || '-'}`;

    let claimedEventIds = new Set();
    let rejectedAttemptsByEventId = new Map();
    let eventsById = new Map();
    let waitlistsByEventId = new Map();
    let allMyTickets = [];
    let activeTicketTab = 'all';
    let activeTicketType = '';
    let activeQuotaStatus = '';
    let qrModalInstance = new bootstrap.Modal(document.getElementById('qrModal'));
    let paidClaimModalInstance = new bootstrap.Modal(document.getElementById('paidClaimModal'));
    let certificateModalInstance = new bootstrap.Modal(document.getElementById('certificateModal'));

    document.querySelectorAll('.ticket-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            activeTicketTab = btn.dataset.tab;
            document.querySelectorAll('.ticket-tab-btn').forEach(b => {
                const isActive = b.dataset.tab === activeTicketTab;
                b.classList.toggle('btn-brand', isActive);
            });
            renderMyTickets();
        });
    });

    document.getElementById('btnPrintCertificate').addEventListener('click', () => {
        const printArea = document.getElementById('ticketPrintArea');
        const certHtml = document.getElementById('certificatePreview').outerHTML;
        if (!printArea) return;
        printArea.innerHTML = `<div style="max-width: 820px; margin: 0 auto;">${certHtml}</div>`;
        document.body.classList.add('printing-ticket');
        const cleanup = () => {
            document.body.classList.remove('printing-ticket');
            window.removeEventListener('afterprint', cleanup);
        };
        window.addEventListener('afterprint', cleanup);
        setTimeout(() => window.print(), 150);
    });

    async function loadMyWaitlists() {
        const section = document.getElementById('myWaitlistsSection');
        const grid = document.getElementById('myWaitlistsGrid');
        const { ok, payload } = await window.CampusApi.request('/api/my-waitlists');
        waitlistsByEventId = new Map();

        if (!ok) {
            section.classList.add('d-none');
            return;
        }

        const items = payload?.data || [];
        items.forEach(w => waitlistsByEventId.set(String(w.event_id), w));

        if (items.length === 0) {
            section.classList.add('d-none');
            return;
        }

        section.classList.remove('d-none');
        grid.innerHTML = items.map(w => {
            const isPromoted = w.status === 'PROMOTED';
            const badgeHtml = isPromoted
                ? '<span class="badge badge-editorial badge-emerald">Dipromosikan — Upload Bukti Bayar</span>'
                : `<span class="badge badge-editorial badge-accent mono-meta">Antrean #${w.position}</span>`;

            return `
                <div class="col-md-6">
                    <div class="rounded-3 p-3 h-100 d-flex flex-column justify-content-between gap-2" style="background-color: var(--bg-page); border: 1px solid var(--border-subtle);">
                        <div>
                            <div class="mb-2">${badgeHtml}</div>
                            <div class="fw-bold text-dark">${window.CampusApi.escapeHtml(w.event?.title || 'Event Kampus')}</div>
                            <div class="small text-muted mono-meta" style="font-size: 0.78rem;">${window.CampusApi.formatDate(w.event?.event_date)} &bull; ${window.CampusApi.escapeHtml(w.event?.location || '-')}</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            ${isPromoted ? `
                                <button type="button" class="btn btn-brand btn-sm px-3 btn-claim-promoted" data-event-id="${w.event_id}">
                                    <i class="bi bi-upload me-1" aria-hidden="true"></i>Upload Bukti Bayar
                                </button>
                            ` : ''}
                            <button type="button" class="btn btn-outline-danger btn-sm rounded-2 px-3 btn-leave-waitlist" data-event-id="${w.event_id}">
                                Keluar Antrean
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        grid.querySelectorAll('.btn-claim-promoted').forEach(btn => {
            btn.addEventListener('click', () => {
                const wl = waitlistsByEventId.get(String(btn.dataset.eventId));
                if (!wl?.event) return;
                openPaidClaimModal(wl.event);
            });
        });

        grid.querySelectorAll('.btn-leave-waitlist').forEach(btn => {
            btn.addEventListener('click', async () => {
                btn.disabled = true;
                const { ok, payload } = await window.CampusApi.request(`/api/events/${btn.dataset.eventId}/waitlist`, {
                    method: 'DELETE',
                });
                if (ok) {
                    window.CampusApi.showToast(payload?.message || 'Keluar dari antrean Waiting List.', 'success');
                } else {
                    window.CampusApi.showToast(payload?.message || 'Gagal keluar dari antrean.', 'danger');
                }
                await refreshAll();
            });
        });
    }

    function showFeedback(message, type) {
        const box = document.getElementById('claimFeedback');
        box.className = `alert alert-${type} alert-dismissible fade show mb-4 rounded-3`;
        box.innerHTML = `
            ${window.CampusApi.escapeHtml(message)}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        `;
    }

    async function loadMyTickets() {
        const container = document.getElementById('myTicketsGrid');
        const { ok, payload } = await window.CampusApi.request('/api/my-tickets');

        if (!ok) {
            container.innerHTML = `<div class="col-12"><div class="alert alert-danger rounded-3 mb-0">${window.CampusApi.escapeHtml(payload?.message || 'Gagal memuat tiket.')}</div></div>`;
            return;
        }

        const tickets = payload?.data || [];
        allMyTickets = tickets;
        claimedEventIds = new Set(
            tickets
                .filter(t => ['CLAIMED', 'CHECKED_IN', 'PENDING_VERIFICATION'].includes(t.status))
                .map(t => t.event_id)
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
        document.getElementById('myTicketCount').textContent = `${tickets.length} Tiket`;
        renderMyTickets();
    }

    function openPaidClaimModal(ev) {
        if (!ev) return;
        document.getElementById('paidClaimAlert').classList.add('d-none');
        document.getElementById('paidClaimForm').reset();
        document.getElementById('paidEventId').value = ev.id;
        document.getElementById('paidEventTitle').textContent = ev.title || 'Event Kampus';
        document.getElementById('paidEventPrice').textContent = `HTM ${window.CampusApi.formatRupiah(ev.price)}`;
        document.getElementById('paidEventPaymentInfo').textContent = ev.payment_info || 'Hubungi panitia penyelenggara untuk informasi rekening pembayaran.';
        paidClaimModalInstance.show();
    }

    function renderMyTickets() {
        const container = document.getElementById('myTicketsGrid');
        const tickets = allMyTickets.filter(t => {
            if (activeTicketTab === 'active') return t.status === 'CLAIMED' || t.status === 'CHECKED_IN';
            if (activeTicketTab === 'pending') return t.status === 'PENDING_VERIFICATION';
            if (activeTicketTab === 'rejected') return t.status === 'REJECTED' || t.status === 'CANCELLED';
            return true;
        });

        if (tickets.length === 0) {
            container.innerHTML = `
                <div class="col-12">
                    <div class="card-elevated text-center py-5 px-3 text-muted">
                        <i class="bi bi-ticket-detailed fs-2 text-secondary opacity-50 mb-2 d-block" aria-hidden="true"></i>
                        <div class="fw-semibold text-dark mb-1">Belum ada E-Ticket pada kategori ini</div>
                        <div class="small">Pilih event kampus di atas dan klik <strong>Klaim E-Ticket</strong> untuk mendapatkan boarding pass digital Anda.</div>
                    </div>
                </div>
            `;
            return;
        }

        container.innerHTML = tickets.map(ticket => {
            const isCheckedIn = ticket.status === 'CHECKED_IN';
            const isPending = ticket.status === 'PENDING_VERIFICATION';
            const isRejected = ticket.status === 'REJECTED';
            const isCancelled = ticket.status === 'CANCELLED';
            const isQrReady = ticket.status === 'CLAIMED' || isCheckedIn;

            const cardStateClass = isCheckedIn ? 'boarding-pass-checked' : '';

            let statusBadge = '<span class="badge badge-editorial badge-ink"><i class="bi bi-ticket-detailed-fill me-1" aria-hidden="true"></i>Tiket Aktif</span>';
            if (isCheckedIn) {
                statusBadge = '<span class="badge badge-editorial badge-emerald"><i class="bi bi-patch-check-fill me-1" aria-hidden="true"></i>Sudah Check-In</span>';
            } else if (isPending) {
                statusBadge = '<span class="badge badge-editorial badge-amber"><i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>Menunggu Verifikasi</span>';
            } else if (isRejected) {
                statusBadge = '<span class="badge badge-editorial badge-rose"><i class="bi bi-x-octagon-fill me-1" aria-hidden="true"></i>Pembayaran Ditolak</span>';
            } else if (isCancelled) {
                statusBadge = '<span class="badge badge-editorial badge-neutral"><i class="bi bi-slash-circle me-1" aria-hidden="true"></i>Dibatalkan</span>';
            }

            let rejectedActionHtml = '';
            if (isRejected) {
                const liveEvent = eventsById.get(String(ticket.event_id)) || ticket.event;
                const eventDateMs = liveEvent?.event_date ? new Date(liveEvent.event_date).getTime() : null;
                const eventNotPassed = eventDateMs === null || Number.isNaN(eventDateMs) || eventDateMs > Date.now();
                const hasActiveOrPending = claimedEventIds.has(ticket.event_id);
                const rejectedCount = rejectedAttemptsByEventId.get(String(ticket.event_id)) || 1;
                const availableQuota = Number(liveEvent?.available_quota ?? 0);
                const isInWaitlist = waitlistsByEventId.has(String(ticket.event_id));

                if (rejectedCount >= 2) {
                    rejectedActionHtml = `
                        <div class="mb-3">
                            <span class="badge badge-editorial badge-rose">
                                <i class="bi bi-slash-circle me-1" aria-hidden="true"></i>Kesempatan pengajuan ulang habis (2/2)
                            </span>
                        </div>
                    `;
                } else if (eventNotPassed && !hasActiveOrPending && rejectedCount === 1) {
                    if (availableQuota > 0) {
                        rejectedActionHtml = `
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                <button type="button" class="btn btn-brand btn-sm px-3 btn-reclaim-ticket" data-event-id="${ticket.event_id}">
                                    <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Klaim Ulang Tiket
                                </button>
                                <small class="text-muted">Sisa 1x kesempatan pengajuan ulang</small>
                            </div>
                        `;
                    } else if (!isInWaitlist) {
                        rejectedActionHtml = `
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                <button type="button" class="btn btn-accent btn-sm px-3 btn-join-waitlist-rejected" data-event-id="${ticket.event_id}">
                                    <i class="bi bi-hourglass-top me-1" aria-hidden="true"></i>Gabung Waiting List
                                </button>
                                <small class="text-muted">Sisa 1x kesempatan pengajuan ulang</small>
                            </div>
                        `;
                    }
                }
            }

            const qrStubHtml = isQrReady
                ? `
                    <div class="qr-wrapper mb-2" id="qr-ticket-${ticket.id}"></div>
                    <div class="text-muted text-uppercase fw-semibold mb-1" style="font-size: 0.64rem; letter-spacing: 0.1em;">
                        Kode Tiket
                    </div>
                    <div class="d-flex align-items-center justify-content-center gap-1 bg-white border rounded-2 px-2 py-1 mb-2 w-100" style="border-color: var(--border-subtle) !important;">
                        <code class="ticket-code-mono text-dark fw-semibold text-truncate" style="font-size: 0.72rem; max-width: 132px;" title="${window.CampusApi.escapeHtml(ticket.ticket_code)}">${window.CampusApi.escapeHtml(ticket.ticket_code)}</code>
                        <button type="button" class="btn btn-link btn-sm text-secondary p-0 px-1 btn-copy-code" data-code="${window.CampusApi.escapeHtml(ticket.ticket_code)}" title="Salin Kode" aria-label="Salin Kode Tiket">
                            <i class="bi bi-clipboard" aria-hidden="true"></i>
                        </button>
                    </div>
                    <button type="button" class="btn btn-editorial-outline btn-sm w-100 btn-zoom-qr"
                        data-code="${window.CampusApi.escapeHtml(ticket.ticket_code)}"
                        data-title="${window.CampusApi.escapeHtml(ticket.event?.title || 'Event')}"
                        data-status="${window.CampusApi.escapeHtml(ticket.status)}">
                        <i class="bi bi-arrows-fullscreen me-1" aria-hidden="true"></i>Perbesar QR
                    </button>
                `
                : `
                    <div class="rounded-3 bg-white border p-3 text-center mb-2" style="width: 128px; height: 128px; border-color: var(--border-subtle) !important; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                        <i class="bi ${(isRejected || isCancelled) ? 'bi-x-octagon text-danger' : 'bi-lock text-accent'} fs-2 mb-1" aria-hidden="true"></i>
                        <div class="text-muted fw-semibold mono-meta" style="font-size: 0.68rem;">${(isRejected || isCancelled) ? 'QR NONAKTIF' : 'QR TERKUNCI'}</div>
                    </div>
                    <div class="small text-muted text-center" style="font-size: 0.74rem;">
                        ${isRejected
                            ? 'Pembayaran tidak disetujui.'
                            : (isCancelled ? 'Tiket telah dibatalkan.' : 'QR Code aktif setelah pembayaran disetujui panitia.')}
                    </div>
                `;

            return `
                <div class="col-xl-6">
                    <div class="boarding-pass ${cardStateClass} h-100 d-flex flex-column flex-sm-row">
                        <!-- Bagian Kiri: Detail Event -->
                        <div class="p-4 flex-grow-1 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    ${statusBadge}
                                    ${window.CampusApi.ticketPriceBadge(ticket.event?.price)}
                                </div>
                                <h5 class="fw-bold text-dark mb-3">${window.CampusApi.escapeHtml(ticket.event?.title || 'Event Kampus')}</h5>
                                <div class="d-flex flex-column gap-2 mb-3" style="font-size: 0.82rem; color: var(--text-secondary);">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-calendar3 text-accent" aria-hidden="true"></i>
                                        <span class="mono-meta tabular-nums">${window.CampusApi.formatDate(ticket.event?.event_date)}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-geo-alt text-muted" aria-hidden="true"></i>
                                        <span>${window.CampusApi.escapeHtml(ticket.event?.location || '-')}</span>
                                    </div>
                                </div>
                                ${isPending && ticket.event?.payment_info ? `
                                    <div class="rounded-3 py-2 px-3 small mb-3" style="background-color: #FFFBEB; border: 1px solid #FDE68A; color: #92400E;">
                                        <div class="fw-semibold mb-1"><i class="bi bi-bank me-1" aria-hidden="true"></i>Instruksi Pembayaran Panitia</div>
                                        <div>${window.CampusApi.escapeHtml(ticket.event.payment_info)}</div>
                                        ${ticket.payment_proof_url ? `<a href="${window.CampusApi.escapeHtml(ticket.payment_proof_url)}" target="_blank" class="d-inline-block mt-1 fw-semibold text-decoration-none text-accent"><i class="bi bi-image me-1" aria-hidden="true"></i>Lihat Bukti Transfer Terunggah</a>` : ''}
                                    </div>
                                ` : ''}
                                ${isRejected && ticket.rejection_reason ? `
                                    <div class="rounded-3 py-2 px-3 small mb-3" style="background-color: #FEF2F2; border: 1px solid #FECACA; color: #991B1B;">
                                        <strong>Alasan Penolakan:</strong> ${window.CampusApi.escapeHtml(ticket.rejection_reason)}
                                    </div>
                                ` : ''}
                                ${rejectedActionHtml}
                            </div>

                            <div class="pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-color: var(--border-subtle) !important;">
                                <div class="mono-meta text-muted" style="font-size: 0.72rem;">
                                    ${isCheckedIn
                                        ? `<span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Check-in: ${window.CampusApi.formatDate(ticket.checked_in_at)}</span>`
                                        : `<span>Diklaim: ${window.CampusApi.formatDate(ticket.claimed_at)}</span>`}
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    ${isCheckedIn ? `
                                        <button type="button" class="btn btn-editorial-outline btn-sm px-2 py-1 btn-view-certificate"
                                            data-code="${window.CampusApi.escapeHtml(ticket.ticket_code)}"
                                            data-title="${window.CampusApi.escapeHtml(ticket.event?.title || 'Event Kampus')}"
                                            data-organizer="${window.CampusApi.escapeHtml(ticket.event?.organizer_name || 'Panitia Kampus')}"
                                            data-date="${window.CampusApi.escapeHtml(window.CampusApi.formatDate(ticket.event?.event_date))}"
                                            data-location="${window.CampusApi.escapeHtml(ticket.event?.location || '-')}">
                                            <i class="bi bi-award text-accent me-1" aria-hidden="true"></i>E-Sertifikat
                                        </button>
                                    ` : ''}
                                    ${isQrReady ? `
                                        <button type="button" class="btn btn-editorial-outline btn-sm px-2 py-1 btn-print-ticket"
                                            data-code="${window.CampusApi.escapeHtml(ticket.ticket_code)}"
                                            data-title="${window.CampusApi.escapeHtml(ticket.event?.title || 'Event Kampus')}"
                                            data-organizer="${window.CampusApi.escapeHtml(ticket.event?.organizer_name || 'Panitia Kampus')}"
                                            data-date="${window.CampusApi.escapeHtml(window.CampusApi.formatDate(ticket.event?.event_date))}"
                                            data-location="${window.CampusApi.escapeHtml(ticket.event?.location || '-')}"
                                            data-status="${window.CampusApi.escapeHtml(ticket.status)}">
                                            <i class="bi bi-printer me-1" aria-hidden="true"></i>Cetak PDF
                                        </button>
                                    ` : ''}
                                    ${(isCheckedIn || isRejected || isCancelled) ? '' : `
                                        <button type="button" class="btn btn-outline-danger btn-sm rounded-2 px-2 py-1 btn-cancel-ticket"
                                            data-id="${ticket.id}"
                                            data-title="${window.CampusApi.escapeHtml(ticket.event?.title || 'Event Kampus')}">
                                            Batalkan
                                        </button>
                                    `}
                                    ${(isRejected || isCancelled) ? `
                                        <button type="button" class="btn btn-editorial-outline btn-sm px-2 py-1 text-danger btn-delete-ticket-history"
                                            data-id="${ticket.id}"
                                            data-title="${window.CampusApi.escapeHtml(ticket.event?.title || 'Event Kampus')}">
                                            <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus Riwayat
                                        </button>
                                    ` : ''}
                                </div>
                            </div>
                        </div>

                        <!-- Bagian Kanan: Perforated QR Stub -->
                        <div class="boarding-pass-stub p-3 p-sm-4 d-flex flex-column align-items-center justify-content-center text-center">
                            ${qrStubHtml}
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        tickets.forEach(ticket => {
            if (ticket.status !== 'CLAIMED' && ticket.status !== 'CHECKED_IN') return;
            const el = document.getElementById(`qr-ticket-${ticket.id}`);
            if (el) {
                el.innerHTML = '';
                new QRCode(el, {
                    text: ticket.ticket_code,
                    width: 112,
                    height: 112,
                    correctLevel: QRCode.CorrectLevel.M,
                });
            }
        });

        container.querySelectorAll('.btn-copy-code').forEach(btn => {
            btn.addEventListener('click', async () => {
                await navigator.clipboard.writeText(btn.dataset.code);
                window.CampusApi.showToast('Kode tiket disalin ke clipboard.', 'success');
            });
        });

        container.querySelectorAll('.btn-cancel-ticket').forEach(btn => {
            btn.addEventListener('click', async () => {
                const confirmed = confirm(`Yakin ingin membatalkan tiket untuk "${btn.dataset.title}"? Kuota event akan dikembalikan dan Anda dapat mengklaim ulang tiket.`);

                if (!confirmed) return;

                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Membatalkan...';

                const { ok, payload } = await window.CampusApi.request(`/api/tickets/${btn.dataset.id}/cancel`, {
                    method: 'POST',
                });

                if (ok) {
                    showFeedback(payload?.message || 'Tiket berhasil dibatalkan.', 'success');
                    window.CampusApi.showToast('Tiket berhasil dibatalkan.', 'success');
                } else {
                    showFeedback(payload?.message || 'Tiket tidak dapat dibatalkan.', 'danger');
                    window.CampusApi.showToast(payload?.message || 'Pembatalan gagal.', 'danger');
                }

                await refreshAll();
            });
        });

        container.querySelectorAll('.btn-view-certificate').forEach(btn => {
            btn.addEventListener('click', () => {
                const currentUser = window.CampusApi.getUser();
                document.getElementById('certStudentName').textContent = currentUser?.name || '-';
                document.getElementById('certStudentMeta').textContent = `NIM: ${currentUser?.nim || '-'} • ${currentUser?.university || 'Mahasiswa Kampus'}`;
                document.getElementById('certEventTitle').textContent = btn.dataset.title;
                document.getElementById('certEventMeta').textContent = `${btn.dataset.date} • ${btn.dataset.location}`;
                document.getElementById('certOrganizer').textContent = btn.dataset.organizer;
                document.getElementById('certCode').textContent = `CERT-${btn.dataset.code}`;
                certificateModalInstance.show();
            });
        });

        container.querySelectorAll('.btn-print-ticket').forEach(btn => {
            btn.addEventListener('click', () => {
                const printArea = document.getElementById('ticketPrintArea');
                if (!printArea) return;

                const currentUser = window.CampusApi.getUser();
                printArea.innerHTML = `
                    <div style="max-width: 720px; margin: 0 auto; border: 1.5px solid #09090B; border-radius: 14px; overflow: hidden; font-family: 'Inter', sans-serif;">
                        <div style="background: #09090B; color: #ffffff; padding: 22px 28px; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <div style="font-size: 11px; letter-spacing: 0.12em; text-transform: uppercase; color: #EA580C; font-weight: 700;">CampusEvent Boarding Pass</div>
                                <div style="font-size: 21px; font-weight: 800; margin-top: 4px;">${window.CampusApi.escapeHtml(btn.dataset.title)}</div>
                                <div style="font-size: 13px; margin-top: 4px; color: #A1A1AA;">Penyelenggara: ${window.CampusApi.escapeHtml(btn.dataset.organizer)}</div>
                            </div>
                            <div style="background: #ffffff; color: #09090B; padding: 6px 14px; border-radius: 6px; font-weight: 700; font-size: 11px; letter-spacing: 0.04em;">
                                ${btn.dataset.status === 'CHECKED_IN' ? 'SUDAH CHECK-IN' : 'TIKET AKTIF'}
                            </div>
                        </div>
                        <div style="display: flex; justify-content: space-between; gap: 24px; padding: 28px; align-items: center;">
                            <div style="flex: 1;">
                                <div style="margin-bottom: 14px;">
                                    <div style="font-size: 10px; color: #71717A; text-transform: uppercase; font-weight: 600; letter-spacing: 0.08em;">Nama Peserta</div>
                                    <div style="font-size: 16px; font-weight: 700; color: #09090B;">${window.CampusApi.escapeHtml(currentUser?.name || '-')}</div>
                                    <div style="font-size: 12px; color: #52525B; font-family: 'JetBrains Mono', monospace;">NIM: ${window.CampusApi.escapeHtml(currentUser?.nim || '-')}</div>
                                </div>
                                <div style="margin-bottom: 14px;">
                                    <div style="font-size: 10px; color: #71717A; text-transform: uppercase; font-weight: 600; letter-spacing: 0.08em;">Jadwal Acara</div>
                                    <div style="font-size: 13px; font-weight: 600; color: #09090B; font-family: 'JetBrains Mono', monospace;">${window.CampusApi.escapeHtml(btn.dataset.date)}</div>
                                </div>
                                <div style="margin-bottom: 14px;">
                                    <div style="font-size: 10px; color: #71717A; text-transform: uppercase; font-weight: 600; letter-spacing: 0.08em;">Lokasi</div>
                                    <div style="font-size: 14px; font-weight: 600; color: #09090B;">${window.CampusApi.escapeHtml(btn.dataset.location)}</div>
                                </div>
                                <div>
                                    <div style="font-size: 10px; color: #71717A; text-transform: uppercase; font-weight: 600; letter-spacing: 0.08em;">Kode Tiket</div>
                                    <div style="font-family: 'JetBrains Mono', monospace; font-size: 13px; font-weight: 700; color: #EA580C; margin-top: 2px;">${window.CampusApi.escapeHtml(btn.dataset.code)}</div>
                                </div>
                            </div>
                            <div style="text-align: center; border-left: 2px dashed #D4D4D8; padding-left: 24px;">
                                <div id="printQrCanvas" style="display: inline-block; padding: 10px; border: 1px solid #E4E4E7; border-radius: 10px;"></div>
                                <div style="font-size: 11px; color: #71717A; margin-top: 8px;">Scan QR ini saat registrasi ulang</div>
                            </div>
                        </div>
                    </div>
                `;

                const qrTarget = document.getElementById('printQrCanvas');
                if (qrTarget) {
                    new QRCode(qrTarget, {
                        text: btn.dataset.code,
                        width: 180,
                        height: 180,
                        correctLevel: QRCode.CorrectLevel.H,
                    });
                }

                document.body.classList.add('printing-ticket');
                const cleanup = () => {
                    document.body.classList.remove('printing-ticket');
                    window.removeEventListener('afterprint', cleanup);
                };
                window.addEventListener('afterprint', cleanup);
                setTimeout(() => window.print(), 150);
            });
        });

        container.querySelectorAll('.btn-reclaim-ticket').forEach(btn => {
            btn.addEventListener('click', async () => {
                const eventId = btn.dataset.eventId;
                const matchedTicket = allMyTickets.find(t => String(t.event_id) === String(eventId));
                const ev = eventsById.get(String(eventId)) || matchedTicket?.event;

                if (ev && Number(ev.price) > 0) {
                    openPaidClaimModal(ev);
                    return;
                }

                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengklaim Ulang...';
                const { ok, payload } = await window.CampusApi.request(`/api/events/${eventId}/claim`, {
                    method: 'POST',
                });
                if (ok) {
                    showFeedback(payload?.message || 'E-ticket berhasil diklaim ulang.', 'success');
                    window.CampusApi.showToast('E-ticket berhasil diklaim ulang!', 'success');
                } else {
                    showFeedback(payload?.message || 'Gagal mengklaim ulang tiket.', 'danger');
                    window.CampusApi.showToast(payload?.message || 'Klaim ulang gagal.', 'danger');
                }
                await refreshAll();
            });
        });

        container.querySelectorAll('.btn-join-waitlist-rejected').forEach(btn => {
            btn.addEventListener('click', async () => {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mendaftar Antrean...';
                const { ok, payload } = await window.CampusApi.request(`/api/events/${btn.dataset.eventId}/waitlist`, {
                    method: 'POST',
                });
                if (ok) {
                    showFeedback(payload?.message || 'Berhasil masuk antrean Waiting List.', 'warning');
                    window.CampusApi.showToast(payload?.message || 'Masuk antrean Waiting List!', 'success');
                } else {
                    showFeedback(payload?.message || 'Gagal masuk antrean Waiting List.', 'danger');
                    window.CampusApi.showToast(payload?.message || 'Gagal masuk antrean.', 'danger');
                }
                await refreshAll();
            });
        });

        container.querySelectorAll('.btn-delete-ticket-history').forEach(btn => {
            btn.addEventListener('click', async () => {
                const confirmed = confirm(`Hapus riwayat tiket untuk "${btn.dataset.title}" dari daftar Anda?`);
                if (!confirmed) return;

                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menghapus...';
                const { ok, payload } = await window.CampusApi.request(`/api/tickets/${btn.dataset.id}`, {
                    method: 'DELETE',
                });
                if (ok) {
                    window.CampusApi.showToast(payload?.message || 'Riwayat tiket berhasil dihapus.', 'success');
                } else {
                    showFeedback(payload?.message || 'Gagal menghapus riwayat tiket.', 'danger');
                    window.CampusApi.showToast(payload?.message || 'Gagal menghapus riwayat.', 'danger');
                }
                await refreshAll();
            });
        });

        container.querySelectorAll('.btn-zoom-qr').forEach(btn => {
            btn.addEventListener('click', () => {
                const canvasEl = document.getElementById('qrModalCanvas');
                canvasEl.innerHTML = '';
                new QRCode(canvasEl, {
                    text: btn.dataset.code,
                    width: 220,
                    height: 220,
                    correctLevel: QRCode.CorrectLevel.H,
                });
                document.getElementById('qrModalTitle').textContent = btn.dataset.title;
                document.getElementById('qrModalCode').textContent = btn.dataset.code;
                const badge = document.getElementById('qrModalStatus');
                badge.textContent = btn.dataset.status === 'CHECKED_IN' ? 'Sudah Check-In' : 'Tiket Aktif';
                badge.className = `badge badge-editorial ${btn.dataset.status === 'CHECKED_IN' ? 'badge-emerald' : 'badge-ink'}`;
                qrModalInstance.show();
            });
        });
    }

    function buildEventQuery() {
        const params = new URLSearchParams();
        const search = document.getElementById('eventSearch').value.trim();

        if (search) params.set('search', search);
        if (activeTicketType) params.set('ticket_type', activeTicketType);
        if (activeQuotaStatus) params.set('quota_status', activeQuotaStatus);

        const query = params.toString();

        return query ? `?${query}` : '';
    }

    async function loadEvents() {
        const container = document.getElementById('eventsGrid');
        const query = buildEventQuery();
        const { ok, payload } = await window.CampusApi.request(`/api/events${query}`);

        if (!ok) {
            container.innerHTML = `<div class="col-12"><div class="alert alert-danger rounded-3 mb-0">${window.CampusApi.escapeHtml(payload?.message || 'Gagal memuat event.')}</div></div>`;
            return;
        }

        const items = payload?.data?.items || [];
        eventsById = new Map(items.map(ev => [String(ev.id), ev]));
        if (items.length === 0) {
            container.innerHTML = `
                <div class="col-12">
                    <div class="card-elevated text-center py-5 text-muted">
                        <i class="bi bi-search fs-2 opacity-50 mb-2 d-block" aria-hidden="true"></i>
                        <div class="small">Tidak ada event ditemukan untuk filter saat ini.</div>
                    </div>
                </div>
            `;
            return;
        }

        container.innerHTML = items.map(ev => {
            const isSoldOut = ev.available_quota <= 0;
            const alreadyClaimed = claimedEventIds.has(ev.id);
            const pct = ev.total_quota > 0 ? Math.round((ev.available_quota / ev.total_quota) * 100) : 0;
            const barClass = window.CampusApi.quotaBarClass(ev.available_quota, ev.total_quota);
            const bannerClass = window.CampusApi.eventBannerClass(ev.id);
            const bannerStyle = ev.banner_image_url
                ? `style="background-image: linear-gradient(180deg, rgba(9,9,11,0.12) 0%, rgba(9,9,11,0.58) 100%), url('${window.CampusApi.escapeHtml(ev.banner_image_url)}'); background-size: cover; background-position: center;"`
                : '';

            let availBadge = '<span class="badge badge-editorial" style="background-color: #FFFFFF; color: #09090B; border: 1px solid #E4E4E7;">Tersedia</span>';
            if (isSoldOut) {
                availBadge = '<span class="badge badge-editorial badge-rose">Waiting List</span>';
            } else if ((ev.total_quota > 0 && ev.available_quota / ev.total_quota <= 0.3) || ev.available_quota <= 3) {
                availBadge = '<span class="badge badge-editorial badge-accent">Hampir Habis</span>';
            }

            let btnHtml = `<button type="button" class="btn btn-brand w-100 py-2 btn-claim-ticket" data-event-id="${ev.id}">
                <i class="bi bi-ticket-perforated me-1" aria-hidden="true"></i>Klaim E-Ticket
            </button>`;

            const myWaitlist = waitlistsByEventId.get(String(ev.id));
            const rejectedAttempts = rejectedAttemptsByEventId.get(String(ev.id)) || 0;

            if (alreadyClaimed) {
                btnHtml = `<button type="button" class="btn btn-editorial-outline w-100 py-2 text-success fw-semibold" disabled>
                    <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Sudah Diklaim
                </button>`;
            } else if (rejectedAttempts >= 2) {
                btnHtml = `<button type="button" class="btn btn-outline-danger w-100 py-2 rounded-2 fw-semibold" disabled>
                    <i class="bi bi-slash-circle me-1" aria-hidden="true"></i>Kesempatan Pengajuan Habis (2/2)
                </button>`;
            } else if (myWaitlist && myWaitlist.status === 'PROMOTED') {
                btnHtml = `<button type="button" class="btn btn-accent w-100 py-2 btn-claim-ticket" data-event-id="${ev.id}">
                    <i class="bi bi-stars me-1" aria-hidden="true"></i>Dipromosikan — Klaim Sekarang
                </button>`;
            } else if (myWaitlist && myWaitlist.status === 'WAITING') {
                btnHtml = `<button type="button" class="btn btn-editorial-outline w-100 py-2 fw-semibold btn-leave-waitlist-card" data-event-id="${ev.id}">
                    <i class="bi bi-hourglass-split text-accent me-1" aria-hidden="true"></i>Antrean #${myWaitlist.position} (Batalkan)
                </button>`;
            } else if (isSoldOut) {
                btnHtml = `<button type="button" class="btn btn-editorial-outline w-100 py-2 fw-semibold btn-join-waitlist" data-event-id="${ev.id}">
                    <i class="bi bi-hourglass-top text-accent me-1" aria-hidden="true"></i>Gabung Waiting List
                </button>`;
            }

            return `
                <div class="col-md-6 col-lg-4">
                    <article class="event-card h-100 d-flex flex-column">
                        <div class="event-card-banner ${ev.banner_image_url ? '' : bannerClass}" ${bannerStyle}>
                            <div class="d-flex justify-content-between align-items-start gap-2 position-relative" style="z-index: 1;">
                                ${window.CampusApi.ticketPriceBadge(ev.price)}
                                ${availBadge}
                            </div>
                        </div>
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="small fw-semibold text-accent mb-1 text-truncate">
                                ${window.CampusApi.escapeHtml(ev.organizer_name || ev.user?.name || ev.creator?.name || 'Panitia Kampus')}
                            </div>
                            <h5 class="h6 fw-bold mb-2 text-dark">${window.CampusApi.escapeHtml(ev.title)}</h5>
                            <p class="small line-clamp-2 flex-grow-1 mb-3" style="color: var(--text-secondary);">${window.CampusApi.escapeHtml(ev.description || 'Tidak ada deskripsi.')}</p>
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
                            ${btnHtml}
                        </div>
                    </article>
                </div>
            `;
        }).join('');

        container.querySelectorAll('.btn-claim-ticket').forEach(btn => {
            btn.addEventListener('click', async () => {
                const eventId = btn.dataset.eventId;
                const ev = eventsById.get(String(eventId));

                if (ev && Number(ev.price) > 0) {
                    openPaidClaimModal(ev);
                    return;
                }

                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengklaim...';

                const { ok, payload } = await window.CampusApi.request(`/api/events/${eventId}/claim`, {
                    method: 'POST',
                });

                if (ok) {
                    const code = payload?.data?.ticket_code || '';
                    showFeedback(`Berhasil! E-ticket diklaim dengan kode: ${code}`, 'success');
                    window.CampusApi.showToast('E-ticket berhasil diklaim!', 'success');
                } else {
                    showFeedback(payload?.message || 'Tiket tidak dapat diklaim saat ini.', 'danger');
                    window.CampusApi.showToast(payload?.message || 'Klaim gagal.', 'danger');
                }

                await refreshAll();
            });
        });

        container.querySelectorAll('.btn-join-waitlist').forEach(btn => {
            btn.addEventListener('click', async () => {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mendaftar Antrean...';
                const { ok, payload } = await window.CampusApi.request(`/api/events/${btn.dataset.eventId}/waitlist`, {
                    method: 'POST',
                });
                if (ok) {
                    showFeedback(payload?.message || 'Berhasil masuk antrean Waiting List.', 'warning');
                    window.CampusApi.showToast(payload?.message || 'Masuk antrean Waiting List!', 'success');
                } else {
                    showFeedback(payload?.message || 'Gagal masuk antrean Waiting List.', 'danger');
                    window.CampusApi.showToast(payload?.message || 'Gagal masuk antrean.', 'danger');
                }
                await refreshAll();
            });
        });

        container.querySelectorAll('.btn-leave-waitlist-card').forEach(btn => {
            btn.addEventListener('click', async () => {
                btn.disabled = true;
                const { ok, payload } = await window.CampusApi.request(`/api/events/${btn.dataset.eventId}/waitlist`, {
                    method: 'DELETE',
                });
                if (ok) {
                    window.CampusApi.showToast(payload?.message || 'Keluar dari antrean Waiting List.', 'success');
                } else {
                    window.CampusApi.showToast(payload?.message || 'Gagal membatalkan antrean.', 'danger');
                }
                await refreshAll();
            });
        });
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
        btn.innerHTML = '<i class="bi bi-upload me-1"></i>Kirim Bukti &amp; Booking Tiket';

        if (!ok) {
            const errs = payload?.errors ? Object.values(payload.errors).flat().join(' ') : '';
            alertBox.textContent = `${payload?.message || 'Gagal mengirim bukti pembayaran.'} ${errs}`.trim();
            alertBox.classList.remove('d-none');
            return;
        }

        paidClaimModalInstance.hide();
        showFeedback(payload?.message || 'Bukti pembayaran berhasil dikirim. Menunggu verifikasi panitia.', 'warning');
        window.CampusApi.showToast('Bukti transfer terkirim! Menunggu verifikasi panitia.', 'success');
        await refreshAll();
    });

    async function refreshAll() {
        await Promise.all([loadMyTickets(), loadMyWaitlists()]);
        await loadEvents();
        renderMyTickets();
    }

    function syncMhsPills() {
        let activePill = 'all';
        if (activeQuotaStatus === 'available' && !activeTicketType) activePill = 'available';
        else if (activeTicketType === 'free') activePill = 'free';
        else if (activeTicketType === 'paid') activePill = 'paid';

        document.querySelectorAll('.mhs-filter-pill').forEach(btn => {
            const isActive = btn.dataset.pill === activePill;
            btn.classList.toggle('is-active', isActive);
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
    }

    document.querySelectorAll('.mhs-filter-pill').forEach(btn => {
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
            syncMhsPills();
            loadEvents();
        });
    });

    document.getElementById('btnReloadAll').addEventListener('click', refreshAll);

    let debounce;
    document.getElementById('eventSearch').addEventListener('input', () => {
        clearTimeout(debounce);
        debounce = setTimeout(loadEvents, 300);
    });

    await refreshAll();
});
</script>
@endpush
