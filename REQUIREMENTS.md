# REQUIREMENTS — Campus Event & Ticket System

> **Proyek:** Final Project UAS — Campus Event & Ticket System  
> **Tech Stack:** Laravel 13 (PHP 8.3+), MySQL 8.0+ (InnoDB), Laravel Sanctum, Blade + Bootstrap 5  
> **Status Dokumen:** Spesifikasi Kebutuhan Sistem (SRS) v1.0

---

## 1. Gambaran Umum Sistem

**Campus Event & Ticket System** adalah sistem manajemen acara kampus dan distribusi e-ticket berbasis QR Code yang dibangun dengan arsitektur **3-Tier** dan antarmuka **REST API JSON**. Sistem ini dirancang untuk menangani lonjakan trafik pendaftaran acara kampus (*flash-claim* / *high concurrency*) secara aman tanpa *ticket overselling*, sekaligus menjamin validasi kehadiran peserta secara akurat melalui mekanisme check-in QR Code satu kali pakai (*single-use*).

### Tujuan Utama
1. Menyediakan platform terpusat bagi **Panitia BEM/Fakultas** untuk mempublikasikan acara kampus, mengelola kuota tiket, dan melakukan validasi kehadiran peserta via QR Code.
2. Menyediakan pengalaman klaim e-ticket yang cepat, transparan, dan real-time bagi **Mahasiswa**.
3. Menjamin konsistensi data kuota tiket pada kondisi konkurensi tinggi (*The 30% Hard Problem*) menggunakan transaksi ACID dan *row-level locking* pada MySQL InnoDB.

---

## 2. Aktor & Peran Pengguna (User Roles / RBAC)

Sistem membagi hak akses menjadi dua peran utama (*Role-Based Access Control*) yang terautentikasi menggunakan **Laravel Sanctum** (*Bearer Token*).

| Role | Nilai Enum | Deskripsi | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Mahasiswa** | `student` | Peserta acara kampus (memiliki identitas NIM & email pribadi). | Melihat daftar & detail event, mengklaim e-ticket, melihat daftar tiket pribadi, menampilkan QR Code tiket. |
| **Panitia BEM/Fakultas** | `organizer` | Pengelola acara dari BEM, Himpunan, atau Fakultas. | Membuat, mengubah, menghapus/menutup event, mengelola kuota tiket, melihat daftar peserta/tiket per event, melakukan scan & validasi check-in QR Code. |

### Batasan Akses Antar-Role
- **Mahasiswa** dilarang mengakses endpoint manajemen event (`POST/PUT/DELETE /api/v1/events`) dan endpoint scan check-in (`POST /api/v1/tickets/check-in`). Pelanggaran wajib mengembalikan **HTTP `403 Forbidden`**.
- **Panitia BEM/Fakultas** hanya diperbolehkan mengubah, menghapus, melihat daftar peserta, dan melakukan check-in untuk event yang dikelolanya (atau sesuai kebijakan otorisasi event).
- **Mahasiswa** hanya dapat melihat detail dan QR Code milik tiketnya sendiri (mencegah *Insecure Direct Object Reference / IDOR*).

---

## 3. Functional Requirements (FR)

### 3.1 Autentikasi & Manajemen Sesi (Laravel Sanctum)
- **FR-AUTH-01:** Pengguna dapat mendaftar akun baru (default role `student`; registrasi `organizer` melalui seeder/provisioning terverifikasi) dengan email unik dan password terenkripsi.
- **FR-AUTH-02:** Pengguna dapat login menggunakan email dan password untuk memperoleh **Sanctum Personal Access Token (Bearer Token)** dalam format JSON.
- **FR-AUTH-03:** Pengguna terautentikasi dapat melihat profil dirinya (`GET /api/v1/auth/me`) beserta role aktifnya.
- **FR-AUTH-04:** Pengguna dapat logout (`POST /api/v1/auth/logout`) yang mencabut (*revoke*) token aktif saat ini.

### 3.2 Modul Mahasiswa (`student`)
- **FR-STD-01 (Katalog Event & Filter Cepat):** Mahasiswa dapat melihat daftar seluruh event berstatus `PUBLISHED` dengan pagination, pencarian judul/lokasi real-time, filter cepat pill (**Semua Event**, **Gratis**, **Berbayar (HTM)**, **Kuota Tersedia**), tampilan poster/banner event (`banner_image`), informasi sisa kuota (`available_quota`), kuota total (`total_quota`), harga tiket masuk (`price`; `0` = gratis), jadwal, serta lokasi.
- **FR-STD-02 (Detail Event):** Mahasiswa dapat melihat informasi detail sebuah event beserta status ketersediaan tiket (`available` / `sold_out`) dan apakah mahasiswa tersebut sudah memiliki tiket untuk event tersebut.
- **FR-STD-03 (Klaim E-Ticket):** Mahasiswa dapat mengklaim e-ticket untuk suatu event yang aktif dan masih memiliki kuota (`available_quota > 0`). Setiap mahasiswa dibatasi **maksimal 1 tiket per event**.
- **FR-STD-04 (Daftar Tiket Saya):** Mahasiswa dapat melihat seluruh e-ticket yang pernah diklaim beserta informasi event terkait dan status tiket (`CLAIMED` atau `CHECKED_IN`).
- **FR-STD-05 (QR Code Tiket):** Mahasiswa dapat melihat detail e-ticket lengkap dengan `ticket_code` unik yang dirender menjadi **QR Code** pada antarmuka klien untuk ditunjukkan saat registrasi ulang di lokasi acara.
- **FR-STD-06 (Waiting List FIFO):** Saat `available_quota === 0`, mahasiswa yang belum memiliki tiket dapat mendaftar ke **Waiting List** (`POST /api/events/{event}/waitlist`) atau keluar (`DELETE /api/events/{event}/waitlist`). Saat terjadi pembatalan tiket atau penolakan bukti bayar, sistem otomatis mempromosikan antrean `WAITING` tertua (FIFO).

### 3.3 Modul Panitia BEM/Fakultas (`organizer`)
- **FR-ORG-01 (Membuat Event & Poster Banner):** Panitia dapat membuat event baru dengan menentukan judul, deskripsi, lokasi, tanggal/waktu pelaksanaan, total kuota (`total_quota >= 1`), jenis tiket (**Gratis** dengan `price = 0` atau **Berbayar/HTM** dengan nominal Rupiah `price >= 0` beserta `payment_info`), poster/banner opsional (`banner_image`, JPG/PNG/WEBP maks. 2 MB disimpan di `storage/app/public/event_banners/`), dan status (`DRAFT` / `PUBLISHED`). Saat dibuat, `available_quota` otomatis diinisialisasi sama dengan `total_quota`.
- **FR-ORG-06 (Multi-Petugas Gate / Co-Organizer):** Pembuat utama event (`OWNER`) dapat mengundang akun `PANITIA` lain sebagai `CO_ORGANIZER` (boleh verifikasi pembayaran, check-in QR, lihat/ekspor peserta) atau `GATE_SCANNER` (hanya check-in QR dan lihat peserta). Panitia di luar tim event tetap ditolak (`HTTP 403 Forbidden`).
- **FR-ORG-02 (Mengelola Event & Kuota):** Panitia dapat memperbarui informasi event dan menyesuaikan `total_quota`.
  - Penambahan kuota akan menambah `available_quota` sebesar selisihnya.
  - Pengurangan kuota **wajib ditolak (HTTP `422 Unprocessable Entity`)** apabila `total_quota` baru lebih kecil dari jumlah tiket yang sudah diklaim (`claimed_count = total_quota - available_quota`).
- **FR-ORG-03 (Menutup / Menghapus Event):** Panitia dapat mengubah status event menjadi `CLOSED`/`CANCELLED` atau menghapus event (event yang sudah memiliki tiket diklaim sebaiknya ditutup/soft-deleted agar riwayat tiket tetap terjaga).
- **FR-ORG-04 (Monitoring Peserta & Statistik):** Panitia dapat melihat daftar pemegang tiket pada event miliknya beserta ringkasan statistik (`total_quota`, `claimed_count`, `available_quota`, `checked_in_count`).
- **FR-ORG-05 (Scan & Validasi Check-in QR):** Panitia dapat melakukan scan QR Code (atau memasukkan `ticket_code` secara manual) melalui endpoint check-in untuk memvalidasi keaslian tiket dan mengubah status tiket dari `CLAIMED` menjadi `CHECKED_IN`.

---

## 4. Kontrak Endpoint REST API JSON

Seluruh endpoint REST API berada di bawah prefix `/api/v1`, berkomunikasi menggunakan `Content-Type: application/json` dan `Accept: application/json`, serta diamankan dengan **Laravel Sanctum** (`Authorization: Bearer <token>`).

### 4.1 Daftar Endpoint

| Kategori | Method | Endpoint | Auth & Role | Deskripsi | Status Sukses | Status Error Utama |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **Auth** | `POST` | `/api/v1/auth/register` | Public | Registrasi akun mahasiswa baru | `201 Created` | `422` |
| **Auth** | `POST` | `/api/v1/auth/login` | Public | Login & terbitkan Sanctum token | `200 OK` | `401`, `422` |
| **Auth** | `POST` | `/api/v1/auth/logout` | Sanctum (All) | Revoke token aktif | `200 OK` | `401` |
| **Auth** | `GET` | `/api/v1/auth/me` | Sanctum (All) | Detail user terautentikasi | `200 OK` | `401` |
| **Events** | `GET` | `/api/v1/events` | Public / Sanctum | Daftar event kampus (paginated) | `200 OK` | — |
| **Events** | `GET` | `/api/v1/events/{event}` | Public / Sanctum | Detail event & sisa kuota | `200 OK` | `404` |
| **Events** | `POST` | `/api/v1/events` | Sanctum (`organizer`) | Buat event baru | `201 Created` | `401`, `403`, `422` |
| **Events** | `PUT/PATCH` | `/api/v1/events/{event}` | Sanctum (`organizer`) | Update detail & kuota event | `200 OK` | `401`, `403`, `404`, `422` |
| **Events** | `DELETE` | `/api/v1/events/{event}` | Sanctum (`organizer`) | Hapus / batalkan event | `200 OK` / `204` | `401`, `403`, `404`, `409` |
| **Events** | `GET` | `/api/v1/events/{event}/tickets` | Sanctum (`organizer`) | Daftar peserta & status check-in event | `200 OK` | `401`, `403`, `404` |
| **Tickets** | `POST` | `/api/v1/events/{event}/claim` | Sanctum (`student`) | **Klaim e-ticket (Concurrency-safe)** | `201 Created` | `401`, `403`, `404`, **`409`**, `422` |
| **Tickets** | `GET` | `/api/v1/my-tickets` | Sanctum (`student`) | Daftar e-ticket milik mahasiswa | `200 OK` | `401`, `403` |
| **Tickets** | `GET` | `/api/v1/tickets/{ticket_code}` | Sanctum (`student` owner / `organizer`) | Detail e-ticket & payload QR | `200 OK` | `401`, `403`, `404` |
| **Check-in** | `POST` | `/api/v1/tickets/check-in` | Sanctum (`organizer`) | **Scan & validasi check-in QR** | `200 OK` | `401`, `403`, `404`, **`409`**, `422` |

### 4.2 Standar Format Respons JSON

**Respons Sukses (Contoh Klaim Tiket — `201 Created`):**
```json
{
  "status": "success",
  "message": "E-ticket berhasil diklaim.",
  "data": {
    "id": 42,
    "ticket_code": "EVT-01J9X4K8M2P5Q7R9S1T3V5W7Y9",
    "status": "CLAIMED",
    "claimed_at": "2026-11-26T09:00:01+08:00",
    "checked_in_at": null,
    "event": {
      "id": 1,
      "title": "Seminar Nasional AI & Software Architecture",
      "event_date": "2026-12-10T09:00:00+08:00",
      "location": "Auditorium Utama Fakultas Ilmu Komputer",
      "available_quota": 4
    }
  }
}
```

**Respons Error Konflik (Contoh Kuota Habis / Scan Ulang — `409 Conflict`):**
```json
{
  "status": "error",
  "message": "Kuota tiket untuk event ini sudah habis.",
  "errors": {
    "code": ["QUOTA_EXHAUSTED"]
  }
}
```

---

## 5. Skenario "The 30% Hard Problem": High-Concurrency Ticket Overselling Prevention

Bagian ini merupakan tantangan rekayasa inti (*core engineering challenge*) yang membedakan sistem produksi yang tangguh dari aplikasi CRUD biasa.

### 5.1 Deskripsi Masalah (Race Condition Scenario)
Pada pendaftaran event populer (seperti konser kampus atau seminar nasional), ratusan mahasiswa akan menekan tombol **"Klaim Tiket"** pada milidetik yang sama. Tanpa kontrol konkurensi yang tepat (*naive check-then-act*), banyak request akan membaca `available_quota = 5` secara bersamaan sebelum transaksi lain sempat melakukan commit, sehingga menyebabkan **overselling** (tiket terbit melebihi kuota) dan nilai `available_quota` menjadi negatif.

### 5.2 Skenario Uji Wajib (Stress / Concurrency Scenario)
- **Kondisi Awal (Precondition):**
  - Terdapat 1 event aktif (`status = PUBLISHED`) dengan `total_quota = 5` dan `available_quota = 5`.
  - Terdapat `100` akun mahasiswa berbeda yang sudah terautentikasi (memiliki Bearer Token masing-masing).
- **Aksi (Trigger):**
  - Seluruh `100` mahasiswa mengirimkan request `POST /api/v1/events/{event}/claim` secara **bersamaan (concurrent)** dalam jendela waktu yang sama.
- **Hasil yang Diharapkan (Acceptance Criteria):**
  1. **Tepat 5 request** berhasil mengklaim tiket dan menerima respons **HTTP `201 Created`** dengan masing-masing 1 `ticket_code` unik berstatus `CLAIMED`.
  2. **Tepat 95 request** lainnya ditolak dengan respons **HTTP `409 Conflict`** (`QUOTA_EXHAUSTED`).
  3. Nilai `available_quota` di tabel `events` berakhir tepat pada **`0`** dan **tidak pernah bernilai negatif (`< 0`)** pada titik waktu mana pun.
  4. Total baris pada tabel `tickets` untuk event tersebut bertambah **tepat 5 baris** (tidak ada *phantom ticket* atau *oversold ticket*).
  5. **Tidak ada HTTP `500 Internal Server Error`** akibat deadlock yang tidak tertangani (transaksi mendukung retry terbatas saat terjadi InnoDB deadlock).
- **Kasus Tambahan (Duplicate Concurrent Claim oleh User yang Sama):**
  - Jika 1 mahasiswa menekan tombol klaim 10 kali bersamaan (double-click / script loop), **maksimal 1 request** mengembalikan **HTTP `201 Created`**, sementara 9 request lainnya mengembalikan **HTTP `409 Conflict`** (`DUPLICATE_TICKET_CLAIM`), dan `available_quota` hanya berkurang **1**.

---

## 6. Skenario Check-in QR Code (Single-Use Validation)

### 6.1 Aturan Bisnis Check-in
Setiap tiket hanya valid untuk **1 kali check-in**. Setelah tiket dipindai dan divalidasi oleh panitia, tiket tersebut tidak dapat digunakan kembali oleh orang lain maupun dipindai ulang oleh perangkat panitia lain.

### 6.2 Matriks Skenario & Acceptance Criteria

| # | Skenario | Kondisi Awal Tiket | Respons HTTP | `error_code` | Perubahan State Database |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | **Valid First-Time Scan** | Tiket ditemukan, event sesuai, `status = CLAIMED` | **`200 OK`** | — | `status` -> `CHECKED_IN`, `checked_in_at` -> timestamp saat ini, `checked_in_by` -> ID panitia. |
| 2 | **Duplicate / Re-Scan** | Tiket ditemukan, `status = CHECKED_IN` | **`409 Conflict`** | `TICKET_ALREADY_CHECKED_IN` | Tidak ada perubahan. Respons menyertakan info waktu `checked_in_at` sebelumnya. |
| 3 | **Concurrent Double-Scan** | 2 perangkat panitia scan QR yang sama di milidetik bersamaan (`status = CLAIMED`) | 1x **`200 OK`**, 1x **`409 Conflict`** | `TICKET_ALREADY_CHECKED_IN` (pada request ke-2) | Hanya 1 mutasi berhasil karena dilindungi transaksi + row lock (`FOR UPDATE`). |
| 4 | **Invalid / Forged QR Code** | `ticket_code` tidak terdaftar di tabel `tickets` | **`404 Not Found`** | `TICKET_NOT_FOUND` | Tidak ada perubahan. |
| 5 | **Wrong Event Scan** | `ticket_code` valid, tetapi milik event lain (jika panitia memilih event aktif saat scan) | **`422 Unprocessable Entity`** atau **`409 Conflict`** | `TICKET_EVENT_MISMATCH` | Tidak ada perubahan. |
| 6 | **Unauthorized Scanner** | Request dikirim oleh role `student` atau panitia yang tidak berwenang atas event tersebut | **`403 Forbidden`** | `FORBIDDEN` | Tidak ada perubahan. |

---

## 7. Non-Functional Requirements (NFR)

### 7.1 Integritas Data & Konkurensi (Data Consistency & Concurrency)
- **NFR-CON-01:** Database wajib menggunakan storage engine **MySQL InnoDB** (dukungan penuh ACID, *Row-Level Locking*, dan *Foreign Key Constraints*).
- **NFR-CON-02:** Operasi pengurangan kuota dan check-in tiket wajib berjalan di dalam `DB::transaction()` menggunakan **Pessimistic Locking** (`SELECT ... FOR UPDATE`).
- **NFR-CON-03:** Proteksi berlapis (*Defense-in-Depth*) di level skema database: kolom `available_quota` bertipe `UNSIGNED INT` (mencegah angka negatif secara fisik di engine MySQL), constraint `UNIQUE(event_id, user_id)` pada tabel `tickets`, dan `UNIQUE(ticket_code)`.

### 7.2 Keamanan (Security)
- **NFR-SEC-01:** Autentikasi API wajib menggunakan **Laravel Sanctum** Bearer Token; password disimpan menggunakan algoritma hash kuat (`bcrypt` / `argon2id`).
- **NFR-SEC-02:** `ticket_code` harus bersifat **non-sequential & unguessable** (menggunakan UUIDv4 atau ULID berprefiks, misalnya `EVT-<ULID>`) agar tidak dapat ditebak atau di-brute-force untuk pemalsuan QR.
- **NFR-SEC-03:** Seluruh input HTTP wajib divalidasi melalui **Laravel FormRequest** dan menerapkan *mass-assignment protection* pada Model.
- **NFR-SEC-04:** Endpoint autentikasi dan klaim tiket dilindungi oleh *rate limiting* (`throttle`) yang terukur tanpa menghambat pengujian skenario konkurensi dari banyak user berbeda.

### 7.3 Performa & Skalabilitas (Performance)
- **NFR-PERF-01:** Endpoint katalog event (`GET /api/v1/events`) harus merespons `< 200ms` pada beban normal dengan memanfaatkan *eager loading* (menghindari N+1 query) dan *pagination*.
- **NFR-PERF-02:** Durasi *row lock* pada transaksi klaim tiket harus seminimal mungkin (tidak ada pemanggilan I/O eksternal, pengiriman email sinkron, atau generasi gambar QR berat di dalam blok transaksi database).
- **NFR-PERF-03:** Kolom yang sering di-query (`ticket_code`, `event_id`, `user_id`, `status`, `event_date`) wajib memiliki database index yang tepat.

### 7.4 Maintainability, Testability & Compliance Arsitektur
- **NFR-MNT-01:** Kode mengikuti standar **PSR-12** / Laravel Pint dan memisahkan tanggung jawab secara ketat sesuai arsitektur 3-Tier (lihat [ARCHITECTURE.md](file:///c:/laragon/www/campus-event-system/ARCHITECTURE.md)).
- **NFR-MNT-02:** Seluruh logika bisnis dan mutasi kuota terpusat pada **Service Layer** sehingga mudah diuji melalui Automated Feature Tests (PHPUnit) dan Concurrency Tests.
- **NFR-MNT-03:** Semua error bisnis (kuota habis, klaim ganda, scan ulang) harus mengembalikan JSON terstruktur dengan HTTP Status Code yang semantik dan tidak membocorkan *stack trace* pada mode produksi (`APP_DEBUG=false`).
