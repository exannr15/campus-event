# Campus Event & Ticket System

Sistem Manajemen Event Kampus dan Distribusi E-Ticket berbasis QR Code menggunakan **Laravel 13 (PHP 8.3+)**, **MySQL 8.0+ (InnoDB)**, **Laravel Sanctum**, dan **Blade + Bootstrap 5** dengan **Strict 3-Tier Architecture** serta **Multi-Tenancy Data Isolation**.

---

## Fitur Utama & Status Implementasi

- [x] **Arsitektur 3-Tier** (Blade + Bootstrap 5 → REST API JSON → Service Layer → MySQL InnoDB)
- [x] **Multi-Tenancy / Data Isolation Panitia:** Setiap Panitia/BEM/Fakultas hanya dapat melihat, mengelola, mengekspor CSV, dan memvalidasi check-in QR untuk acara miliknya sendiri (`user_id`).
- [x] **The 30% Hard Problem (Anti-Overselling):** Klaim e-ticket *concurrency-safe* menggunakan `DB::transaction()` + **Pessimistic Row-Level Locking (`->lockForUpdate()`)** + constraint fisik `UNSIGNED INT` & `UNIQUE(user_id, event_id)` di MySQL InnoDB.
- [x] **Single-Use QR Check-In:** Tiket hanya bisa di-check-in 1 kali (`CLAIMED` → `CHECKED_IN`); scan ulang / double-scan otomatis ditolak (`HTTP 409 Conflict`).
- [x] **Pembatalan Tiket & Pengembalian Kuota:** Mahasiswa dapat membatalkan tiket `CLAIMED` (`POST /api/tickets/{ticket}/cancel`) dengan `lockForUpdate()` yang mengembalikan `available_quota` (`+1`).
- [x] **Ekspor Laporan Peserta ke CSV:** Panitia pemilik event dapat mengunduh laporan peserta lengkap (Nama, Asal Universitas, NIM, Email, Nomor HP, Kode Tiket, Status Kehadiran, Waktu Check-In).
- [x] **Pencarian & Filter Katalog Event:** Pencarian judul/lokasi, filter jenis tiket (**Gratis** / **Berbayar HTM**), dan filter **Kuota Tersedia**.
- [x] **Boarding Pass E-Ticket & Cetak / Simpan PDF:** Kartu tiket digital modern dengan QR Code (`qrcodejs`) serta tombol **Cetak / Simpan PDF** (`@media print`).
- [x] **Kelola Profil & Ubah Kata Sandi:** Modal **Profil Saya** pada Navbar (`GET/PUT /api/profile` & `PUT /api/profile/password`).
- [x] **Security Hardening Menyeluruh:**
  - `EventPolicy` & `TicketPolicy` (Anti-IDOR, menolak akses lintas akun dengan `HTTP 403`).
  - **Login Rate Limiting & Account Lockout:** Maksimal 5 percobaan gagal per email+IP, terkunci 60 detik (`HTTP 429`) lengkap dengan *live countdown timer* di halaman Login.
  - **Strict Anti-Random-Character Validation:** Validasi regex ketat untuk Nama, Email TLD, NIM (6–15 digit), Nomor HP Indonesia, Universitas, Organisasi, serta kekuatan kata sandi (`min:8`, huruf besar, huruf kecil, angka).
  - **Security HTTP Headers Middleware:** `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, dan `Permissions-Policy`.
  - **Anti-XSS & Mass-Assignment Protection:** Sanitasi tag HTML di FormRequest & `#[Fillable]` ketat pada seluruh Model, serta halaman error kustom `404` dan `403`.

---

## Arsitektur 3-Tier

| Tier | Lapisan | Teknologi & Tanggung Jawab |
| :--- | :--- | :--- |
| **Tier 1** | **Client App (Presentation)** | Laravel Blade + Bootstrap 5 (`Plus Jakarta Sans`, `Inter`, `JetBrains Mono`) + Fetch API (`localStorage` Sanctum Bearer Token) + `qrcodejs` & `html5-qrcode`. Murni REST API consumer tanpa mutasi Eloquent langsung. |
| **Tier 2** | **Business Logic (MVC REST API)** | Thin Controllers (`AuthController`, `EventController`, `TicketController`, `ProfileController`), FormRequest Validation + XSS Sanitization, **Service Layer** (`EventService`, `TicketService`, `ProfileService`), Policies (`EventPolicy`, `TicketPolicy`), Domain Exceptions, dan API Resources berformat JSON standar (`status`, `message`, `data` / `errors`). |
| **Tier 3** | **Relational Database** | MySQL **InnoDB** (`users`, `events`, `tickets`, `personal_access_tokens`) dengan `UNSIGNED INT` pada `available_quota` & `price`, `CHECK (available_quota <= total_quota)`, `UNIQUE(user_id, event_id)`, dan `UNIQUE(ticket_code)`. |

Dokumentasi spesifikasi proyek:
- [REQUIREMENTS.md](REQUIREMENTS.md) | [ARCHITECTURE.md](ARCHITECTURE.md) | [RULES.md](RULES.md) | [TASKS.md](TASKS.md)

---

## Panduan Instalasi (Laragon / Lokal)

### Prasyarat
- PHP 8.3+ (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `curl`)
- Composer 2.x
- MySQL 8.0+ (InnoDB) — mis. melalui **Laragon**

### Langkah Setup
```bash
# 1. Install dependencies
composer install

# 2. Salin konfigurasi environment & generate APP_KEY
cp .env.example .env
php artisan key:generate

# 3. Pastikan database MySQL `campus_event_db` (dan `campus_event_db_test` untuk PHPUnit) sudah dibuat
#    Lalu jalankan migrasi + seeder:
php artisan migrate:fresh --seed

# 4. Jalankan server pengembangan (atau buka via Virtual Host Laragon)
php artisan serve
```

Akses aplikasi di `http://127.0.0.1:8000` atau `http://campus-event-system.test`.

---

## Kredensial Demo (Database Seeder)

| Role | Email | Password | Organisasi / Universitas |
| :--- | :--- | :--- | :--- |
| **Panitia 1** | `panitia@gmail.com` | `password123` | BEM Universitas Nusantara (2 event: *Konser Kampus 2026* kuota 5 & *Seminar Nasional AI*) |
| **Panitia 2** | `panitia2@gmail.com` | `password123` | BEM Fakultas Teknik (2 event: *Workshop Cloud & DevOps* & *Tech Expo*) |
| **Mahasiswa (1–20)** | `mahasiswa1@gmail.com` s.d. `mahasiswa20@gmail.com` | `password123` | Universitas Nusantara (NIM `20260001`–`20260020`) |

---

## Ringkasan Endpoint REST API (`/api/*`)

| Method | Endpoint | Auth / Role | Deskripsi |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | Public (`throttle:auth`) | Registrasi dinamis Mahasiswa / Panitia dengan validasi ketat |
| `POST` | `/api/login` | Public (Lockout 5x/60s) | Login + Sanctum Bearer Token (kedaluwarsa 120 menit) |
| `POST` | `/api/logout` | Sanctum | Revoke token aktif |
| `GET` | `/api/me` | Sanctum | Profil ringkas user terautentikasi |
| `GET` | `/api/profile` | Sanctum | Detail profil pengguna |
| `PUT` | `/api/profile` | Sanctum | Perbarui profil sesuai peran |
| `PUT` | `/api/profile/password` | Sanctum | Ganti kata sandi (wajib verifikasi `current_password`) |
| `GET` | `/api/events` | Public | Katalog event semua panitia (`search`, `ticket_type`, `quota_status`) |
| `GET` | `/api/events/{event}` | Public | Detail event & sisa kuota |
| `GET` | `/api/panitia/events` | Sanctum (`panitia`) | Daftar event khusus milik panitia yang login (Multi-Tenancy) |
| `POST` | `/api/events` | Sanctum (`panitia`) | Buat event baru (`available_quota = total_quota`) |
| `PUT/PATCH` | `/api/events/{event}` | Sanctum (`panitia` owner) | Update event & kuota aman (`lockForUpdate`) |
| `DELETE` | `/api/events/{event}` | Sanctum (`panitia` owner) | Hapus / batalkan event milik panitia |
| `GET` | `/api/events/{event}/tickets` | Sanctum (`panitia` owner) | Daftar peserta event milik panitia |
| `GET` | `/api/events/{event}/export-csv` | Sanctum (`panitia` owner) | Unduh laporan peserta dalam format CSV (UTF-8 BOM) |
| `POST` | `/api/events/{event}/claim` | Sanctum (`mahasiswa`, `throttle:tickets`) | **Klaim e-ticket (Concurrency-safe `201` / `409`)** |
| `GET` | `/api/my-tickets` | Sanctum (`mahasiswa`) | Daftar e-ticket milik mahasiswa |
| `GET` | `/api/tickets/{ticket}` | Sanctum (owner) | Detail tiket (dilindungi `TicketPolicy` anti-IDOR) |
| `POST` | `/api/tickets/{ticket}/cancel` | Sanctum (`mahasiswa` owner) | Batalkan tiket `CLAIMED` & kembalikan kuota `+1` |
| `POST` | `/api/tickets/check-in` | Sanctum (`panitia` owner, `throttle:tickets`) | **Validasi Check-In QR single-use (`200` / `403` / `404` / `409`)** |

---

## Pengujian Otomatis & Stress Test Konkurensi

```bash
# 1. Jalankan seluruh Automated Feature & Security Tests (MySQL InnoDB)
php artisan test

# 2. Verifikasi standar kode PSR-12 (Laravel Pint)
php vendor/bin/pint --test

# 3. Jalankan Stress Test Konkurensi Paralel (20 atau 100 request vs 5 kuota)
php artisan test:concurrency --url=http://127.0.0.1:8000 --requests=20 --quota=5
php artisan test:concurrency --url=http://127.0.0.1:8000 --requests=100 --quota=5
```
