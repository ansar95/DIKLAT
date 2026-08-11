# Database Blueprint — DIKLAT RSUD Daya

Dokumen ini adalah **blueprint skema database** untuk aplikasi DIKLAT. Blueprint ini **bukan migration** — implementasi migration akan dibuat pada prompt/modul berikutnya.

**Status saat ini:** Master Data (Prompt 03), Pemohon (Prompt 04), dan Engine Pengajuan (Prompt 05) sudah dimigrasi. Tabel pengajuan aktif: `applications`, `application_hospital_unit`, `application_members`, `application_documents`, `application_activities`, `registration_sequences`. Workflow lanjutan (`application_reviews`), surat, dan pembayaran belum dibuat.

> Catatan: bagian skema `applications` di blueprint ini sebagian historis (`application_types` / `work_units`). Implementasi aktual memakai `services` + `hospital_units` + `form_data` JSON. Rujukan operasional: `docs/APPLICATIONS.md`.

---

## Prinsip Desain

| Prinsip | Penerapan |
|---------|-----------|
| Primary key domain | `UUID` (`char(36)`), non-incrementing |
| Soft delete | Kolom `deleted_at` pada semua tabel domain |
| Auth user | `users.id` tetap `bigint` (Laravel standard) |
| Pengajuan | Kolom `type` (enum string) membedakan izin penelitian vs pengambilan data |
| Audit | `created_at`, `updated_at` pada semua tabel |
| Workflow | Tabel `application_reviews` mencatat setiap transisi status |

Enum aplikasi yang sudah didefinisikan di kode:

- `ApplicationType`: `research_permit`, `data_collection_permit`
- `ApplicationStatus` (aktif): `draft`, `awaiting_verification`, `revision_required`, `awaiting_payment`, `awaiting_approval`, `completed`, `rejected`, `cancelled`

---

## Diagram ER

```mermaid
erDiagram
    users ||--o{ applications : "processed_by"
    users ||--o{ application_reviews : "reviewed_by"
    users ||--o{ letters : "issued_by"
    users ||--o{ notifications : "notifiable"

    institutions ||--o{ applicants : "belongs_to"
    institutions ||--o{ applications : "origin_institution"

    applicants ||--o{ applications : "submits"

    application_types ||--o{ applications : "categorizes"

    work_units ||--o{ applications : "target_unit"

    applications ||--o{ application_documents : "has"
    applications ||--o{ application_reviews : "workflow"
    applications ||--o| letters : "generates"

    letter_templates ||--o{ letters : "uses"
    letter_templates ||--o{ letter_numbers : "sequences"

    letters ||--o| letter_numbers : "numbered_by"

    users {
        bigint id PK
        string name
        string email UK
        string password
        timestamp email_verified_at
        timestamps created_at_updated_at
    }

    applicants {
        uuid id PK
        uuid institution_id FK
        string full_name
        string email
        string phone
        string identity_number
        string academic_title
        string study_program
        text address
        boolean is_active
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    institutions {
        uuid id PK
        string code UK
        string name
        string type
        string city
        string contact_person
        string contact_phone
        boolean is_active
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    work_units {
        uuid id PK
        string code UK
        string name
        string description
        boolean is_active
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    application_types {
        uuid id PK
        string code UK
        string name
        string slug UK
        text description
        boolean is_active
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    applications {
        uuid id PK
        string application_number UK
        uuid applicant_id FK
        uuid application_type_id FK
        uuid institution_id FK
        uuid work_unit_id FK
        string type
        string status
        string title
        text purpose
        date start_date
        date end_date
        json metadata
        bigint processed_by FK
        timestamp submitted_at
        timestamp completed_at
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    application_documents {
        uuid id PK
        uuid application_id FK
        string document_type
        string file_name
        string file_path
        string mime_type
        unsigned_int file_size
        string uploaded_by_type
        uuid uploaded_by_id
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    application_reviews {
        uuid id PK
        uuid application_id FK
        bigint reviewer_id FK
        string from_status
        string to_status
        string action
        text notes
        json metadata
        timestamp reviewed_at
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    letter_templates {
        uuid id PK
        string code UK
        string name
        string application_type
        text header_html
        text body_html
        text footer_html
        json variables
        boolean is_active
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    letters {
        uuid id PK
        uuid application_id FK
        uuid letter_template_id FK
        uuid letter_number_id FK
        string letter_number UK
        string subject
        text content_html
        string file_path
        string status
        bigint issued_by FK
        timestamp issued_at
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    letter_numbers {
        uuid id PK
        uuid letter_template_id FK
        string prefix
        unsigned_int sequence
        unsigned_small_int year
        string formatted_number UK
        uuid letter_id FK
        timestamp reserved_at
        timestamp used_at
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    settings {
        uuid id PK
        string group
        string key UK
        text value
        string type
        boolean is_public
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    notifications {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
        timestamps created_at_updated_at
    }
```

---

## Tabel Detail

### `users`

Tabel autentikasi Laravel. **Tidak** menggunakan UUID (tetap `bigint` auto-increment).

| Kolom | Tipe | Constraints | Keterangan |
|-------|------|-------------|------------|
| `id` | `bigint unsigned` | PK, AI | Identifier user |
| `name` | `varchar(255)` | NOT NULL | Nama petugas |
| `email` | `varchar(255)` | NOT NULL, UNIQUE | Email login |
| `email_verified_at` | `timestamp` | NULL | Verifikasi email |
| `password` | `varchar(255)` | NOT NULL | Hash bcrypt |
| `remember_token` | `varchar(100)` | NULL | Session remember |
| `created_at` | `timestamp` | NULL | |
| `updated_at` | `timestamp` | NULL | |

**Relasi:** `hasMany` applications (processed_by), application_reviews, letters, notifications.

---

### `applicants` (pemohon)

| Kolom | Tipe | Constraints | Keterangan |
|-------|------|-------------|------------|
| `id` | `uuid` | PK | |
| `institution_id` | `uuid` | FK → institutions.id, NULL | Instansi asal |
| `full_name` | `varchar(255)` | NOT NULL | Nama lengkap |
| `email` | `varchar(255)` | NOT NULL | Kontak email |
| `phone` | `varchar(30)` | NULL | Nomor telepon |
| `identity_number` | `varchar(50)` | NULL | NIK/NIM |
| `academic_title` | `varchar(100)` | NULL | Gelar |
| `study_program` | `varchar(255)` | NULL | Program studi |
| `address` | `text` | NULL | Alamat |
| `is_active` | `boolean` | DEFAULT true | Status aktif |
| `created_at` | `timestamp` | NULL | |
| `updated_at` | `timestamp` | NULL | |
| `deleted_at` | `timestamp` | NULL | Soft delete |

**Index:** `email`, `institution_id`, `is_active`.

---

### `institutions`

| Kolom | Tipe | Constraints | Keterangan |
|-------|------|-------------|------------|
| `id` | `uuid` | PK | |
| `code` | `varchar(50)` | UNIQUE, NOT NULL | Kode instansi |
| `name` | `varchar(255)` | NOT NULL | Nama institusi |
| `type` | `varchar(50)` | NULL | universitas, rumah_sakit, lembaga, dll. |
| `city` | `varchar(100)` | NULL | Kota |
| `contact_person` | `varchar(255)` | NULL | PIC |
| `contact_phone` | `varchar(30)` | NULL | Telepon PIC |
| `is_active` | `boolean` | DEFAULT true | |
| `created_at` | `timestamp` | NULL | |
| `updated_at` | `timestamp` | NULL | |
| `deleted_at` | `timestamp` | NULL | |

---

### `work_units`

Unit kerja tujuan penelitian/pengambilan data di RSUD Daya.

| Kolom | Tipe | Constraints | Keterangan |
|-------|------|-------------|------------|
| `id` | `uuid` | PK | |
| `code` | `varchar(50)` | UNIQUE, NOT NULL | Kode unit |
| `name` | `varchar(255)` | NOT NULL | Nama unit kerja |
| `description` | `text` | NULL | Deskripsi |
| `is_active` | `boolean` | DEFAULT true | |
| `created_at` | `timestamp` | NULL | |
| `updated_at` | `timestamp` | NULL | |
| `deleted_at` | `timestamp` | NULL | |

---

### `application_types`

Master data jenis pengajuan (referensi UI Master Data → Jenis Pengajuan).

| Kolom | Tipe | Constraints | Keterangan |
|-------|------|-------------|------------|
| `id` | `uuid` | PK | |
| `code` | `varchar(50)` | UNIQUE, NOT NULL | Kode internal |
| `name` | `varchar(255)` | NOT NULL | Label tampilan |
| `slug` | `varchar(100)` | UNIQUE, NOT NULL | research-permit, data-collection-permit |
| `description` | `text` | NULL | |
| `is_active` | `boolean` | DEFAULT true | |
| `created_at` | `timestamp` | NULL | |
| `updated_at` | `timestamp` | NULL | |
| `deleted_at` | `timestamp` | NULL | |

---

### `applications`

Tabel inti permohonan. Kolom `type` menyimpan nilai enum `ApplicationType` (`research_permit` / `data_collection_permit`) — **bukan polymorphic**, cukup discriminated by type field + optional FK ke `application_types`.

| Kolom | Tipe | Constraints | Keterangan |
|-------|------|-------------|------------|
| `id` | `uuid` | PK | |
| `application_number` | `varchar(50)` | UNIQUE, NOT NULL | Nomor registrasi permohonan |
| `applicant_id` | `uuid` | FK → applicants.id | Pemohon |
| `application_type_id` | `uuid` | FK → application_types.id | Referensi master |
| `institution_id` | `uuid` | FK → institutions.id, NULL | Instansi asal (denormalized) |
| `work_unit_id` | `uuid` | FK → work_units.id, NULL | Unit tujuan |
| `type` | `varchar(50)` | NOT NULL | `research_permit` / `data_collection_permit` |
| `status` | `varchar(50)` | NOT NULL, DEFAULT `draft` | `ApplicationStatus` enum |
| `title` | `varchar(500)` | NOT NULL | Judul penelitian/kegiatan |
| `purpose` | `text` | NULL | Tujuan/ringkasan |
| `start_date` | `date` | NULL | Periode mulai |
| `end_date` | `date` | NULL | Periode selesai |
| `metadata` | `json` | NULL | Field spesifik per type |
| `processed_by` | `bigint unsigned` | FK → users.id, NULL | Petugas penanggung jawab |
| `submitted_at` | `timestamp` | NULL | Waktu submit |
| `completed_at` | `timestamp` | NULL | Waktu selesai |
| `created_at` | `timestamp` | NULL | |
| `updated_at` | `timestamp` | NULL | |
| `deleted_at` | `timestamp` | NULL | |

**Index:** `status`, `type`, `applicant_id`, `submitted_at`, composite `(status, type)`.

**Metadata JSON contoh:**
- Penelitian: `{ "research_method", "supervisor_name", "ethics_approval_number" }`
- Pengambilan data: `{ "data_scope", "data_period", "requested_variables" }`

---

### `application_documents`

| Kolom | Tipe | Constraints | Keterangan |
|-------|------|-------------|------------|
| `id` | `uuid` | PK | |
| `application_id` | `uuid` | FK → applications.id | |
| `document_type` | `varchar(100)` | NOT NULL | proposal, ktm, surat_pengantar, dll. |
| `file_name` | `varchar(255)` | NOT NULL | Nama asli file |
| `file_path` | `varchar(500)` | NOT NULL | Path storage |
| `mime_type` | `varchar(100)` | NULL | |
| `file_size` | `unsigned int` | NULL | Bytes |
| `uploaded_by_type` | `varchar(255)` | NULL | Polymorphic (User/Applicant) |
| `uploaded_by_id` | `uuid` | NULL | Polymorphic id |
| `created_at` | `timestamp` | NULL | |
| `updated_at` | `timestamp` | NULL | |
| `deleted_at` | `timestamp` | NULL | |

Upload constraints mengacu `config('diklat.uploads')`: max 5120 KB, MIME pdf/jpg/png/doc/docx.

---

### `application_reviews` (workflow logs)

Mencatat setiap aksi review/transisi status — menggantikan log terpisah jika cukup satu tabel.

| Kolom | Tipe | Constraints | Keterangan |
|-------|------|-------------|------------|
| `id` | `uuid` | PK | |
| `application_id` | `uuid` | FK → applications.id | |
| `reviewer_id` | `bigint unsigned` | FK → users.id, NULL | Petugas |
| `from_status` | `varchar(50)` | NULL | Status sebelum |
| `to_status` | `varchar(50)` | NOT NULL | Status sesudah |
| `action` | `varchar(100)` | NOT NULL | submit, approve, reject, request_revision, issue_letter |
| `notes` | `text` | NULL | Catatan reviewer |
| `metadata` | `json` | NULL | Data tambahan |
| `reviewed_at` | `timestamp` | NOT NULL | Waktu aksi |
| `created_at` | `timestamp` | NULL | |
| `updated_at` | `timestamp` | NULL | |
| `deleted_at` | `timestamp` | NULL | |

---

### `letter_templates`

| Kolom | Tipe | Constraints | Keterangan |
|-------|------|-------------|------------|
| `id` | `uuid` | PK | |
| `code` | `varchar(50)` | UNIQUE, NOT NULL | Kode template |
| `name` | `varchar(255)` | NOT NULL | Nama template |
| `application_type` | `varchar(50)` | NULL | Filter by type pengajuan |
| `header_html` | `text` | NULL | Kop surat |
| `body_html` | `text` | NOT NULL | Isi template (placeholders) |
| `footer_html` | `text` | NULL | Penutup |
| `variables` | `json` | NULL | Daftar placeholder |
| `is_active` | `boolean` | DEFAULT true | |
| `created_at` | `timestamp` | NULL | |
| `updated_at` | `timestamp` | NULL | |
| `deleted_at` | `timestamp` | NULL | |

---

### `letters`

Surat izin yang diterbitkan.

| Kolom | Tipe | Constraints | Keterangan |
|-------|------|-------------|------------|
| `id` | `uuid` | PK | |
| `application_id` | `uuid` | FK → applications.id, UNIQUE | Satu surat per pengajuan |
| `letter_template_id` | `uuid` | FK → letter_templates.id | |
| `letter_number_id` | `uuid` | FK → letter_numbers.id, NULL | Referensi nomor |
| `letter_number` | `varchar(100)` | UNIQUE, NOT NULL | Nomor surat tampilan |
| `subject` | `varchar(500)` | NOT NULL | Perihal |
| `content_html` | `text` | NOT NULL | Render final |
| `file_path` | `varchar(500)` | NULL | PDF generated |
| `status` | `varchar(50)` | DEFAULT `draft` | draft, issued, revoked |
| `issued_by` | `bigint unsigned` | FK → users.id, NULL | |
| `issued_at` | `timestamp` | NULL | |
| `created_at` | `timestamp` | NULL | |
| `updated_at` | `timestamp` | NULL | |
| `deleted_at` | `timestamp` | NULL | |

---

### `letter_numbers` (nomor surat)

Penomoran otomatis per template/tahun.

| Kolom | Tipe | Constraints | Keterangan |
|-------|------|-------------|------------|
| `id` | `uuid` | PK | |
| `letter_template_id` | `uuid` | FK → letter_templates.id | |
| `prefix` | `varchar(50)` | NOT NULL | Prefix institusi |
| `sequence` | `unsigned int` | NOT NULL | Urutan |
| `year` | `unsigned small int` | NOT NULL | Tahun |
| `formatted_number` | `varchar(100)` | UNIQUE, NOT NULL | Contoh: 001/DIKLAT/2026 |
| `letter_id` | `uuid` | FK → letters.id, NULL | Terisi saat dipakai |
| `reserved_at` | `timestamp` | NULL | Reservasi nomor |
| `used_at` | `timestamp` | NULL | Finalisasi |
| `created_at` | `timestamp` | NULL | |
| `updated_at` | `timestamp` | NULL | |
| `deleted_at` | `timestamp` | NULL | |

**Unique constraint:** `(letter_template_id, year, sequence)`.

---

### `settings`

Key-value store konfigurasi aplikasi (identitas, format nomor, preferensi UI).

| Kolom | Tipe | Constraints | Keterangan |
|-------|------|-------------|------------|
| `id` | `uuid` | PK | |
| `group` | `varchar(100)` | NOT NULL | general, letter, notification |
| `key` | `varchar(100)` | UNIQUE, NOT NULL | Setting key |
| `value` | `text` | NULL | Nilai serialized |
| `type` | `varchar(20)` | DEFAULT `string` | string, integer, boolean, json |
| `is_public` | `boolean` | DEFAULT false | Expose ke frontend |
| `created_at` | `timestamp` | NULL | |
| `updated_at` | `timestamp` | NULL | |
| `deleted_at` | `timestamp` | NULL | |

---

### `notifications` (Laravel)

Menggunakan struktur default Laravel Notifications (database channel).

| Kolom | Tipe | Constraints | Keterangan |
|-------|------|-------------|------------|
| `id` | `uuid` | PK | Laravel 10+ uuid id |
| `type` | `varchar(255)` | NOT NULL | Class notification |
| `notifiable_type` | `varchar(255)` | NOT NULL | Polymorphic |
| `notifiable_id` | `bigint unsigned` | NOT NULL | User id |
| `data` | `text` | NOT NULL | JSON payload |
| `read_at` | `timestamp` | NULL | |
| `created_at` | `timestamp` | NULL | |
| `updated_at` | `timestamp` | NULL | |

---

## Tabel Laravel Pendukung (sudah ada)

| Tabel | Keterangan |
|-------|------------|
| `password_reset_tokens` | Reset password |
| `sessions` | Session driver database |
| `cache` / `cache_locks` | Cache store database |
| `jobs` / `job_batches` / `failed_jobs` | Queue database |

---

## Mapping Model → Base Class

| Model | Extends | PK | Soft Delete |
|-------|---------|-----|-------------|
| `User` | `Authenticatable` | bigint | ❌ |
| Semua domain model | `BaseModel` | uuid | ✅ |

`BaseModel` traits: `HasUuid`, `SoftDeletes`; `$incrementing = false`, `$keyType = 'string'`.

---

## Referensi

- Skema ringkas developer: [`../database/blueprints/SCHEMA.md`](../database/blueprints/SCHEMA.md)
- Enum status/type: `app/Support/Enums/`
