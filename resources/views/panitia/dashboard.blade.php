@extends('layouts.app')

@section('title', 'Dashboard Panitia — Sistem Event Kampus')

@section('content')
<div class="container py-4 py-lg-5">
    <!-- Header Dashboard Panitia -->
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 pb-4 mb-4 border-bottom" style="border-color: var(--border-subtle) !important;">
        <div>
            <h1 class="h3 fw-bold mb-1">Dashboard Panitia BEM/Fakultas</h1>
            <p class="small mb-0" style="color: var(--text-secondary);">
                Selamat datang, <strong class="text-dark" id="panitiaGreeting">-</strong> &bull; Menampilkan khusus acara &amp; statistik milik tim Anda.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-editorial-outline btn-sm px-3 py-2" id="btnRefreshPanitia">
                <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Perbarui Statistik
            </button>
            <button type="button" class="btn btn-brand btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#createEventModal">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Buat Event Baru
            </button>
        </div>
    </div>

    <!-- 4 Clean Operational SaaS KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="kpi-card h-100">
                <div class="kpi-label mb-2">Total Event</div>
                <div class="kpi-value tabular-nums" id="kpiTotalEvents">0</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card h-100">
                <div class="kpi-label mb-2">Total Kuota</div>
                <div class="kpi-value tabular-nums" id="kpiTotalQuota">0</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card h-100">
                <div class="kpi-label mb-2">Tiket Terklaim</div>
                <div class="kpi-value tabular-nums" style="color: var(--accent-emerald);" id="kpiClaimed">0</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card h-100">
                <div class="kpi-label mb-2">Sisa Kuota</div>
                <div class="kpi-value tabular-nums text-accent" id="kpiAvailable">0</div>
            </div>
        </div>
    </div>

    <!-- Main Content: Proporsi Lega 4:8 -->
    <div class="row g-4 align-items-start">
        <!-- Kolom Kiri (4/12): High-Contrast Obsidian Scanner Kiosk -->
        <div class="col-lg-4">
            <div class="kiosk-panel">
                <div class="kiosk-header p-4 d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <h2 class="h5 fw-bold mb-1 text-white d-flex align-items-center gap-2">
                            <i class="bi bi-qr-code-scan text-accent" aria-hidden="true"></i>
                            <span>Validasi Check-In QR</span>
                        </h2>
                        <small style="color: #A1A1AA;">Validasi sekali pakai secara real-time.</small>
                    </div>
                    <button type="button" class="btn btn-sm px-3 py-1 fw-semibold" style="background-color: #27272A; color: #FFFFFF; border: 1px solid #3F3F46; border-radius: 7px;" id="btnToggleScanner" title="Buka Pemindai Kamera QR" aria-label="Buka Pemindai Kamera QR">
                        <i class="bi bi-camera-video me-1" aria-hidden="true"></i>Kamera
                    </button>
                </div>
                <div class="p-4">
                    <div id="qrReaderWrapper" class="d-none mb-3">
                        <div id="qrReader" class="rounded-3 overflow-hidden" style="border: 1.5px solid #09090B;"></div>
                        <div class="small text-muted text-center mt-2">
                            <i class="bi bi-qr-code-scan me-1 text-accent" aria-hidden="true"></i>Arahkan kamera ke QR Code e-ticket
                        </div>
                    </div>

                    <form id="checkInForm" class="mb-3">
                        <label for="ticketCodeInput" class="form-label small fw-semibold" style="color: var(--text-secondary);">Kode Tiket (Scan / Input Manual)</label>
                        <div class="d-flex flex-column gap-2">
                            <input type="text" id="ticketCodeInput" class="form-control form-control-modern ticket-code-mono" placeholder="EVT-xxxxxxxx-xxxx-..." required>
                            <button type="submit" id="btnCheckIn" class="btn btn-accent py-2">
                                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Validasi Check-In
                            </button>
                        </div>
                    </form>

                    <!-- Hasil Validasi Check-In -->
                    <div id="checkInResult" class="d-none"></div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan (8/12): Verifikasi Pembayaran + Daftar Event -->
        <div class="col-lg-8">
            <!-- Panel Verifikasi Pembayaran -->
            <div class="card-elevated overflow-hidden mb-4">
                <div class="bg-white border-bottom px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-color: var(--border-subtle) !important;">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Verifikasi Pembayaran</h2>
                        <small style="color: var(--text-secondary);">Periksa bukti transfer mahasiswa untuk mengaktifkan QR Code tiket berbayar.</small>
                    </div>
                    <span class="badge badge-editorial badge-accent mono-meta tabular-nums" id="pendingPaymentsCount">0 Menunggu</span>
                </div>
                <div class="p-3 p-md-4" id="pendingPaymentsTable">
                    <div class="text-center py-3 text-muted small">Memuat antrean verifikasi...</div>
                </div>
            </div>

            <!-- Panel Daftar Event Saya -->
            <div class="card-elevated overflow-hidden">
                <div class="bg-white border-bottom px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-color: var(--border-subtle) !important;">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Daftar Event Saya</h2>
                        <small style="color: var(--text-secondary);">Kelola kuota, tim petugas gate, laporan peserta, dan status acara Anda.</small>
                    </div>
                </div>
                <div class="p-3 p-md-4 d-flex flex-column gap-3" id="panitiaEventsTable">
                    <div class="text-center py-5 text-muted">
                        <div class="spinner-border spinner-border-sm text-dark me-2" role="status"></div>
                        <span class="small">Memuat data event...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Buat Event Kampus Baru -->
<div class="modal fade" id="createEventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content overflow-hidden">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold font-display">Buat Event Kampus Baru</h5>
                    <small style="color: var(--text-secondary);">Sisa kuota otomatis mengikuti total kuota yang Anda isi.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="createEventForm">
                <div class="modal-body p-4">
                    <div id="createEventAlert" class="alert d-none small rounded-3"></div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="evTitle" class="form-label small fw-semibold" style="color: var(--text-secondary);">Judul Event</label>
                            <input type="text" id="evTitle" class="form-control form-control-modern" placeholder="Contoh: Seminar Nasional AI 2026" required>
                        </div>
                        <div class="col-12">
                            <label for="evDescription" class="form-label small fw-semibold" style="color: var(--text-secondary);">Deskripsi</label>
                            <textarea id="evDescription" class="form-control form-control-modern" rows="2" placeholder="Deskripsi singkat acara..."></textarea>
                        </div>
                        <div class="col-md-5">
                            <label for="evDate" class="form-label small fw-semibold" style="color: var(--text-secondary);">Tanggal &amp; Waktu</label>
                            <input type="datetime-local" id="evDate" class="form-control form-control-modern" required>
                        </div>
                        <div class="col-md-4">
                            <label for="evLocation" class="form-label small fw-semibold" style="color: var(--text-secondary);">Lokasi</label>
                            <input type="text" id="evLocation" class="form-control form-control-modern" placeholder="Auditorium Fakultas..." required>
                        </div>
                        <div class="col-md-3">
                            <label for="evQuota" class="form-label small fw-semibold" style="color: var(--text-secondary);">Total Kuota</label>
                            <input type="number" id="evQuota" class="form-control form-control-modern mono-meta" min="1" value="50" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold d-block" style="color: var(--text-secondary);">Jenis Tiket</label>
                            <div class="d-flex gap-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="evTicketType" id="evTicketFree" value="free" checked>
                                    <label class="form-check-label small fw-medium" for="evTicketFree">Gratis (Free)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="evTicketType" id="evTicketPaid" value="paid">
                                    <label class="form-check-label small fw-medium" for="evTicketPaid">Berbayar (HTM)</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 d-none" id="evPriceWrapper">
                            <div class="row g-3 rounded-3 p-3" style="background-color: var(--bg-page); border: 1px solid var(--border-subtle);">
                                <div class="col-md-5">
                                    <label for="evPrice" class="form-label small fw-semibold" style="color: var(--text-secondary);">Nominal HTM (Rupiah)</label>
                                    <div class="input-group">
                                        <span class="input-group-text rounded-start-2 mono-meta">Rp</span>
                                        <input type="number" id="evPrice" class="form-control form-control-modern mono-meta" min="0" step="1000" value="0" placeholder="25000">
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <label for="evPaymentInfo" class="form-label small fw-semibold" style="color: var(--text-secondary);">Info Rekening / Metode Pembayaran</label>
                                    <textarea id="evPaymentInfo" class="form-control form-control-modern" rows="2" placeholder="BCA 1234567890 a.n. BEM Fakultas / DANA 0812xxxx"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="evBannerImage" class="form-label small fw-semibold" style="color: var(--text-secondary);">Poster / Banner Event (Opsional, JPG/PNG/WEBP, maks. 2 MB)</label>
                            <input type="file" id="evBannerImage" class="form-control form-control-modern" accept="image/jpeg,image/png,image/webp">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-editorial-outline px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnCreateEvent" class="btn btn-brand px-4">
                        <i class="bi bi-calendar-plus me-1" aria-hidden="true"></i>Simpan Event
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Kuota & Banner -->
<div class="modal fade" id="editQuotaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold font-display">Edit Event (Kuota &amp; Banner)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="editQuotaForm">
                <div class="modal-body p-4">
                    <input type="hidden" id="editEventId">
                    <div class="mb-1 fw-bold text-dark" id="editEventTitle">-</div>
                    <div class="small text-muted mb-3" id="editEventInfo">-</div>
                    <div id="editQuotaAlert" class="alert alert-danger d-none small rounded-3"></div>
                    <div class="mb-3">
                        <label for="editTotalQuota" class="form-label small fw-semibold" style="color: var(--text-secondary);">Total Kuota Baru</label>
                        <input type="number" id="editTotalQuota" class="form-control form-control-modern mono-meta" min="1" required>
                    </div>
                    <div>
                        <label for="editBannerImage" class="form-label small fw-semibold" style="color: var(--text-secondary);">Ganti Poster / Banner Event (Opsional)</label>
                        <input type="file" id="editBannerImage" class="form-control form-control-modern" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text small">Kosongkan jika tidak ingin mengubah banner. File lama otomatis dihapus.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-editorial-outline px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-brand px-4" id="btnSaveQuota">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Preview Bukti Transfer & Verifikasi Pembayaran -->
<div class="modal fade" id="paymentProofModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content overflow-hidden">
            <div class="modal-header">
                <h5 class="modal-title fw-bold font-display"><i class="bi bi-image text-accent me-2" aria-hidden="true"></i>Verifikasi Bukti Transfer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="verifyTicketId">
                <div class="row g-4 align-items-start">
                    <div class="col-md-6 text-center">
                        <div class="rounded-3 p-2" style="background-color: var(--bg-page); border: 1px solid var(--border-subtle);">
                            <img id="verifyProofImage" src="" alt="Bukti Transfer" class="img-fluid rounded-2" style="max-height: 360px; object-fit: contain;">
                        </div>
                        <a id="verifyProofLink" href="#" target="_blank" class="btn btn-link btn-sm mt-2 text-decoration-none text-accent fw-semibold">
                            <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Buka Gambar Ukuran Penuh
                        </a>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <div class="kpi-label mb-1">Mahasiswa</div>
                            <div class="fw-bold text-dark" id="verifyStudentName">-</div>
                            <div class="small" style="color: var(--text-secondary);" id="verifyStudentMeta">-</div>
                        </div>
                        <div class="mb-3">
                            <div class="kpi-label mb-1">Event &amp; Nominal</div>
                            <div class="fw-semibold text-dark" id="verifyEventTitle">-</div>
                            <span class="badge badge-editorial badge-ink mono-meta mt-1" id="verifyEventPrice">-</span>
                        </div>
                        <div id="verifyPaymentAlert" class="alert alert-danger d-none small rounded-3"></div>
                        <div class="mb-3">
                            <label for="verifyRejectionReason" class="form-label small fw-semibold" style="color: var(--text-secondary);">Alasan Penolakan (opsional jika ditolak)</label>
                            <input type="text" id="verifyRejectionReason" class="form-control form-control-modern" placeholder="Contoh: Nominal tidak sesuai / bukti buram">
                        </div>
                        <div class="d-grid gap-2">
                            <button type="button" id="btnApprovePayment" class="btn btn-brand py-2">
                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Setujui (Approve)
                            </button>
                            <button type="button" id="btnRejectPayment" class="btn btn-outline-danger fw-semibold py-2 rounded-2">
                                <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Tolak (Reject) &amp; Kembalikan Kuota
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Kelola Tim Gate / Co-Organizer -->
<div class="modal fade" id="teamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content overflow-hidden">
            <div class="modal-header">
                <h5 class="modal-title fw-bold font-display"><i class="bi bi-people text-accent me-2" aria-hidden="true"></i><span id="teamModalTitle">Kelola Tim Gate</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="teamEventId">
                <div id="teamAlert" class="alert d-none small rounded-3"></div>
                <form id="inviteOrganizerForm" class="row g-2 align-items-end mb-4">
                    <div class="col-md-5">
                        <label for="inviteEmail" class="form-label small fw-semibold" style="color: var(--text-secondary);">Email Akun Panitia</label>
                        <input type="email" id="inviteEmail" class="form-control form-control-modern" placeholder="panitia2@gmail.com" required>
                    </div>
                    <div class="col-md-4">
                        <label for="inviteRole" class="form-label small fw-semibold" style="color: var(--text-secondary);">Peran Petugas</label>
                        <select id="inviteRole" class="form-select form-select-modern" required>
                            <option value="GATE_SCANNER">GATE SCANNER (Check-In QR)</option>
                            <option value="CO_ORGANIZER">CO-ORGANIZER (Verifikasi + Check-In)</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-grid">
                        <button type="submit" id="btnInviteOrganizer" class="btn btn-brand py-2">
                            <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Undang
                        </button>
                    </div>
                </form>

                <div class="kpi-label mb-2">Petugas Aktif</div>
                <div class="table-responsive rounded-3" style="border: 1px solid var(--border-subtle);">
                    <table class="table table-sm table-hover table-modern align-middle mb-0">
                        <thead class="text-uppercase">
                            <tr>
                                <th class="ps-3">Petugas</th>
                                <th>Peran</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="teamMembersTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Daftar Peserta -->
<div class="modal fade" id="participantsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content overflow-hidden">
            <div class="modal-header">
                <h5 class="modal-title fw-bold font-display" id="participantsModalTitle">Daftar Peserta Event</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover table-modern align-middle mb-0">
                        <thead class="text-uppercase">
                            <tr>
                                <th class="ps-4">Mahasiswa</th>
                                <th>Asal Universitas</th>
                                <th>Nomor HP</th>
                                <th>Kode Tiket</th>
                                <th>Status</th>
                                <th class="pe-4">Check-In</th>
                            </tr>
                        </thead>
                        <tbody id="participantsTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const user = await window.CampusApi.requireRole('panitia');
    if (!user) return;

    document.getElementById('panitiaGreeting').textContent = user.name;

    const createEventModal = new bootstrap.Modal(document.getElementById('createEventModal'));
    const editQuotaModal = new bootstrap.Modal(document.getElementById('editQuotaModal'));
    const participantsModal = new bootstrap.Modal(document.getElementById('participantsModal'));
    const paymentProofModal = new bootstrap.Modal(document.getElementById('paymentProofModal'));
    const teamModal = new bootstrap.Modal(document.getElementById('teamModal'));
    let html5QrScanner = null;
    let scannerRunning = false;

    async function loadTeamMembers(eventId) {
        const tbody = document.getElementById('teamMembersTableBody');
        tbody.innerHTML = '<tr><td colspan="3" class="text-center py-3 text-muted small">Memuat daftar petugas...</td></tr>';
        const { ok, payload } = await window.CampusApi.request(`/api/events/${eventId}/organizers`);

        if (!ok) {
            tbody.innerHTML = `<tr><td colspan="3" class="text-danger text-center py-3 small">${window.CampusApi.escapeHtml(payload?.message || 'Gagal memuat tim.')}</td></tr>`;
            return;
        }

        const members = payload?.data || [];
        if (members.length === 0) {
            tbody.innerHTML = '<tr><td colspan="3" class="text-center py-3 text-muted small">Belum ada Co-Organizer atau Gate Scanner yang ditambahkan.</td></tr>';
            return;
        }

        tbody.innerHTML = members.map(m => `
            <tr>
                <td class="ps-3">
                    <div class="fw-semibold small text-dark">${window.CampusApi.escapeHtml(m.name)}</div>
                    <div class="text-muted" style="font-size: 0.75rem;">${window.CampusApi.escapeHtml(m.email)} ${m.organization_name ? `&bull; ${window.CampusApi.escapeHtml(m.organization_name)}` : ''}</div>
                </td>
                <td>
                    <span class="badge badge-editorial ${m.role === 'CO_ORGANIZER' ? 'badge-accent' : 'badge-neutral'} mono-meta">
                        ${window.CampusApi.escapeHtml(m.role.replace('_', ' '))}
                    </span>
                </td>
                <td class="text-end pe-3">
                    <button type="button" class="btn btn-outline-danger btn-sm btn-remove-member" data-user-id="${m.id}" title="Hapus Akses Petugas" aria-label="Hapus Akses Petugas">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                    </button>
                </td>
            </tr>
        `).join('');

        tbody.querySelectorAll('.btn-remove-member').forEach(btn => {
            btn.addEventListener('click', async () => {
                btn.disabled = true;
                const { ok, payload } = await window.CampusApi.request(`/api/events/${eventId}/organizers/${btn.dataset.userId}`, {
                    method: 'DELETE',
                });
                if (ok) {
                    window.CampusApi.showToast('Akses petugas dihapus.', 'success');
                    await loadTeamMembers(eventId);
                } else {
                    btn.disabled = false;
                    window.CampusApi.showToast(payload?.message || 'Gagal menghapus petugas.', 'danger');
                }
            });
        });
    }

    document.getElementById('inviteOrganizerForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const eventId = document.getElementById('teamEventId').value;
        const alertBox = document.getElementById('teamAlert');
        const btn = document.getElementById('btnInviteOrganizer');
        alertBox.classList.add('d-none');
        btn.disabled = true;

        const { ok, payload } = await window.CampusApi.request(`/api/events/${eventId}/organizers`, {
            method: 'POST',
            body: JSON.stringify({
                email: document.getElementById('inviteEmail').value.trim(),
                role: document.getElementById('inviteRole').value,
            }),
        });

        btn.disabled = false;

        if (!ok) {
            const errs = payload?.errors ? Object.values(payload.errors).flat().join(' ') : '';
            alertBox.className = 'alert alert-danger small rounded-3';
            alertBox.textContent = `${payload?.message || 'Gagal mengundang petugas.'} ${errs}`.trim();
            return;
        }

        document.getElementById('inviteEmail').value = '';
        alertBox.className = 'alert alert-success small rounded-3';
        alertBox.textContent = payload?.message || 'Petugas berhasil ditambahkan.';
        await loadTeamMembers(eventId);
    });

    async function loadPendingPayments() {
        const container = document.getElementById('pendingPaymentsTable');
        const badge = document.getElementById('pendingPaymentsCount');
        const { ok, payload } = await window.CampusApi.request('/api/panitia/pending-payments');

        if (!ok) {
            container.innerHTML = `<div class="text-danger text-center py-3 small">${window.CampusApi.escapeHtml(payload?.message || 'Gagal memuat antrean verifikasi.')}</div>`;
            return;
        }

        const tickets = payload?.data || [];
        badge.textContent = `${tickets.length} Menunggu`;

        if (tickets.length === 0) {
            container.innerHTML = '<div class="text-center py-3 text-muted small"><i class="bi bi-check2-all text-success me-1" aria-hidden="true"></i>Tidak ada bukti pembayaran yang menunggu verifikasi.</div>';
            return;
        }

        container.innerHTML = `
            <div class="d-flex flex-column gap-2">
                ${tickets.map(t => `
                    <div class="rounded-3 p-3 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background-color: var(--bg-page); border: 1px solid var(--border-subtle);">
                        <div>
                            <div class="fw-semibold small text-dark">
                                ${window.CampusApi.escapeHtml(t.user?.name || '-')}
                                <span class="mono-meta text-muted fw-normal ms-1" style="font-size: 0.76rem;">(${window.CampusApi.escapeHtml(t.user?.nim || '-')})</span>
                            </div>
                            <div class="small mt-1 d-flex flex-wrap align-items-center gap-2" style="color: var(--text-secondary);">
                                <span>${window.CampusApi.escapeHtml(t.event?.title || '-')}</span>
                                ${window.CampusApi.ticketPriceBadge(t.event?.price)}
                            </div>
                        </div>
                        <button type="button" class="btn btn-brand btn-sm px-3 btn-preview-proof"
                            data-ticket-id="${t.id}"
                            data-proof-url="${window.CampusApi.escapeHtml(t.payment_proof_url || '')}"
                            data-student="${window.CampusApi.escapeHtml(t.user?.name || '-')}"
                            data-meta="${window.CampusApi.escapeHtml(`${t.user?.nim || '-'} • ${t.user?.phone || '-'} • ${t.user?.university || '-'}`)}"
                            data-event="${window.CampusApi.escapeHtml(t.event?.title || '-')}"
                            data-price="${window.CampusApi.escapeHtml(window.CampusApi.formatRupiah(t.event?.price || 0))}"
                            title="Preview Bukti Transfer">
                            <i class="bi bi-eye me-1" aria-hidden="true"></i>Periksa Bukti
                        </button>
                    </div>
                `).join('')}
            </div>
        `;

        container.querySelectorAll('.btn-preview-proof').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('verifyPaymentAlert').classList.add('d-none');
                document.getElementById('verifyRejectionReason').value = '';
                document.getElementById('verifyTicketId').value = btn.dataset.ticketId;
                document.getElementById('verifyProofImage').src = btn.dataset.proofUrl;
                document.getElementById('verifyProofLink').href = btn.dataset.proofUrl;
                document.getElementById('verifyStudentName').textContent = btn.dataset.student;
                document.getElementById('verifyStudentMeta').textContent = btn.dataset.meta;
                document.getElementById('verifyEventTitle').textContent = btn.dataset.event;
                document.getElementById('verifyEventPrice').textContent = `HTM ${btn.dataset.price}`;
                paymentProofModal.show();
            });
        });
    }

    async function handleVerifyPayment(action) {
        const ticketId = document.getElementById('verifyTicketId').value;
        const reason = document.getElementById('verifyRejectionReason').value.trim();
        const alertBox = document.getElementById('verifyPaymentAlert');
        const btnApprove = document.getElementById('btnApprovePayment');
        const btnReject = document.getElementById('btnRejectPayment');

        alertBox.classList.add('d-none');
        btnApprove.disabled = true;
        btnReject.disabled = true;

        const { ok, payload } = await window.CampusApi.request(`/api/tickets/${ticketId}/verify-payment`, {
            method: 'POST',
            body: JSON.stringify({
                action,
                rejection_reason: action === 'reject' && reason !== '' ? reason : null,
            }),
        });

        btnApprove.disabled = false;
        btnReject.disabled = false;

        if (!ok) {
            alertBox.textContent = payload?.message || 'Gagal memproses verifikasi pembayaran.';
            alertBox.classList.remove('d-none');
            return;
        }

        paymentProofModal.hide();
        window.CampusApi.showToast(payload?.message || 'Verifikasi pembayaran berhasil.', action === 'approve' ? 'success' : 'warning');
        await Promise.all([loadEvents(), loadPendingPayments()]);
    }

    document.getElementById('btnApprovePayment').addEventListener('click', () => handleVerifyPayment('approve'));
    document.getElementById('btnRejectPayment').addEventListener('click', () => handleVerifyPayment('reject'));

    async function loadEvents() {
        const container = document.getElementById('panitiaEventsTable');
        const { ok, payload } = await window.CampusApi.request('/api/panitia/events?per_page=50');

        if (!ok) {
            container.innerHTML = `<div class="alert alert-danger rounded-3 mb-0">${window.CampusApi.escapeHtml(payload?.message || 'Gagal memuat event.')}</div>`;
            return;
        }

        const items = payload?.data?.items || [];
        const totalQuota = items.reduce((acc, ev) => acc + ev.total_quota, 0);
        const availableQuota = items.reduce((acc, ev) => acc + ev.available_quota, 0);
        const claimed = totalQuota - availableQuota;

        document.getElementById('kpiTotalEvents').textContent = items.length;
        document.getElementById('kpiTotalQuota').textContent = totalQuota;
        document.getElementById('kpiClaimed').textContent = claimed;
        document.getElementById('kpiAvailable').textContent = availableQuota;

        if (items.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-calendar-plus fs-2 opacity-50 mb-2 d-block" aria-hidden="true"></i>
                    <div class="fw-semibold text-dark mb-1">Belum ada event kampus</div>
                    <div class="small">Klik tombol <strong>Buat Event Baru</strong> di kanan atas untuk memulai.</div>
                </div>
            `;
            return;
        }

        container.innerHTML = items.map(ev => {
            const availPct = ev.total_quota > 0 ? Math.round((ev.available_quota / ev.total_quota) * 100) : 0;
            const isSoldOut = ev.available_quota <= 0;
            const barClass = window.CampusApi.quotaBarClass(ev.available_quota, ev.total_quota);
            const statusLabels = {
                DRAFT: 'Draf',
                PUBLISHED: 'Dibuka',
                CLOSED: 'Ditutup',
                CANCELLED: 'Dibatalkan',
            };
            const statusLabel = statusLabels[ev.status] || ev.status;
            const role = ev.my_organizer_role || 'OWNER';
            const roleBadgeClass = role === 'OWNER'
                ? 'badge-ink'
                : (role === 'CO_ORGANIZER' ? 'badge-accent' : 'badge-neutral');
            const roleLabel = role.replace('_', ' ');
            const isOwner = role === 'OWNER';
            const canExport = role === 'OWNER' || role === 'CO_ORGANIZER';
            const waitlistBadge = ev.waitlist_count > 0
                ? `<span class="badge badge-editorial badge-amber mono-meta" title="Antrean Waiting List">${ev.waitlist_count} antrean</span>`
                : '';

            return `
                <div class="rounded-3 p-3 p-md-4 bg-white" style="border: 1px solid var(--border-subtle);">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge badge-editorial ${roleBadgeClass} mono-meta" style="font-size: 0.66rem;">${window.CampusApi.escapeHtml(roleLabel)}</span>
                            <span class="badge badge-editorial ${isSoldOut ? 'badge-rose' : 'badge-emerald-soft'}">
                                ${isSoldOut ? 'Kuota Habis' : window.CampusApi.escapeHtml(statusLabel)}
                            </span>
                            ${window.CampusApi.ticketPriceBadge(ev.price)}
                            ${waitlistBadge}
                        </div>
                        <div class="d-flex flex-wrap gap-1" role="group" aria-label="Aksi Event">
                            <button type="button" class="btn btn-editorial-outline btn-sm btn-icon-action btn-view-participants" data-id="${ev.id}" data-title="${window.CampusApi.escapeHtml(ev.title)}" data-waitlist="${ev.waitlist_count || 0}" title="Detail &amp; Peserta" aria-label="Detail dan Peserta">
                                <i class="bi bi-people" aria-hidden="true"></i>
                            </button>
                            ${canExport ? `
                                <button type="button" class="btn btn-editorial-outline btn-sm btn-icon-action btn-export-csv" data-id="${ev.id}" data-title="${window.CampusApi.escapeHtml(ev.title)}" title="Export Laporan CSV" aria-label="Export Laporan CSV">
                                    <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>
                                </button>
                            ` : ''}
                            ${isOwner ? `
                                <button type="button" class="btn btn-editorial-outline btn-sm btn-icon-action btn-manage-team" data-id="${ev.id}" data-title="${window.CampusApi.escapeHtml(ev.title)}" title="Kelola Tim Gate" aria-label="Kelola Tim Gate">
                                    <i class="bi bi-person-badge" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="btn btn-editorial-outline btn-sm btn-icon-action btn-edit-quota"
                                    data-id="${ev.id}"
                                    data-title="${window.CampusApi.escapeHtml(ev.title)}"
                                    data-total="${ev.total_quota}"
                                    data-claimed="${ev.claimed_count}"
                                    title="Edit Event"
                                    aria-label="Edit Event">
                                    <i class="bi bi-sliders" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="btn btn-editorial-outline btn-sm btn-icon-action text-danger btn-delete-event"
                                    data-id="${ev.id}"
                                    data-title="${window.CampusApi.escapeHtml(ev.title)}"
                                    title="Hapus Event"
                                    aria-label="Hapus Event">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </button>
                            ` : ''}
                        </div>
                    </div>

                    <h3 class="h6 fw-bold text-dark mb-1">${window.CampusApi.escapeHtml(ev.title)}</h3>
                    <div class="d-flex flex-wrap gap-3 mb-3" style="font-size: 0.8rem; color: var(--text-secondary);">
                        <span class="mono-meta tabular-nums"><i class="bi bi-calendar3 text-muted me-1" aria-hidden="true"></i>${window.CampusApi.formatDate(ev.event_date)}</span>
                        <span><i class="bi bi-geo-alt text-muted me-1" aria-hidden="true"></i>${window.CampusApi.escapeHtml(ev.location)}</span>
                    </div>

                    <div class="rounded-2 p-3" style="background-color: var(--bg-page); border: 1px solid var(--surface-subtle);">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2" style="font-size: 0.78rem;">
                            <span class="mono-meta fw-semibold tabular-nums ${isSoldOut ? 'text-danger' : 'text-dark'}">
                                Sisa Kuota: ${ev.available_quota} / ${ev.total_quota}
                            </span>
                            <span class="mono-meta text-muted tabular-nums">${ev.claimed_count} diklaim (${availPct}% tersisa)</span>
                        </div>
                        <div class="quota-progress">
                            <div class="progress-bar ${barClass}" style="width: ${availPct}%; height: 100%;"></div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        container.querySelectorAll('.btn-manage-team').forEach(btn => {
            btn.addEventListener('click', async () => {
                document.getElementById('teamAlert').classList.add('d-none');
                document.getElementById('teamEventId').value = btn.dataset.id;
                document.getElementById('teamModalTitle').textContent = `Tim Gate / Co-Organizer — ${btn.dataset.title}`;
                teamModal.show();
                await loadTeamMembers(btn.dataset.id);
            });
        });

        container.querySelectorAll('.btn-delete-event').forEach(btn => {
            btn.addEventListener('click', async () => {
                const confirmed = confirm('Yakin ingin menghapus event ini beserta data tiket terkait?');
                if (!confirmed) return;

                btn.disabled = true;
                const { ok, payload } = await window.CampusApi.request(`/api/events/${btn.dataset.id}`, {
                    method: 'DELETE',
                });

                if (!ok) {
                    btn.disabled = false;
                    window.CampusApi.showToast(payload?.message || 'Gagal menghapus event.', 'danger');
                    return;
                }

                window.CampusApi.showToast(payload?.message || 'Event berhasil dihapus.', 'success');
                await Promise.all([loadEvents(), loadPendingPayments()]);
            });
        });

        container.querySelectorAll('.btn-export-csv').forEach(btn => {
            btn.addEventListener('click', async () => {
                btn.disabled = true;

                const { ok, payload } = await window.CampusApi.download(
                    `/api/events/${btn.dataset.id}/export-csv`,
                    `peserta-event-${btn.dataset.id}.csv`,
                );

                btn.disabled = false;

                if (!ok) {
                    window.CampusApi.showToast(payload?.message || 'Gagal mengunduh laporan peserta.', 'danger');
                    return;
                }

                window.CampusApi.showToast('Laporan peserta berhasil diunduh dalam format CSV.', 'success');
            });
        });

        container.querySelectorAll('.btn-edit-quota').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('editQuotaAlert').classList.add('d-none');
                document.getElementById('editEventId').value = btn.dataset.id;
                document.getElementById('editEventTitle').textContent = btn.dataset.title;
                document.getElementById('editEventInfo').textContent = `Tiket sudah diklaim: ${btn.dataset.claimed}. Total kuota baru tidak boleh kurang dari ${btn.dataset.claimed}.`;
                document.getElementById('editTotalQuota').value = btn.dataset.total;
                editQuotaModal.show();
            });
        });

        container.querySelectorAll('.btn-view-participants').forEach(btn => {
            btn.addEventListener('click', async () => {
                const wl = Number(btn.dataset.waitlist || 0);
                document.getElementById('participantsModalTitle').textContent = `Peserta — ${btn.dataset.title}${wl > 0 ? ` (${wl} Waiting List)` : ''}`;
                const pBody = document.getElementById('participantsTableBody');
                pBody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Memuat peserta...</td></tr>';
                participantsModal.show();

                const { ok, payload } = await window.CampusApi.request(`/api/events/${btn.dataset.id}/tickets`);
                if (!ok) {
                    pBody.innerHTML = `<tr><td colspan="6" class="text-danger text-center py-4">${window.CampusApi.escapeHtml(payload?.message || 'Gagal memuat peserta.')}</td></tr>`;
                    return;
                }

                const tickets = payload?.data || [];
                if (tickets.length === 0) {
                    pBody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Belum ada mahasiswa yang mengklaim tiket.</td></tr>';
                    return;
                }

                pBody.innerHTML = tickets.map(t => `
                    <tr>
                        <td class="ps-4">
                            <div class="fw-semibold small text-dark">${window.CampusApi.escapeHtml(t.user?.name || '-')}</div>
                            <div class="text-muted" style="font-size: 0.75rem;"><span class="mono-meta">${window.CampusApi.escapeHtml(t.user?.nim || '-')}</span> &bull; ${window.CampusApi.escapeHtml(t.user?.email || '-')}</div>
                        </td>
                        <td class="small" style="color: var(--text-secondary);">${window.CampusApi.escapeHtml(t.user?.university || '-')}</td>
                        <td class="small mono-meta text-nowrap" style="color: var(--text-secondary);">${window.CampusApi.escapeHtml(t.user?.phone || '-')}</td>
                        <td><code class="small ticket-code-mono text-dark">${window.CampusApi.escapeHtml(t.ticket_code)}</code></td>
                        <td><span class="badge badge-editorial ${t.status === 'CHECKED_IN' ? 'badge-emerald' : 'badge-ink'}">${t.status === 'CHECKED_IN' ? 'Sudah Check-In' : 'Tiket Aktif'}</span></td>
                        <td class="pe-4 small mono-meta text-muted text-nowrap">${t.checked_in_at ? window.CampusApi.formatDate(t.checked_in_at) : '-'}</td>
                    </tr>
                `).join('');
            });
        });
    }

    // Jenis tiket: Gratis (Free) atau Berbayar (HTM)
    const evTicketFree = document.getElementById('evTicketFree');
    const evTicketPaid = document.getElementById('evTicketPaid');
    const evPriceWrapper = document.getElementById('evPriceWrapper');
    const evPriceInput = document.getElementById('evPrice');
    const evPaymentInfoInput = document.getElementById('evPaymentInfo');

    function syncTicketPriceVisibility() {
        const isPaid = evTicketPaid.checked;
        evPriceWrapper.classList.toggle('d-none', !isPaid);
        evPaymentInfoInput.required = isPaid;
    }

    evTicketFree.addEventListener('change', syncTicketPriceVisibility);
    evTicketPaid.addEventListener('change', syncTicketPriceVisibility);
    syncTicketPriceVisibility();

    // Create Event
    document.getElementById('createEventForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const alertBox = document.getElementById('createEventAlert');
        const btn = document.getElementById('btnCreateEvent');
        alertBox.classList.add('d-none');
        btn.disabled = true;

        const isPaid = evTicketPaid.checked;
        const price = isPaid
            ? Math.max(0, parseInt(evPriceInput.value, 10) || 0)
            : 0;
        const paymentInfo = isPaid ? evPaymentInfoInput.value.trim() : null;

        if (isPaid && price < 1) {
            alertBox.className = 'alert alert-danger small rounded-3';
            alertBox.textContent = 'Nominal HTM wajib diisi minimal Rp 1 untuk tiket berbayar.';
            btn.disabled = false;
            return;
        }

        if (isPaid && !paymentInfo) {
            alertBox.className = 'alert alert-danger small rounded-3';
            alertBox.textContent = 'Info rekening / metode pembayaran wajib diisi untuk tiket berbayar.';
            btn.disabled = false;
            return;
        }

        const formData = new FormData();
        formData.append('title', document.getElementById('evTitle').value.trim());
        const desc = document.getElementById('evDescription').value.trim();
        if (desc) formData.append('description', desc);
        formData.append('event_date', document.getElementById('evDate').value);
        formData.append('location', document.getElementById('evLocation').value.trim());
        formData.append('total_quota', String(parseInt(document.getElementById('evQuota').value, 10)));
        formData.append('price', String(price));
        if (paymentInfo) formData.append('payment_info', paymentInfo);
        const bannerInput = document.getElementById('evBannerImage');
        if (bannerInput?.files && bannerInput.files.length > 0) {
            formData.append('banner_image', bannerInput.files[0]);
        }

        const { ok, payload } = await window.CampusApi.request('/api/events', {
            method: 'POST',
            body: formData,
        });

        btn.disabled = false;

        if (!ok) {
            const errs = payload?.errors ? Object.values(payload.errors).flat().join(' ') : '';
            alertBox.className = 'alert alert-danger small rounded-3';
            alertBox.textContent = `${payload?.message || 'Gagal membuat event.'} ${errs}`.trim();
            return;
        }

        e.target.reset();
        document.getElementById('evQuota').value = 50;
        evTicketFree.checked = true;
        evPriceInput.value = 0;
        syncTicketPriceVisibility();
        createEventModal.hide();
        window.CampusApi.showToast('Event baru berhasil dibuat!', 'success');
        await loadEvents();
    });

    // Update Quota & Optional Banner
    document.getElementById('editQuotaForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const alertBox = document.getElementById('editQuotaAlert');
        const eventId = document.getElementById('editEventId').value;
        const newQuota = parseInt(document.getElementById('editTotalQuota').value, 10);
        const editBannerInput = document.getElementById('editBannerImage');
        alertBox.classList.add('d-none');

        const hasBannerFile = editBannerInput?.files && editBannerInput.files.length > 0;
        let response;

        if (hasBannerFile) {
            const formData = new FormData();
            formData.append('total_quota', String(newQuota));
            formData.append('banner_image', editBannerInput.files[0]);
            response = await window.CampusApi.request(`/api/events/${eventId}`, {
                method: 'POST',
                body: formData,
            });
        } else {
            response = await window.CampusApi.request(`/api/events/${eventId}`, {
                method: 'PUT',
                body: JSON.stringify({ total_quota: newQuota }),
            });
        }

        const { ok, payload } = response;

        if (!ok) {
            const errs = payload?.errors ? Object.values(payload.errors).flat().join(' ') : '';
            alertBox.textContent = `${payload?.message || 'Gagal memperbarui event.'} ${errs}`.trim();
            alertBox.classList.remove('d-none');
            return;
        }

        if (editBannerInput) editBannerInput.value = '';
        editQuotaModal.hide();
        window.CampusApi.showToast('Event berhasil diperbarui.', 'success');
        await loadEvents();
    });

    // Check-In QR Validation
    async function submitCheckIn(ticketCode) {
        const resultBox = document.getElementById('checkInResult');
        const btn = document.getElementById('btnCheckIn');
        btn.disabled = true;

        const { ok, payload } = await window.CampusApi.request('/api/tickets/check-in', {
            method: 'POST',
            body: JSON.stringify({ ticket_code: ticketCode }),
        });

        btn.disabled = false;

        if (ok) {
            const ticket = payload.data;
            resultBox.className = 'alert alert-success rounded-3 mb-0';
            resultBox.innerHTML = `
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-patch-check-fill fs-4" aria-hidden="true"></i>
                    <div>
                        <div class="fw-bold small">CHECK-IN BERHASIL</div>
                        <div class="small">Peserta: <strong>${window.CampusApi.escapeHtml(ticket.user?.name || '-')}</strong> (<span class="mono-meta">${window.CampusApi.escapeHtml(ticket.user?.nim || '-')}</span>)</div>
                        <div class="small">Event: ${window.CampusApi.escapeHtml(ticket.event?.title || '-')}</div>
                        <div class="small mono-meta opacity-75">Waktu: ${window.CampusApi.formatDate(ticket.checked_in_at)}</div>
                    </div>
                </div>
            `;
            window.CampusApi.showToast('Check-in tiket berhasil!', 'success');
        } else {
            const prevTime = payload?.errors?.checked_in_at?.[0];
            resultBox.className = 'alert alert-danger rounded-3 mb-0';
            resultBox.innerHTML = `
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-x-octagon-fill fs-4" aria-hidden="true"></i>
                    <div>
                        <div class="fw-bold small">VALIDASI DITOLAK</div>
                        <div class="small">${window.CampusApi.escapeHtml(payload?.message || 'Tiket tidak valid.')}</div>
                        ${prevTime ? `<div class="small mt-1">Sudah check-in pada: <strong class="mono-meta">${window.CampusApi.formatDate(prevTime)}</strong></div>` : ''}
                    </div>
                </div>
            `;
            window.CampusApi.showToast(payload?.message || 'Check-in ditolak.', 'danger');
        }
    }

    document.getElementById('checkInForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const code = document.getElementById('ticketCodeInput').value.trim();
        if (!code) return;
        await submitCheckIn(code);
    });

    // Camera QR Scanner (html5-qrcode)
    const btnToggleScanner = document.getElementById('btnToggleScanner');
    const qrReaderWrapper = document.getElementById('qrReaderWrapper');

    async function stopScanner() {
        if (html5QrScanner && scannerRunning) {
            try {
                await html5QrScanner.stop();
                await html5QrScanner.clear();
            } catch {}
        }
        scannerRunning = false;
        qrReaderWrapper.classList.add('d-none');
        btnToggleScanner.innerHTML = '<i class="bi bi-camera-video me-1" aria-hidden="true"></i>Kamera';
    }

    btnToggleScanner.addEventListener('click', async () => {
        if (scannerRunning) {
            await stopScanner();
            return;
        }

        qrReaderWrapper.classList.remove('d-none');
        btnToggleScanner.innerHTML = '<i class="bi bi-stop-circle me-1" aria-hidden="true"></i>Tutup';

        html5QrScanner = new Html5Qrcode('qrReader');
        try {
            await html5QrScanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                async (decodedText) => {
                    document.getElementById('ticketCodeInput').value = decodedText;
                    await stopScanner();
                    await submitCheckIn(decodedText);
                },
            );
            scannerRunning = true;
        } catch (err) {
            qrReaderWrapper.classList.add('d-none');
            btnToggleScanner.innerHTML = '<i class="bi bi-camera-video me-1" aria-hidden="true"></i>Kamera';
            window.CampusApi.showToast('Kamera tidak tersedia atau izin ditolak. Gunakan input manual.', 'warning');
        }
    });

    document.getElementById('btnRefreshPanitia').addEventListener('click', () => {
        loadEvents();
        loadPendingPayments();
    });

    await Promise.all([loadEvents(), loadPendingPayments()]);
});
</script>
@endpush
