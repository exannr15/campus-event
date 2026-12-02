# TASKS — Campus Event & Ticket System

> **Proyek:** Final Project UAS — Campus Event & Ticket System  
> **Referensi:** [REQUIREMENTS.md](file:///c:/laragon/www/campus-event-system/REQUIREMENTS.md) | [ARCHITECTURE.md](file:///c:/laragon/www/campus-event-system/ARCHITECTURE.md) | [RULES.md](file:///c:/laragon/www/campus-event-system/RULES.md)

Checklist implementasi bertahap berikut disusun agar pembangunan berjalan terstruktur sesuai **Arsitektur 3-Tier** dan siap diverifikasi terhadap **The 30% Hard Problem**.

## Ringkasan Status

- [x] **Fase 1** — Setup Database, Migrasi & Seeder
- [x] **Fase 2** — Autentikasi Laravel Sanctum (Role Mahasiswa & Panitia)
- [x] **Fase 3** — Service Layer & API Routes
- [x] **Fase 4** — Klien App (Blade + Bootstrap 5 + QR Code)
- [x] **Fase 5** — Pengujian Konkurensi & Final Verifikasi
- [x] **Fase 6** — Penyempurnaan Bahasa Antarmuka Indonesia yang Ramah Pengguna
- [x] **Fase 7** — Harga Tiket Masuk (HTM) & Email Pribadi
- [x] **Fase 8** — Penyempurnaan: Pembatalan Tiket, Ekspor CSV & Filter Event

---

## Fase 1: Setup Database, Migrasi & Seeder

- [x] **1.1 Konfigurasi Koneksi MySQL InnoDB**
  - Pastikan `.env` mengarah ke database MySQL (`DB_CONNECTION=mysql`, `DB_DATABASE=campus_event_db`) dan `config/database.php` menggunakan `'strict' => true` serta `'engine' => 'InnoDB'`.
- [x] **1.2 Buat PHP 8.3 Backed Enums**
  - Buat `app/Enums/UserRole.php` (`mahasiswa`, `panitia`).
  - Buat `app/Enums/EventStatus.php` (`DRAFT`, `PUBLISHED`, `CLOSED`, `CANCELLED`).
  - Buat `app/Enums/TicketStatus.php` (`CLAIMED`, `CHECKED_IN`).
- [x] **1.3 Buat & Perbarui Migrasi Skema ERD (Tier 3)**
  - Buat migrasi penambahan kolom pada tabel `users`: `nim` (`VARCHAR(32)` unique nullable) dan `role` (`ENUM('mahasiswa','panitia')` default `'mahasiswa'`, indexed).
  - Buat migrasi tabel `events` (`engine = 'InnoDB'`): `id`, `title`, `description`, `event_date` (indexed), `location`, `total_quota` (`INT UNSIGNED`), **`available_quota` (`INT UNSIGNED`)**, `status` (`ENUM`), `created_by` (FK -> `users.id`), `timestamps`, serta constraint `CHECK (total_quota >= 1 AND available_quota <= total_quota)`.
  - Buat migrasi tabel `tickets` (`engine = 'InnoDB'`): `id`, `ticket_code` (`VARCHAR(64)` `UNIQUE`), `user_id` (FK -> `users.id`), `event_id` (FK -> `events.id`), `status` (`ENUM('CLAIMED','CHECKED_IN')` default `'CLAIMED'`), `checked_in_at` (nullable), `checked_in_by` (nullable FK -> `users.id`), `timestamps`, `UNIQUE(user_id, event_id)`, dan index `(event_id, status)`.
- [x] **1.4 Implementasi Eloquent Models & Factories**
  - Lengkapi `app/Models/User.php`, `app/Models/Event.php`, dan `app/Models/Ticket.php` dengan `#[Fillable]` eksplisit, casting Enum/datetime, dan relasi (`createdEvents`, `tickets`, `creator`, `event`, `user`, `checkedInBy`).
  - Buat `EventFactory`, `TicketFactory`, dan perbarui `UserFactory` untuk mendukung automated testing & stress test.
- [x] **1.5 Buat Database Seeder & Verifikasi Migrasi**
  - Buat `DatabaseSeeder` berisi 1 akun **Panitia** (`panitia@gmail.com`), 20 akun **Mahasiswa** (`mahasiswa1@gmail.com` s.d. `mahasiswa20@gmail.com`), dan 1 Event **Konser Kampus 2026** berkuota **`5` (`total_quota = 5`, `available_quota = 5`, `price = 0` / gratis)**.
  - Jalankan `php artisan migrate:fresh --seed` dan verifikasi struktur tabel, tipe `UNSIGNED`, serta *Foreign Key/Unique Constraints* di MySQL.

---

## Fase 2: Autentikasi Laravel Sanctum (Role Mahasiswa & Panitia)

- [x] **2.1 Instalasi & Konfigurasi Laravel Sanctum**
  - Install Laravel Sanctum (`php artisan install:api`), jalankan migrasi `personal_access_tokens`, dan tambahkan trait `HasApiTokens` pada model `User`.
- [x] **2.2 Standarisasi Format Respons JSON & Global Exception Handler**
  - Buat trait `ApiResponse` (`app/Support/ApiResponse.php`) dengan format konsisten: `status` (`"success"` / `"error"`), `message`, `data` / `errors`.
  - Konfigurasikan `bootstrap/app.php` agar seluruh exception API (`ValidationException` -> `422`, `AuthenticationException` -> `401`, `AuthorizationException` -> `403`, `ModelNotFoundException` -> `404`) selalu dirender dalam format JSON standar.
- [x] **2.3 Middleware Otorisasi Role (RBAC)**
  - Buat middleware `app/Http/Middleware/EnsureUserHasRole.php` untuk memvalidasi role pengguna (`mahasiswa` / `panitia`) dan mengembalikan HTTP `403 Forbidden` jika tidak berwenang.
  - Daftarkan alias middleware `role` di `bootstrap/app.php`.
- [x] **2.4 Endpoint Autentikasi REST API (`/api/register`, `/api/login`, `/api/logout`, `/api/me`)**
  - Buat FormRequest `RegisterRequest` dan `LoginRequest`.
  - Buat `UserResource` untuk menyembunyikan password/field internal.
  - Buat `AuthController` (`register`, `login`, `me`, `logout`) yang menerbitkan dan mencabut Sanctum Bearer Token.
  - Daftarkan route auth di `routes/api.php` dan verifikasi dengan automated Feature Tests (`AuthApiTest`).

---

## Fase 3: Service Layer (`TicketService` dengan `lockForUpdate()`, `EventService`) & API Routes

- [x] **3.1 Buat Domain Exceptions**
  - Buat base `DomainException` dan turunannya di `app/Exceptions/`:
    - `QuotaExhaustedException` (HTTP `409`, `QUOTA_EXHAUSTED`)
    - `DuplicateTicketClaimException` (HTTP `409`, `DUPLICATE_TICKET_CLAIM`)
    - `EventNotClaimableException` (HTTP `409`, `EVENT_NOT_CLAIMABLE`)
    - `TicketAlreadyCheckedInException` (HTTP `409`, `TICKET_ALREADY_CHECKED_IN`)
    - `TicketNotFoundException` (HTTP `404`, `TICKET_NOT_FOUND`)
    - `InvalidQuotaAdjustmentException` (HTTP `422`, `INVALID_QUOTA_ADJUSTMENT`)
- [x] **3.2 Implementasi `EventService` (`app/Services/EventService.php`)**
  - `listEvents` (paginated + pencarian + filter status), `getEventById`, `getEventTickets`.
  - `createEvent(int $creatorId, array $data): Event` (otomatis set `available_quota = total_quota`).
  - `updateEvent(int $eventId, array $data): Event` (gunakan `DB::transaction()` + `lockForUpdate()` saat mengubah `total_quota`, tolak jika `new_total_quota < claimed_count` dengan `422`, hitung ulang `available_quota`).
- [x] **3.3 Implementasi `TicketService` (`app/Services/TicketService.php`)**
  - **`claimTicket(int $userId, int $eventId): Ticket`** (Solusi The 30% Hard Problem):
    - Jalankan dalam `DB::transaction(fn () => ..., attempts: 3)`.
    - Kunci baris event menggunakan `Event::query()->where('id', $eventId)->lockForUpdate()->firstOrFail()`.
    - Validasi `status === EventStatus::PUBLISHED`, belum pernah diklaim mahasiswa yang sama (`409`), dan `available_quota > 0` (jika habis, lempar `QuotaExhaustedException` -> `409`).
    - Kurangi kuota secara atomik (`$event->decrement('available_quota')`).
    - Generate `ticket_code` unik non-sequential (`'EVT-' . Str::uuid()`) dan buat record `tickets` berstatus `CLAIMED`.
    - Tangkap `UniqueConstraintViolationException` sebagai proteksi lapis kedua -> lempar `DuplicateTicketClaimException` (`409`).
  - **`checkInTicket(string $ticketCode, ?int $panitiaId = null): Ticket`** (Single-Use QR Validation):
    - Jalankan dalam `DB::transaction()` + `Ticket::query()->with(['event', 'user'])->where('ticket_code', $ticketCode)->lockForUpdate()->first()`.
    - Lempar `TicketNotFoundException` (`404`) jika tidak ditemukan.
    - Jika `status === TicketStatus::CHECKED_IN`, lempar `TicketAlreadyCheckedInException` (`409` dengan info `checked_in_at`).
    - Update `status = TicketStatus::CHECKED_IN`, `checked_in_at = now()`, `checked_in_by = $panitiaId`.
  - **`getUserTickets(int $userId)`** untuk daftar e-ticket mahasiswa.
- [x] **3.4 Buat FormRequests & API Resources**
  - FormRequests: `StoreEventRequest`, `UpdateEventRequest`, `ClaimTicketRequest`, `CheckInTicketRequest`.
  - API Resources: `EventResource` (menyertakan `total_quota`, `available_quota`, `claimed_count`, `status`), `TicketResource` (menyertakan `ticket_code`, `status`, `claimed_at`, `checked_in_at`, relasi `event` & `user`).
- [x] **3.5 Buat Thin API Controllers & Daftarkan Routes (`/api/*`)**
  - Buat `EventController` dan `TicketController` di `app/Http/Controllers/Api/` — **nol query mutasi kuota di Controller**.
  - Daftarkan seluruh endpoint di `routes/api.php` dengan proteksi `auth:sanctum` dan middleware `role:panitia` / `role:mahasiswa`, lalu verifikasi via `php artisan route:list --path=api` & `EventAndTicketApiTest`.

---

## Fase 4: Klien App (Antarmuka Blade + Bootstrap 5 untuk Mahasiswa & Panitia + QR Code)

- [x] **4.1 Setup Shell Routing & Layout Bootstrap 5**
  - Buat `PageController` (`app/Http/Controllers/Web/PageController.php`) dan `routes/web.php` (`/`, `/login`, `/register`, `/mahasiswa/dashboard`, `/panitia/dashboard`) yang **hanya merender view Blade** tanpa mutasi database.
  - Buat layout `resources/views/layouts/app.blade.php` dengan Bootstrap 5 (CDN), navbar dinamis sesuai role (`mahasiswa` / `panitia`), notifikasi toast, dan utilitas JS `window.CampusApi` (Fetch API dengan Sanctum Bearer Token di `localStorage` & parser JSON standar).
  - Buat halaman katalog publik `resources/views/home.blade.php` yang mengonsumsi `GET /api/events`.
- [x] **4.2 Halaman Autentikasi (Login & Register)**
  - Buat view `resources/views/auth/login.blade.php` (termasuk tombol **Quick Demo Login** untuk `panitia@gmail.com` & `mahasiswa1@gmail.com`) dan `resources/views/auth/register.blade.php` yang menembak `POST /api/login` & `POST /api/register`.
- [x] **4.3 Antarmuka Mahasiswa (`mahasiswa`)**
  - Buat halaman `resources/views/mahasiswa/dashboard.blade.php`:
    - Katalog Event real-time (`GET /api/events`) dengan sisa kuota (`available_quota / total_quota`) dan tombol **"Klaim E-Ticket"** (`POST /api/events/{id}/claim`, menangani `201 Created` & `409 Conflict`).
    - Bagian **"Tiket Saya"** (`GET /api/my-tickets`) lengkap dengan status badge (`CLAIMED` / `CHECKED_IN`), salin kode tiket, dan render **QR Code** otomatis + modal perbesar menggunakan `qrcodejs` via CDN.
- [x] **4.4 Antarmuka Panitia BEM/Fakultas (`panitia`)**
  - Buat halaman `resources/views/panitia/dashboard.blade.php`:
    - Form Buat Event Baru (`POST /api/events`), tabel daftar event & statistik kuota, modal Ubah Kuota (`PUT /api/events/{id}`), dan modal Daftar Peserta (`GET /api/events/{id}/tickets`).
    - Fitur **Validasi Check-In QR Code** (`html5-qrcode` kamera + input manual `ticket_code`) yang menembak `POST /api/tickets/check-in` dengan feedback instan Hijau (`200 OK` Valid) atau Merah (`409 Conflict` Sudah Digunakan / `404` Tidak Ditemukan).

---

## Fase 5: Pengujian Konkurensi (Stress Test 100 Request Paralel) & Final Verifikasi

- [x] **5.1 Automated Feature & Unit Tests (PHPUnit)**
  - Buat `AuthApiTest`: register, login, logout, token protection (`401`), dan RBAC cross-role (`403`).
  - Buat `EventAndTicketApiTest` & `WebPagesTest`: CRUD event oleh Panitia, validasi penolakan pengurangan `total_quota` di bawah tiket terbit (`422`), blokir akses lintas-role (`403`), dan render seluruh halaman Blade.
  - Buat `TicketConcurrencyAndCheckInTest`: klaim sukses (`201`), kuota berkurang akurat, tolak klaim ganda user yang sama (`409`), tolak saat `available_quota = 0` (`409`), dan validasi QR Check-In (`200 OK` -> `CHECKED_IN`, scan ulang -> `409 Conflict`).
- [x] **5.2 Uji Konkurensi / Stress Test Paralel (The 30% Hard Problem)**
  - Buat Artisan Command `php artisan test:concurrency` (`app/Console/Commands/ConcurrencyStressTest.php`) menggunakan `Http::pool()` yang:
    1. Menyiapkan 1 event dengan `total_quota = 5` & `available_quota = 5` serta N akun mahasiswa (20 atau 100) dengan token Sanctum aktif.
    2. Mengirimkan **request `POST /api/events/{id}/claim` secara bersamaan (paralel)** dan memverifikasi hasil terhadap MySQL InnoDB:
       - [x] Tepat **5** respons **HTTP `201 Created`**.
       - [x] Tepat **15** (untuk 20 req) / **95** (untuk 100 req) respons **HTTP `409 Conflict`**.
       - [x] **0** respons **HTTP `500 Internal Server Error`**.
       - [x] Di database MySQL: `events.available_quota === 0` (tidak pernah minus) dan `COUNT(tickets) === 5`.
- [x] **5.3 Uji Konkurensi Check-in QR (Concurrent Double-Scan)**
  - Terintegrasi dalam `php artisan test:concurrency`: mengirim 5 request check-in paralel untuk 1 `ticket_code` yang sama dan memverifikasi tepat **1** respons **`200 OK`** serta **4** respons **`409 Conflict`**.
- [x] **5.4 Audit Arsitektur, Code Style & Dokumentasi Final**
  - Jalankan `./vendor/bin/pint --test` untuk memastikan 100% kepatuhan PSR-12.
  - Audit seluruh file di `app/Http/Controllers/` dan `resources/views/`: pastikan **tidak ada** query mutasi kuota (`decrement`, `update`, `create`, `DB::transaction`) di luar Service Layer.
  - Jalankan `php artisan test` dan pastikan seluruh test suite lulus 100%.
  - Perbarui `README.md` dengan panduan instalasi, akun demo Panitia & Mahasiswa, daftar endpoint utama, serta cara menjalankan pengujian konkurensi.

---

## Fase 6: Fitur Penyempurnaan (Cancel Ticket, Export CSV & Filter Katalog)

- [x] **6.1 Pembatalan Tiket oleh Mahasiswa (`POST /api/tickets/{ticket}/cancel`)**
  - Tambahkan `TicketCannotBeCancelledException` (HTTP `409 Conflict`) dan method `TicketService::cancelTicket(int $userId, int $ticketId)` dengan `DB::transaction()` + `lockForUpdate()` pada tiket dan event, proteksi kepemilikan (`403`), penolakan jika sudah `CHECKED_IN` (`409`), penghapusan tiket agar dapat klaim ulang, serta pengembalian `available_quota` (`+1`).
  - Tambahkan tombol **"Batalkan Tiket"** dengan dialog konfirmasi pada kartu tiket aktif di `resources/views/mahasiswa/dashboard.blade.php`.
- [x] **6.2 Ekspor Laporan Peserta Event ke CSV (`GET /api/events/{event}/export-csv`)**
  - Tambahkan `EventService::getEventExportData()` dan `EventController::exportCsv()` (khusus role `panitia`) untuk men-stream file CSV UTF-8 BOM berisi: `No`, `Nama Mahasiswa`, `NIM`, `Email`, `Kode Tiket`, `Status Kehadiran`, `Waktu Check-In`.
  - Tambahkan tombol **"Export CSV"** pada setiap baris event di `resources/views/panitia/dashboard.blade.php`.
- [x] **6.3 Pencarian & Filter Event (Judul/Lokasi, Gratis/Berbayar, Kuota Tersedia)**
  - Dukung parameter `search`, `ticket_type` (`free`/`paid`), dan `quota_status` (`available`) di `EventService::listEvents()` dan `EventController::index()`.
  - Terapkan input pencarian dan dropdown filter pada Katalog (`resources/views/home.blade.php`) dan Dashboard Mahasiswa (`resources/views/mahasiswa/dashboard.blade.php`).
- [x] **6.4 Feature Tests & Verifikasi Akhir**
  - Tambahkan skenario uji cancel ticket (`200`, `409`, `403`, re-claim), export CSV (`200`, `403`), serta pencarian/filter event di `tests/Feature/TicketConcurrencyAndCheckInTest.php`.
  - Perbarui `README.md` dan verifikasi `php artisan test` serta `php vendor/bin/pint --test` lulus 100%.

---

## Fase 7: UI/UX Redesign, Multi-Tenancy, Security Hardening & Sentuhan Akhir

- [x] **7.1 UI/UX Redesign Modern (`resources/views/`)**
  - Sistem desain modern (`Plus Jakarta Sans`, `Inter`, `JetBrains Mono`), Glassmorphism Navbar, Hero Mesh Gradient dengan statistik dinamis, Kartu Event visual, Boarding Pass E-Ticket dengan *ticket notch*, dan Panitia Admin Control Center + Scanner Kiosk.
- [x] **7.2 Multi-Tenancy / Data Isolation Panitia & Registrasi Dinamis**
  - Isolasi data `events.user_id` di `EventService` & `TicketService` (`GET /api/panitia/events`, blokir akses/check-in lintas panitia `403`), serta formulir registrasi dinamis Mahasiswa (`university`, `nim`, `phone`) & Panitia (`organization_name`).
- [x] **7.3 Security Hardening & Login Lockout Protection**
  - `EventPolicy`, `TicketPolicy`, PII Data Minimization, `SecurityHeadersMiddleware`, `SanitizesInput` (Anti-XSS), Sanctum token expiration 120 menit, `RateLimiter` (`throttle:auth`, `throttle:tickets`), serta Login Account Lockout 5x/60 detik dengan *live countdown timer*.
- [x] **7.4 Validasi Ketat Anti-Karakter Acak, Profil Saya, Cetak PDF & Halaman Error Kustom**
  - Validasi regex ketat + indikator kekuatan kata sandi pada `RegisterRequest` & `register.blade.php`.
  - Fitur Kelola Profil & Ubah Kata Sandi (`GET/PUT /api/profile`, `PUT /api/profile/password`, modal Profil Saya di Navbar).
  - Fitur Cetak / Simpan PDF E-Ticket (`@media print`) dan halaman error kustom `404.blade.php` & `403.blade.php`.
  - Seluruh Feature Test (`php artisan test`) dan `php vendor/bin/pint --test` lulus 100%, serta `README.md` mutakhir.

---

## Fase 6: Penyempurnaan Bahasa Antarmuka (Indonesia Ramah Pengguna)

- [x] **6.1 Audit Seluruh Teks Backend pada Blade View**
  - Meninjau seluruh file di `resources/views/` (`layouts`, `auth`, `home`, `mahasiswa`, `panitia`).
  - Memastikan tidak ada lagi istilah teknis backend yang tampil mentah kepada pengguna, seperti `POST /api/...`, `available_quota`, `total_quota`, `ticket_code`, atau `QR payload`.
- [x] **6.2 Penerjemahan Label & Notifikasi ke Bahasa Indonesia**
  - Mengganti label status teknis (`PUBLISHED`, `CLAIMED`, `CHECKED_IN`, `SOLD OUT`) menjadi istilah yang mudah dipahami: **Dibuka**, **Tiket Aktif**, **Sudah Check-In**, dan **Kuota Habis**.
  - Mengganti pesan galat berisi kode HTTP (`HTTP 409`, `HTTP 200`) dengan kalimat yang ramah pengguna.
  - Menyesuaikan judul halaman, tombol, dan teks bantuan agar konsisten berbahasa Indonesia.
- [x] **6.3 Verifikasi Tampilan & Test Suite**
  - Memperbarui assertion `WebPagesTest` agar sesuai dengan teks antarmuka terbaru.
  - Menjalankan `php artisan test` dan memastikan seluruh test lulus.

---

## Fase 7: Harga Tiket Masuk (HTM) & Email Pribadi

- [x] **7.1 Migrasi Kolom `price` pada Tabel `events`**
  - Membuat migration baru `..._add_price_to_events_table.php` dengan kolom `price` (`INT UNSIGNED`, default `0`, `0` = gratis) setelah `available_quota`.
- [x] **7.2 Dukungan HTM pada Model, FormRequest, Service & Resource**
  - Menambahkan `price` ke `#[Fillable]` dan cast `integer` pada `Event`.
  - Menambahkan validasi `price` (`nullable|integer|min:0`) pada `StoreEventRequest` & `UpdateEventRequest`.
  - Menyimpan `price` pada `EventService::createEvent()` dan memperbaruinya melalui `EventService::updateEvent()`.
  - Menyertakan `price`, `price_formatted` (`GRATIS` / `Rp xx.xxx`), dan `is_free` pada `EventResource`.
- [x] **7.3 Antarmuka Panitia & Badge Harga pada Kartu Event**
  - Menambahkan pilihan **Gratis (Free)** / **Berbayar (HTM)** beserta input nominal Rupiah pada form Buat Event di Dashboard Panitia.
  - Menampilkan badge **GRATIS** atau **Rp xx.xxx** pada kartu event di halaman depan, Dashboard Mahasiswa, dan tabel Dashboard Panitia.
- [x] **7.4 Konsep Email Pribadi**
  - Mengganti label lama menjadi **Email Pribadi** dengan placeholder `nama@gmail.com` pada halaman Login & Register.
  - Memastikan validasi `RegisterRequest`/`LoginRequest` tidak membatasi domain email (tanpa aturan domain khusus).
  - Menghapus kartu **Akun Demo Cepat** dari landing page utama.
- [x] **7.5 Verifikasi Akhir**
  - Menjalankan `php artisan migrate:fresh --seed` dan `php artisan test` hingga seluruh migrasi dan pengujian lulus.

---

## Fase 8: Penyempurnaan (Pembatalan Tiket, Ekspor CSV & Filter Event)

- [x] **8.1 Fitur Pembatalan Tiket oleh Mahasiswa**
  - Menambahkan endpoint `POST /api/tickets/{ticket}/cancel` (khusus role `mahasiswa`) dengan `CancelTicketRequest`.
  - Menambahkan `TicketService::cancelTicket()` yang berjalan di dalam `DB::transaction(..., attempts: 3)` serta mengunci baris tiket dan event menggunakan `lockForUpdate()`.
  - Memverifikasi kepemilikan tiket (`403 Forbidden` jika bukan milik mahasiswa) dan menolak pembatalan tiket berstatus `CHECKED_IN` dengan `409 Conflict` (`TICKET_CANNOT_BE_CANCELLED`).
  - Menghapus baris tiket yang masih `CLAIMED` (agar mahasiswa dapat mengklaim ulang) dan mengembalikan `available_quota` event sebesar `+1` secara atomik.
  - Menambahkan tombol **"Batalkan Tiket"** dengan dialog konfirmasi pada kartu tiket di Dashboard Mahasiswa.
- [x] **8.2 Fitur Ekspor Laporan Peserta Event ke CSV**
  - Menambahkan endpoint `GET /api/events/{event}/export-csv` (khusus role `panitia`) yang mengalirkan berkas CSV berisi kolom **No, Nama Mahasiswa, NIM, Email, Kode Tiket, Status Kehadiran, Waktu Check-In**.
  - Menambahkan tombol **"Export CSV"** pada setiap baris event di tabel Dashboard Panitia; unduhan dilakukan melalui Fetch API dengan header Bearer Token agar tetap terautentikasi.
- [x] **8.3 Pencarian & Filter Event di Katalog dan Dashboard Mahasiswa**
  - Memperluas `EventService::listEvents()` dengan filter `ticket_type` (`free` / `paid`) dan `quota_status` (`available`) selain pencarian judul/lokasi yang sudah ada.
  - Menambahkan input pencarian serta dropdown **Semua/Gratis/Berbayar** dan **Semua/Tersedia** pada halaman Katalog Event dan Dashboard Mahasiswa.
- [x] **8.4 Pengujian Otomatis & Dokumentasi**
  - Menambahkan `tests/Feature/TicketCancellationAndExportTest.php` untuk skenario pembatalan tiket (sukses, tiket check-in ditolak `409`, tiket milik mahasiswa lain ditolak `403`), ekspor CSV (panitia sukses, mahasiswa `403`), dan pencarian/filter event.
  - Memperbarui `README.md` dengan endpoint, parameter filter, dan ringkasan fitur baru.
  - Menjalankan `php artisan test` dan `php vendor/bin/pint --test` hingga seluruh pengujian dan pemeriksaan gaya kode lulus.
