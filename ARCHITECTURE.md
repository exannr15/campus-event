# ARCHITECTURE — Campus Event & Ticket System

> **Proyek:** Final Project UAS — Campus Event & Ticket System  
> **Arsitektur:** Strict 3-Tier Architecture + Service Layer Pattern  
> **Tech Stack:** Laravel 13 (PHP 8.3+), MySQL 8.0+ (InnoDB), Laravel Sanctum, Blade + Bootstrap 5  
> **Referensi Kebutuhan:** [REQUIREMENTS.md](file:///c:/laragon/www/campus-event-system/REQUIREMENTS.md)

---

## 1. Gambaran Arsitektur 3-Tier (High-Level Architecture)

Sistem ini menerapkan **Struktur 3-Tier yang terpisah secara tegas (*Strict Separation of Concerns*)**. Antarmuka pengguna (Tier 1) bertindak sebagai klien yang mengonsumsi **REST API JSON** dari Tier 2, sementara seluruh aturan bisnis dan proteksi konkurensi dieksekusi secara terpusat di **Service Layer** sebelum menyentuh basis data relasional MySQL InnoDB (Tier 3).

```mermaid
flowchart TD
    subgraph T1["Tier 1: Client App (Presentation Layer)"]
        UI_STD["Blade + Bootstrap 5<br/>Portal Mahasiswa (Event, Klaim, QR Viewer)"]
        UI_ORG["Blade + Bootstrap 5<br/>Dashboard Panitia (CRUD Event, QR Scanner)"]
        JS_API["Frontend HTTP Client<br/>(Fetch API / Axios + Bearer Token)"]
        UI_STD --> JS_API
        UI_ORG --> JS_API
    end

    subgraph T2["Tier 2: Business Logic / MVC REST API (Laravel PHP 8.3+)"]
        MW["API Routes (/api/v1)<br/>Sanctum Auth + Role Middleware"]
        FR["FormRequest Layer<br/>(Input Validation & Request Auth)"]
        CTRL["Thin API Controllers<br/>(HTTP Orchestration Only)"]
        SVC["Service Layer<br/>(EventService & TicketService)"]
        RES["API Resources<br/>(JSON Serialization Contract)"]
        MDL["Eloquent Models & Enums<br/>(Schema Mapping & Relations)"]

        MW --> FR --> CTRL
        CTRL --> SVC
        SVC --> MDL
        CTRL --> RES
    end

    subgraph T3["Tier 3: Relational Database (MySQL InnoDB)"]
        DB_U[("users")]
        DB_E[("events<br/>(Row Lock: FOR UPDATE)")]
        DB_T[("tickets<br/>(UNIQUE Constraints)")]
        DB_TOK[("personal_access_tokens")]
    end

    JS_API -- "HTTPS / JSON + Bearer Token" --> MW
    RES -- "JSON Response (200/201/409/422)" --> JS_API
    MDL -- "ACID Transactions & Indexed Queries" --> DB_U
    MDL --> DB_E
    MDL --> DB_T
    MW --> DB_TOK
```

---

## 2. Rincian Setiap Tier

### 2.1 Tier 1 — Client App Layer (Blade + Bootstrap 5 sebagai REST API Consumer)
Tier 1 hanya bertugas menyajikan antarmuka responsif dan mengelola interaksi pengguna di browser.

- **Teknologi:** Laravel Blade (layout & templating halaman), Bootstrap 5 (UI components & responsive grid), JavaScript Fetch API / Axios (konsumsi REST API JSON), serta library QR di sisi klien (`qrcode.js` untuk render QR dari `ticket_code` dan `html5-qrcode` untuk pemindaian kamera panitia).
- **Web Routes (`routes/web.php`):** Hanya merender view shell (halaman Login/Register, Katalog Event, Tiket Saya, Dashboard Panitia, Halaman Scanner QR) **tanpa mengeksekusi query mutasi kuota atau logika bisnis**.
- **Komunikasi ke Tier 2:**
  - Setiap aksi pengguna (login, muat daftar event, klik tombol "Klaim Tiket", buat/ubah event, scan QR) memanggil endpoint `/api/v1/*` dengan header:
    - `Accept: application/json`
    - `Content-Type: application/json`
    - `Authorization: Bearer <sanctum_token>`
  - Respons JSON dari Tier 2 (termasuk status `201`, `409 Conflict`, `422 Validation Error`) diterjemahkan menjadi feedback UI yang informatif (Bootstrap Alert / Toast / Modal).

---

### 2.2 Tier 2 — Business Logic / MVC REST API Layer (Laravel)
Tier 2 adalah tulang punggung sistem yang terbagi menjadi sub-lapisan dengan tanggung jawab tunggal (*Single Responsibility Principle*):

| Komponen | Lokasi Direktori | Tanggung Jawab |
| :--- | :--- | :--- |
| **API Routes & Middleware** | `routes/api.php`, `app/Http/Middleware/` | Routing `/api/v1/*`, autentikasi `auth:sanctum`, otorisasi role (`EnsureUserHasRole`), dan rate limiting. |
| **FormRequest** | `app/Http/Requests/` | Validasi seluruh payload input & aturan otorisasi request sebelum masuk ke Controller (`StoreEventRequest`, `UpdateEventRequest`, `ClaimTicketRequest`, `CheckInTicketRequest`, `LoginRequest`, `RegisterRequest`). |
| **Thin Controllers** | `app/Http/Controllers/Api/V1/` | **Tipis & bebas logika bisnis.** Menerima validated data dari FormRequest, mendelegasikan proses ke Service Layer, dan membungkus hasil dengan API Resource. |
| **Service Layer** | `app/Services/` | **Satu-satunya tempat logika bisnis, transaksi database (`DB::transaction`), dan locking.** Terdiri dari `EventService` dan `TicketService`. |
| **Domain Exceptions** | `app/Exceptions/` | Merepresentasikan pelanggaran aturan bisnis secara eksplisit (`QuotaExhaustedException`, `DuplicateTicketClaimException`, `TicketAlreadyCheckedInException`, `TicketNotFoundException`, `InvalidQuotaAdjustmentException`) yang dirender otomatis ke respons JSON terstandar. |
| **API Resources** | `app/Http/Resources/` | Transformasi Model menjadi kontrak JSON yang konsisten (`EventResource`, `TicketResource`, `UserResource`) dan menyembunyikan atribut sensitif/internal. |
| **Models & Enums** | `app/Models/`, `app/Enums/` | Representasi tabel Eloquent, relasi (`hasMany`, `belongsTo`), casting PHP 8.3 Backed Enums (`UserRole`, `TicketStatus`, `EventStatus`). Tidak menyimpan orkestrasi transaksi bisnis. |

#### Tanggung Jawab Inti Service Layer
1. **`EventService` (`app/Services/EventService.php`)**
   - `listPublishedEvents(array $filters)`: Mengambil daftar event aktif secara paginated dengan query teroptimasi.
   - `createEvent(User $organizer, array $data): Event`: Membuat event baru dan menginisialisasi `available_quota = total_quota`.
   - `updateEvent(Event $event, array $data): Event`: Memperbarui event di dalam `DB::transaction()` dengan `lockForUpdate()` saat terjadi perubahan `total_quota`, memvalidasi bahwa `new_total_quota >= claimed_count`, lalu menghitung ulang `available_quota = new_total_quota - claimed_count`.
   - `deleteOrCloseEvent(Event $event): void`: Menutup/menghapus event dengan aman sesuai aturan bisnis.
   - `getEventAttendanceSummary(Event $event): array`: Menghitung metrik kuota, klaim, dan check-in untuk dashboard panitia.

2. **`TicketService` (`app/Services/TicketService.php`)**
   - `claimTicket(User $student, int $eventId): Ticket`: Mengeksekusi alur klaim tiket secara *concurrency-safe* menggunakan transaksi ACID + *pessimistic row-level lock* (`lockForUpdate()`), memvalidasi kuota & duplikasi, mengurangi `available_quota`, dan menerbitkan `ticket_code` unik.
   - `checkInTicket(User $organizer, string $ticketCode, ?int $eventId = null): Ticket`: Mengeksekusi alur validasi QR Code secara atomik (`lockForUpdate()`), memastikan tiket hanya bisa di-check-in 1 kali (`CLAIMED` -> `CHECKED_IN`), serta menolak scan ulang dengan HTTP `409 Conflict`.
   - `getStudentTickets(User $student)`: Mengambil daftar tiket milik mahasiswa beserta data event terkait.

---

### 2.3 Tier 3 — Relational Database Layer (MySQL InnoDB)

> **Mengapa Wajib InnoDB?**  
> Engine **MySQL InnoDB** mendukung transaksi **ACID**, **Row-Level Locking** (`SELECT ... FOR UPDATE`), serta penegakan **Foreign Key Constraints**. Berbeda dengan MyISAM yang hanya mendukung *table-level locking* dan tidak memiliki rollback transaksi, InnoDB memungkinkan kita mengunci **hanya 1 baris event** yang sedang diperebutkan sehingga proses klaim event lain tetap berjalan paralel tanpa saling memblokir.

#### Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ EVENTS : "organizes (organizer_id)"
    USERS ||--o{ TICKETS : "claims (user_id)"
    USERS ||--o{ TICKETS : "validates check-in (checked_in_by)"
    EVENTS ||--o{ TICKETS : "has (event_id)"

    USERS {
        bigint id PK
        string name
        string email UK
        string nim UK "nullable (khusus mahasiswa)"
        string organization "nullable (BEM/Fakultas)"
        enum role "student | organizer"
        string password
        timestamp created_at
        timestamp updated_at
    }

    EVENTS {
        bigint id PK
        bigint organizer_id FK
        string title
        text description
        string location
        datetime event_date
        int_unsigned total_quota
        int_unsigned available_quota
        int_unsigned price "HTM dalam Rupiah; 0 = gratis"
        enum status "DRAFT | PUBLISHED | CLOSED | CANCELLED"
        timestamp created_at
        timestamp updated_at
    }

    TICKETS {
        bigint id PK
        bigint event_id FK
        bigint user_id FK
        varchar ticket_code UK "Non-sequential UUID/ULID"
        enum status "CLAIMED | CHECKED_IN"
        timestamp claimed_at
        timestamp checked_in_at "nullable"
        bigint checked_in_by FK "nullable -> users.id"
        timestamp created_at
        timestamp updated_at
    }
```

#### Spesifikasi Tabel, Constraints & Indexing

1. **Tabel `users`**
   - `id` (`BIGINT UNSIGNED`, PK, Auto Increment)
   - `name` (`VARCHAR(255)`, NOT NULL)
   - `email` (`VARCHAR(255)`, UNIQUE, NOT NULL)
   - `nim` (`VARCHAR(32)`, UNIQUE, NULLABLE — diisi untuk mahasiswa)
   - `organization` (`VARCHAR(150)`, NULLABLE — nama BEM/Himpunan/Fakultas untuk panitia)
   - `role` (`ENUM('student', 'organizer')`, DEFAULT `'student'`, INDEX)
   - `password` (`VARCHAR(255)`, NOT NULL)
   - `remember_token`, `created_at`, `updated_at`

2. **Tabel `events`**
   - `id` (`BIGINT UNSIGNED`, PK, Auto Increment)
   - `organizer_id` (`BIGINT UNSIGNED`, FK -> `users.id` ON DELETE RESTRICT, INDEX)
   - `title` (`VARCHAR(255)`, NOT NULL)
   - `description` (`TEXT`, NULLABLE)
   - `location` (`VARCHAR(255)`, NOT NULL)
   - `event_date` (`DATETIME`, NOT NULL, INDEX)
   - `total_quota` (`INT UNSIGNED`, NOT NULL)
   - `available_quota` (`INT UNSIGNED`, NOT NULL) — *Tipe `UNSIGNED` mencegah angka negatif secara fisik di level DB (strict SQL mode)*
   - `price` (`INT UNSIGNED`, DEFAULT `0`, NOT NULL) — Harga Tiket Masuk (HTM) dalam Rupiah; `0` berarti **GRATIS**
   - `status` (`ENUM('DRAFT', 'PUBLISHED', 'CLOSED', 'CANCELLED')`, DEFAULT `'PUBLISHED'`, INDEX)
   - `created_at`, `updated_at`
   - **Check Constraints (MySQL 8.0.16+):**
     - `CONSTRAINT chk_events_quota CHECK (total_quota >= 1 AND available_quota <= total_quota)`

3. **Tabel `tickets`**
   - `id` (`BIGINT UNSIGNED`, PK, Auto Increment)
   - `event_id` (`BIGINT UNSIGNED`, FK -> `events.id` ON DELETE RESTRICT)
   - `user_id` (`BIGINT UNSIGNED`, FK -> `users.id` ON DELETE RESTRICT)
   - `ticket_code` (`VARCHAR(64)`, **UNIQUE**, NOT NULL — format direkomendasikan: `EVT-{ULID}` atau UUIDv4)
   - `status` (`ENUM('CLAIMED', 'CHECKED_IN')`, DEFAULT `'CLAIMED'`, NOT NULL)
   - `claimed_at` (`TIMESTAMP`, NOT NULL)
   - `checked_in_at` (`TIMESTAMP`, NULLABLE)
   - `checked_in_by` (`BIGINT UNSIGNED`, FK -> `users.id` ON DELETE SET NULL, NULLABLE)
   - `created_at`, `updated_at`
   - **Composite & Unique Constraints:**
     - `UNIQUE KEY uq_tickets_event_user (event_id, user_id)` — Menjamin 1 mahasiswa maksimal hanya bisa memiliki 1 tiket per event meskipun terjadi *concurrent double-click*.
     - `UNIQUE KEY uq_tickets_code (ticket_code)` — Mempercepat lookup saat scan QR (`O(log N)` via B-Tree index) dan menjamin keunikan global.
     - `INDEX idx_tickets_event_status (event_id, status)` — Mempercepat statistik check-in dashboard panitia.

4. **Tabel `personal_access_tokens`** (Bawaan Laravel Sanctum untuk autentikasi token REST API).
5. **Tabel `event_organizers`** (Multi-Petugas Gate / Co-Organizer per Event): `id`, `event_id` (FK cascade), `user_id` (FK cascade), `role` (`ENUM('CO_ORGANIZER','GATE_SCANNER')`), `UNIQUE(event_id, user_id)`. Otorisasi granular ditegakkan via `EventPolicy` dan `TicketPolicy`.
6. **Tabel `event_waitlists`** (FIFO Queue Waiting List): `id`, `event_id` (FK cascade), `user_id` (FK cascade), `status` (`ENUM('WAITING','PROMOTED','CANCELLED')`), `promoted_at`, `UNIQUE(event_id, user_id)`, `INDEX(event_id, status, id)`. Auto-promote dieksekusi atomik di dalam `DB::transaction()` + `lockForUpdate()` saat pembatalan tiket atau penolakan bukti bayar.

---

## 3. Desain Teknis: Concurrency Control & Atomic Check-in

### 3.1 Solusi "The 30% Hard Problem" (Anti-Overselling pada `TicketService::claimTicket`)

Untuk menjamin bahwa dari **100 request bersamaan** terhadap **5 sisa tiket**, hanya **5 yang sukses (`201`)**, **95 ditolak (`409`)**, dan **`available_quota` tidak pernah minus**, `TicketService` menerapkan **Defense-in-Depth**:

```mermaid
sequenceDiagram
    participant M1 as Mahasiswa #1..#5 (Concurrent)
    participant M6 as Mahasiswa #6..#100 (Concurrent)
    participant CTRL as TicketController
    participant SVC as TicketService
    participant DB as MySQL InnoDB (events & tickets)

    M1->>CTRL: POST /api/v1/events/1/claim
    M6->>CTRL: POST /api/v1/events/1/claim
    CTRL->>SVC: claimTicket(user, eventId=1)
    CTRL->>SVC: claimTicket(user, eventId=1)

    Note over SVC,DB: DB::transaction(fn(), attempts: 3)
    SVC->>DB: SELECT * FROM events WHERE id = 1 FOR UPDATE (Lock Acquired by #1)
    SVC->>DB: SELECT * FROM events WHERE id = 1 FOR UPDATE (Wait Queue for #2..#100)

    Note over SVC: Validasi: status == PUBLISHED, available_quota > 0, belum klaim
    SVC->>DB: UPDATE events SET available_quota = available_quota - 1 WHERE id = 1
    SVC->>DB: INSERT INTO tickets (event_id, user_id, ticket_code, status='CLAIMED')
    SVC->>DB: COMMIT (Row Lock Released)
    SVC-->>CTRL: Ticket Model
    CTRL-->>M1: HTTP 201 Created (TicketResource)

    Note over DB: Setelah #1..#5 commit, available_quota = 0
    DB-->>SVC: Row Lock Acquired by #6 (reads available_quota = 0)
    Note over SVC: available_quota <= 0 -> Throw QuotaExhaustedException
    SVC->>DB: ROLLBACK
    SVC-->>CTRL: QuotaExhaustedException
    CTRL-->>M6: HTTP 409 Conflict (QUOTA_EXHAUSTED)
```

#### Langkah Implementasi Wajib di `TicketService::claimTicket()`
1. Bungkus seluruh operasi dalam `DB::transaction(function () { ... }, attempts: 3)` agar deadlock sementara InnoDB otomatis di-retry.
2. Kunci baris event target menggunakan **Pessimistic Locking**:
   ```php
   $event = Event::query()
       ->whereKey($eventId)
       ->lockForUpdate()
       ->firstOrFail();
   ```
3. Periksa status event (`$event->status === EventStatus::PUBLISHED`). Jika ditutup/batal, lempar exception konflik (`409`).
4. Periksa duplikasi klaim untuk `(event_id, user_id)`. Jika sudah ada, lempar `DuplicateTicketClaimException` (`409`).
5. Periksa kuota tersisa: jika `$event->available_quota <= 0`, lempar `QuotaExhaustedException` (`409`).
6. Lakukan pengurangan kuota secara atomik:
   ```php
   $event->decrement('available_quota');
   ```
7. Buat baris `Ticket` baru dengan `ticket_code` non-predictable (`'EVT-' . Str::ulid()`), `status = TicketStatus::CLAIMED`, dan `claimed_at = now()`.
8. Tangkap `UniqueConstraintViolationException` sebagai jaring pengaman lapis kedua (bila race condition lolos cek awal pada user yang sama) dan konversi menjadi `DuplicateTicketClaimException` (`409`).
9. Commit segera tanpa operasi lambat (tidak ada render gambar QR atau pengiriman email sinkron di dalam transaksi).

---

### 3.2 Solusi Atomic Check-in QR Code (`TicketService::checkInTicket`)

Untuk mencegah **scan ulang** maupun **concurrent double-scan** dari dua perangkat panitia sekaligus:

1. Jalankan dalam `DB::transaction()` dan kunci baris tiket berdasarkan `ticket_code`:
   ```php
   $ticket = Ticket::query()
       ->with('event')
       ->where('ticket_code', $ticketCode)
       ->lockForUpdate()
       ->first();
   ```
2. Jika `$ticket === null`, lempar `TicketNotFoundException` (**HTTP `404 Not Found`**).
3. Verifikasi otorisasi: pastikan `$ticket->event->organizer_id === $organizer->id` (atau panitia memiliki hak akses atas event tersebut); jika tidak, lempar `AuthorizationException` (**HTTP `403 Forbidden`**). Jika parameter `$eventId` dikirim oleh scanner, pastikan `$ticket->event_id === $eventId`.
4. Periksa status tiket saat ini di dalam row lock:
   - Jika `$ticket->status === TicketStatus::CHECKED_IN`, lempar `TicketAlreadyCheckedInException` (**HTTP `409 Conflict`**) dengan menyertakan timestamp `checked_in_at` sebelumnya.
5. Ubah status secara atomik:
   ```php
   $ticket->update([
       'status' => TicketStatus::CHECKED_IN,
       'checked_in_at' => now(),
       'checked_in_by' => $organizer->id,
   ]);
   ```
6. Commit transaksi dan kembalikan `Ticket` yang sudah ter-update untuk dibungkus ke `TicketResource` (**HTTP `200 OK`**).

---

## 4. Larangan Keras & Architectural Guardrails (Strict Rules)

Aturan berikut bersifat **wajib (non-negotiable)** selama proses pengembangan dan menjadi kriteria utama dalam *code review*:

> [!CAUTION]
> **LARANGAN KERAS — ZERO DIRECT QUOTA MUTATION DI CONTROLLER & VIEW**  
> **Controller** dan **Blade View** **DILARANG KERAS** melakukan query Eloquent atau Query Builder secara langsung untuk mutasi kuota, pembuatan tiket, maupun pembaruan status check-in (misalnya `$event->decrement(...)`, `$event->update(['available_quota' => ...])`, `Ticket::create(...)`, atau `DB::table('events')->...`).  
> **SELURUH mutasi kuota, klaim tiket, manajemen event, dan validasi check-in QR WAJIB melewati Service Layer (`TicketService` / `EventService`).**

### 4.1 Matriks Tanggung Jawab Per Layer

| Layer | Diperbolehkan (Allowed) | Dilarang Keras (Forbidden) |
| :--- | :--- | :--- |
| **Blade View (Tier 1)** | Render HTML/Bootstrap 5, memanggil REST API via Fetch/Axios, menampilkan QR Code dari `ticket_code`. | Query Eloquent (`@php Event::all() @endphp`), mutasi kuota, memanggil Service/Model langsung di template Blade. |
| **Controller (Tier 2)** | Menerima FormRequest, memanggil method `EventService`/`TicketService`, mengembalikan `ApiResource` / JSON response. | Query mutasi Eloquent (`create`, `update`, `decrement`, `delete`), blok `DB::transaction`, validasi inline besar, logika bisnis `if ($available_quota <= 0)`. |
| **FormRequest (Tier 2)** | Validasi format input (`rules()`), pesan validasi, dan pengecekan otorisasi dasar (`authorize()`). | Mutasi database, manipulasi kuota, atau efek samping bisnis. |
| **Service Layer (Tier 2)** | Seluruh aturan bisnis, `DB::transaction`, `lockForUpdate()`, mutasi kuota, penerbitan tiket, validasi check-in, melempar Domain Exceptions. | Mengakses global HTTP Request (`request()`), merender Blade View, atau mengembalikan `JsonResponse` langsung. |
| **API Resource (Tier 2)** | Memformat struktur JSON konsisten dari Model/Collection. | Menjalankan mutasi database atau query berat (N+1) yang tidak di-eager-load. |

### 4.2 Perbandingan Anti-Pattern vs. Correct Pattern

**SALAH (Anti-Pattern — Melanggar Arsitektur & Rentan Race Condition):**
```php
// DILARANG: Mutasi kuota & logika bisnis langsung di Controller
public function claim(Request $request, Event $event)
{
    if ($event->available_quota > 0) {
        $event->decrement('available_quota'); // Race condition!
        $ticket = Ticket::create([...]);
        return response()->json($ticket, 201);
    }
    return response()->json(['message' => 'Habis'], 409);
}
```

**BENAR (Thin Controller + FormRequest + Service Layer + API Resource):**
```php
// BENAR: Controller tipis mendelegasikan penuh ke TicketService
public function claim(ClaimTicketRequest $request, Event $event): JsonResponse
{
    $ticket = $this->ticketService->claimTicket(
        student: $request->user(),
        eventId: $event->id,
    );

    return (new TicketResource($ticket))
        ->additional([
            'status' => 'success',
            'message' => 'E-ticket berhasil diklaim.',
        ])
        ->response()
        ->setStatusCode(Response::HTTP_CREATED);
}
```

---

## 5. Blueprint Struktur Direktori Proyek

Struktur direktori target pada aplikasi Laravel ini dirancang agar setiap layer mudah ditemukan dan diaudit:

```text
app/
├── Enums/
│   ├── EventStatus.php              # DRAFT, PUBLISHED, CLOSED, CANCELLED
│   ├── TicketStatus.php             # CLAIMED, CHECKED_IN
│   └── UserRole.php                 # student, organizer
├── Exceptions/
│   ├── DuplicateTicketClaimException.php
│   ├── InvalidQuotaAdjustmentException.php
│   ├── QuotaExhaustedException.php
│   ├── TicketAlreadyCheckedInException.php
│   └── TicketNotFoundException.php
├── Http/
│   ├── Controllers/
│   │   ├── Api/
│   │   │   └── V1/
│   │   │       ├── AuthController.php
│   │   │       ├── CheckInController.php
│   │   │       ├── EventController.php
│   │   │       └── TicketController.php
│   │   └── Web/
│   │       └── PageController.php   # Hanya merender Blade shell (Tier 1)
│   ├── Middleware/
│   │   └── EnsureUserHasRole.php
│   ├── Requests/
│   │   ├── Auth/
│   │   │   ├── LoginRequest.php
│   │   │   └── RegisterRequest.php
│   │   ├── Event/
│   │   │   ├── StoreEventRequest.php
│   │   │   └── UpdateEventRequest.php
│   │   └── Ticket/
│   │       ├── CheckInTicketRequest.php
│   │       └── ClaimTicketRequest.php
│   └── Resources/
│       ├── EventResource.php
│       ├── TicketResource.php
│       └── UserResource.php
├── Models/
│   ├── Event.php
│   ├── Ticket.php
│   └── User.php
└── Services/
    ├── EventService.php
    └── TicketService.php

database/
├── factories/
├── migrations/
│   ├── ..._add_role_and_campus_fields_to_users_table.php
│   ├── ..._create_events_table.php
│   ├── ..._add_price_to_events_table.php
│   └── ..._create_tickets_table.php
└── seeders/

resources/
└── views/
    ├── layouts/
    │   └── app.blade.php            # Bootstrap 5 layout & API client helper
    ├── auth/
    ├── student/                     # Katalog Event, Tiket Saya, QR Modal
    └── organizer/                   # Dashboard Event, Form Event, QR Scanner

routes/
├── api.php                          # Seluruh endpoint /api/v1/* (Tier 2)
└── web.php                          # Shell routing untuk Blade UI (Tier 1)

tests/
├── Feature/
│   ├── AuthApiTest.php
│   ├── EventManagementTest.php
│   ├── TicketClaimConcurrencyTest.php
│   └── TicketCheckInTest.php
└── Unit/
    ├── EventServiceTest.php
    └── TicketServiceTest.php
```

---

## 6. Strategi Verifikasi & Pengujian

Untuk membuktikan keandalan arsitektur sebelum evaluasi UAS, pengujian dibagi menjadi tiga lapis:

1. **Automated Feature Tests (PHPUnit):**
   - Verifikasi RBAC (Mahasiswa tidak bisa akses endpoint Panitia, Panitia tidak bisa check-in event panitia lain).
   - Verifikasi kontrak respons JSON (`200`, `201`, `401`, `403`, `404`, `409`, `422`) melalui API Resources.
   - Verifikasi skenario check-in QR: scan pertama `200 OK` (`CLAIMED` -> `CHECKED_IN`), scan kedua `409 Conflict`, kode palsu `404 Not Found`.
2. **High-Concurrency Stress Test (The 30% Hard Problem):**
   - Menjalankan **100 request paralel sesungguhnya** terhadap server Laravel + MySQL InnoDB (menggunakan script PHP multi-cURL / `GuzzleHttp\Pool` / `k6`) untuk event dengan `available_quota = 5`.
   - Assertion wajib:
     - `count(status === 201) === 5`
     - `count(status === 409) === 95`
     - `events.available_quota === 0`
     - `COUNT(tickets WHERE event_id = X) === 5`
3. **Architectural Audit:**
   - Memastikan tidak ada pemanggilan `decrement`, `increment`, `create`, `update`, atau `DB::transaction` di dalam `app/Http/Controllers/` maupun `resources/views/`.
