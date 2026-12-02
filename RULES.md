# RULES — Campus Event & Ticket System

> **Proyek:** Final Project UAS — Campus Event & Ticket System  
> **Tech Stack:** Laravel 13 (PHP 8.3+), MySQL 8.0+ (InnoDB), Laravel Sanctum, Blade + Bootstrap 5  
> **Sifat Dokumen:** Aturan Pengembangan Wajib (*Engineering Standards & Non-Negotiable Guardrails*)

---

## 1. Standar Coding & Prinsip Rekayasa

### 1.1 PSR-12 & PHP 8.3+ Strict Style
- Seluruh kode PHP **wajib mematuhi standar PSR-12** dan diformat menggunakan **Laravel Pint** (`./vendor/bin/pint`).
- Gunakan `declare(strict_types=1);` pada setiap file class baru (`Services`, `Controllers`, `Requests`, `Resources`, `Enums`, `Exceptions`).
- Seluruh parameter method, properti class, dan return type **wajib memiliki explicit type declarations** (termasuk PHP 8.3 typed constants & Backed Enums).
- Gunakan **constructor property promotion** untuk dependency injection dan hindari magic arrays tak terdokumentasi di lintas layer.
- Penamaan konvensi:
  - Class / Enum / Exception: `PascalCase` (mis. `TicketService`, `QuotaExhaustedException`).
  - Method / Variable: `camelCase` (mis. `claimTicket`, `$availableQuota`).
  - Kolom Database & JSON key: `snake_case` (mis. `available_quota`, `ticket_code`, `checked_in_at`).
  - Nilai Status Enum Bisnis: `UPPER_SNAKE_CASE` (`CLAIMED`, `CHECKED_IN`, `PUBLISHED`), Role: `lowercase` (`student`, `organizer`).

### 1.2 Prinsip KISS, DRY, dan SOLID
- **KISS (*Keep It Simple, Stupid*):**
  - Jaga arsitektur tetap bersih dan langsung pada sasaran: **Thin Controller -> FormRequest -> Service Layer -> Eloquent Model -> API Resource**.
  - Hindari *over-engineering* (jangan menambahkan lapisan abstraksi Repository/Event Bus/CQRS yang tidak diperlukan apabila Service Layer + Eloquent sudah menyelesaikan masalah dengan jelas dan mudah diuji).
- **DRY (*Don't Repeat Yourself*):**
  - Sentralisasi format respons JSON pada satu helper/trait terpadu (`ApiResponse`) dan mapping Domain Exceptions di satu titik (`bootstrap/app.php`).
  - Sentralisasi konstanta role dan status dalam PHP Backed Enums (`UserRole`, `EventStatus`, `TicketStatus`) — **dilarang** menulis string literal berulang seperti `'CHECKED_IN'` di banyak tempat.
- **SOLID:**
  - **S (Single Responsibility):** Setiap class memiliki tepat satu alasan untuk berubah (Controller hanya mengurus HTTP; FormRequest hanya validasi; Service hanya aturan bisnis & transaksi; Resource hanya serialisasi JSON).
  - **O (Open/Closed):** Penambahan aturan bisnis atau exception baru dilakukan dengan menambah class/handler baru tanpa memecah alur kontrak respons yang ada.
  - **L (Liskov Substitution):** Seluruh Domain Exception menurunkan base exception terstandar yang menjamin ketersediaan HTTP status code dan `error_code`.
  - **I (Interface Segregation):** Pisahkan FormRequest per aksi (`StoreEventRequest` terpisah dari `UpdateEventRequest`) dan Resource per entitas.
  - **D (Dependency Inversion):** Controller selalu menerima `TicketService` dan `EventService` melalui constructor injection (Laravel IoC Container), bukan instansiasi manual dengan `new`.

---

## 2. Aturan Arsitektur 3-Tier (Larangan Keras)

1. **Controller Tipis (*Thin Controllers*):**
   - **DILARANG KERAS** melakukan mutasi kuota, pembuatan tiket, pembaruan status check-in, atau query tulis Eloquent (`create`, `update`, `delete`, `decrement`, `increment`, `DB::transaction`) di dalam Controller.
   - Controller hanya boleh: menerima FormRequest yang tervalidasi -> memanggil `EventService` / `TicketService` -> mengembalikan API Resource / JSON terstandar.
2. **Blade View Bebas Logika Bisnis (Tier 1 = Pure REST API Consumer):**
   - **DILARANG KERAS** mengeksekusi query Eloquent atau mutasi database di dalam file `.blade.php` (mis. `@php Event::... @endphp`).
   - Seluruh interaksi data pada halaman Mahasiswa & Panitia wajib memanggil endpoint REST API `/api/v1/*` menggunakan Fetch API / Axios dengan header `Authorization: Bearer <token>` dan `Accept: application/json`.
3. **Service Layer sebagai Single Source of Truth:**
   - Seluruh mutasi terhadap `available_quota`, `total_quota`, penerbitan `tickets`, dan transisi status `CLAIMED -> CHECKED_IN` **WAJIB** melewati `EventService` dan `TicketService`.

---

## 3. Aturan Concurrency Control & Pertahanan Database (The 30% Hard Problem)

### 3.1 Transaksi ACID & Pessimistic Row-Level Locking
- **WAJIB menggunakan `DB::transaction(..., attempts: 3)`** pada:
  1. `TicketService::claimTicket()` (klaim e-ticket).
  2. `TicketService::checkInTicket()` (validasi check-in QR).
  3. `EventService::updateEvent()` saat terjadi perubahan `total_quota`.
- **WAJIB menggunakan Pessimistic Locking (`->lockForUpdate()`)** pada baris tabel `events` saat proses klaim tiket:
  ```php
  $event = Event::query()
      ->whereKey($eventId)
      ->lockForUpdate()
      ->firstOrFail();
  ```
  *Alasan:* Menghasilkan query `SELECT * FROM events WHERE id = ? FOR UPDATE` pada MySQL InnoDB sehingga request paralel pada event yang sama dieksekusi secara serial (antre) tanpa *race condition* atau *ticket overselling*.
- **WAJIB menggunakan `->lockForUpdate()`** pada baris tabel `tickets` saat proses check-in QR (`Ticket::where('ticket_code', $ticketCode)->lockForUpdate()->first()`) untuk mencegah *concurrent double-scan*.
- **DILARANG menjalankan proses lambat di dalam blok transaksi:** Jangan letakkan pengiriman email sinkron, pemanggilan HTTP eksternal, atau generasi file gambar QR di dalam `DB::transaction()` agar durasi *row lock* tetap minimal (hitungan milidetik) dan mencegah *lock wait timeout*.

### 3.2 Lapisan Pertahanan Terakhir di Level Database (MySQL InnoDB)
Meskipun Service Layer sudah menerapkan locking, skema database **WAJIB** memiliki proteksi fisik (*Defense-in-Depth*):
- **Storage Engine Wajib InnoDB:** Semua tabel (`users`, `events`, `tickets`) wajib menggunakan engine **InnoDB** (`$table->engine = 'InnoDB';`) dan MySQL Strict Mode aktif (`'strict' => true` di `config/database.php`).
- **Constraint `UNSIGNED` pada `available_quota`:**
  - Kolom `available_quota` dan `total_quota` pada tabel `events` **WAJIB** didefinisikan sebagai `unsignedInteger` (`INT UNSIGNED`).
  - Apabila terjadi bug kode atau percobaan pengurangan di bawah `0`, MySQL secara fisik akan menggagalkan query (*Out of range value*) dan melakukan rollback transaksi sehingga kuota **mustahil bernilai negatif**.
- **Check Constraint:** Tambahkan `CHECK (total_quota >= 1 AND available_quota <= total_quota)` pada tabel `events`.
- **Unique Constraints pada `tickets`:**
  - `UNIQUE (event_id, user_id)` — Mencegah 1 mahasiswa memiliki lebih dari 1 tiket pada event yang sama meski mengirim request ganda bersamaan.
  - `UNIQUE (ticket_code)` — Menjamin kode QR unik secara global dan terindeks cepat saat pemindaian.

---

## 4. Standar Format Respons JSON Konsisten

Seluruh endpoint di bawah `/api/v1/*` **WAJIB** mengembalikan struktur amplop JSON (*JSON Envelope*) yang seragam dengan kunci utama: **`status`**, **`message`**, serta **`data`** (untuk sukses) atau **`errors`** (untuk gagal).

### 4.1 Respons Sukses (`200 OK` / `201 Created`)
```json
{
  "status": "success",
  "message": "E-ticket berhasil diklaim.",
  "data": {
    "id": 42,
    "ticket_code": "EVT-01J9X4K8M2P5Q7R9S1T3V5W7Y9",
    "status": "CLAIMED",
    "claimed_at": "2026-11-26T09:00:01+08:00",
    "checked_in_at": null
  }
}
```
*Catatan untuk koleksi paginated:* Sertakan key `meta` dan `links` di luar `data` (atau di dalam `data` secara konsisten melalui API Resource Collection) sembari tetap mempertahankan `status` dan `message`.

### 4.2 Respons Error Validasi (`422 Unprocessable Entity`)
```json
{
  "status": "error",
  "message": "Data yang dikirim tidak valid.",
  "errors": {
    "total_quota": [
      "Total kuota tidak boleh lebih kecil dari jumlah tiket yang sudah diklaim."
    ]
  }
}
```

### 4.3 Respons Error Konflik Bisnis / Auth / Not Found (`401`, `403`, `404`, `409`)
```json
{
  "status": "error",
  "message": "Kuota tiket untuk event ini sudah habis.",
  "errors": {
    "code": ["QUOTA_EXHAUSTED"]
  }
}
```

### 4.4 Tabel Pemetaan HTTP Status Code Wajib

| HTTP Status | Kondisi Penggunaan |
| :--- | :--- |
| **`200 OK`** | Query data berhasil, update event berhasil, login/logout berhasil, check-in QR pertama kali berhasil. |
| **`201 Created`** | Registrasi user berhasil, pembuatan event baru berhasil, **klaim e-ticket berhasil**. |
| **`401 Unauthorized`** | Token Sanctum tidak ada, tidak valid, atau sudah di-revoke; kredensial login salah. |
| **`403 Forbidden`** | Role tidak sesuai (mis. Mahasiswa mengakses endpoint Panitia) atau mencoba mengakses/check-in resource milik pihak lain. |
| **`404 Not Found`** | Event atau `ticket_code` tidak ditemukan di database. |
| **`409 Conflict`** | **Kuota tiket habis (`QUOTA_EXHAUSTED`)**, mahasiswa sudah mengklaim tiket event tersebut (`DUPLICATE_TICKET_CLAIM`), event sudah ditutup, atau **tiket sudah pernah di-check-in (`TICKET_ALREADY_CHECKED_IN`)**. |
| **`422 Unprocessable Entity`** | Kegagalan validasi FormRequest atau pengurangan `total_quota` di bawah jumlah tiket yang sudah terbit. |

---

## 5. Aturan Keamanan & Verifikasi Kualitas

1. **Autentikasi & Otorisasi:**
   - Semua endpoint non-publik dilindungi middleware `auth:sanctum`.
   - Pisahkan akses endpoint menggunakan middleware role (`role:student` dan `role:organizer`) serta verifikasi kepemilikan resource (*ownership check*) untuk mencegah IDOR.
2. **Keamanan QR Code (`ticket_code`):**
   - `ticket_code` **dilarang** menggunakan auto-increment ID (seperti `TICKET-1`, `TICKET-2`). Gunakan nilai acak non-sequential (`'EVT-' . Str::ulid()` atau UUIDv4).
3. **Mass-Assignment & Validation:**
   - Definisikan `$fillable` secara eksplisit pada semua Model (jangan gunakan `$guarded = []`).
   - Jangan pernah meneruskan `$request->all()` ke Service Layer; wajib gunakan `$request->validated()`.
4. **Definition of Done (DoD) Sebelum Merge/Demo:**
   - `./vendor/bin/pint --test` lulus tanpa error.
   - `php artisan test` lulus 100% (termasuk RBAC, QR single-use check-in, dan penyesuaian kuota).
   - Uji konkurensi **100 request paralel vs 5 `available_quota`** terbukti menghasilkan tepat **5 HTTP `201`**, **95 HTTP `409`**, dan **`available_quota === 0`**.
