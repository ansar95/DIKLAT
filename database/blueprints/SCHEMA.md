# Schema Reference — DIKLAT RSUD Daya

Referensi cepat skema database. Detail lengkap: [`docs/DATABASE_BLUEPRINT.md`](../../docs/DATABASE_BLUEPRINT.md).

**Status:** Blueprint only — migration domain belum diimplementasikan.

---

## Konvensi

- **PK domain:** `uuid` (char 36)
- **PK users:** `bigint` auto-increment
- **Soft delete:** `deleted_at` pada tabel domain
- **Timestamps:** `created_at`, `updated_at`

---

## Tabel Ringkas

### `users` *(exists)*

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| name | varchar(255) | |
| email | varchar(255) UK | |
| email_verified_at | timestamp | nullable |
| password | varchar(255) | |
| remember_token | varchar(100) | nullable |
| created_at, updated_at | timestamp | |

---

### `institutions`

| Column | Type | FK |
|--------|------|-----|
| id | uuid PK | |
| code | varchar(50) UK | |
| name | varchar(255) | |
| type | varchar(50) | nullable |
| city | varchar(100) | nullable |
| contact_person | varchar(255) | nullable |
| contact_phone | varchar(30) | nullable |
| is_active | boolean | default true |
| created_at, updated_at, deleted_at | timestamp | |

---

### `work_units`

| Column | Type | FK |
|--------|------|-----|
| id | uuid PK | |
| code | varchar(50) UK | |
| name | varchar(255) | |
| description | text | nullable |
| is_active | boolean | default true |
| created_at, updated_at, deleted_at | timestamp | |

---

### `application_types`

| Column | Type | FK |
|--------|------|-----|
| id | uuid PK | |
| code | varchar(50) UK | |
| name | varchar(255) | |
| slug | varchar(100) UK | |
| description | text | nullable |
| is_active | boolean | default true |
| created_at, updated_at, deleted_at | timestamp | |

---

### `applicants`

| Column | Type | FK |
|--------|------|-----|
| id | uuid PK | |
| institution_id | uuid | → institutions.id |
| full_name | varchar(255) | |
| email | varchar(255) | |
| phone | varchar(30) | nullable |
| identity_number | varchar(50) | nullable |
| academic_title | varchar(100) | nullable |
| study_program | varchar(255) | nullable |
| address | text | nullable |
| is_active | boolean | default true |
| created_at, updated_at, deleted_at | timestamp | |

---

### `applications`

| Column | Type | FK |
|--------|------|-----|
| id | uuid PK | |
| application_number | varchar(50) UK | |
| applicant_id | uuid | → applicants.id |
| application_type_id | uuid | → application_types.id |
| institution_id | uuid | → institutions.id, nullable |
| work_unit_id | uuid | → work_units.id, nullable |
| type | varchar(50) | research_permit \| data_collection_permit |
| status | varchar(50) | default draft |
| title | varchar(500) | |
| purpose | text | nullable |
| start_date, end_date | date | nullable |
| metadata | json | nullable |
| processed_by | bigint | → users.id, nullable |
| submitted_at, completed_at | timestamp | nullable |
| created_at, updated_at, deleted_at | timestamp | |

**Indexes:** status, type, applicant_id, submitted_at

---

### `application_documents`

| Column | Type | FK |
|--------|------|-----|
| id | uuid PK | |
| application_id | uuid | → applications.id |
| document_type | varchar(100) | |
| file_name | varchar(255) | |
| file_path | varchar(500) | |
| mime_type | varchar(100) | nullable |
| file_size | unsigned int | nullable |
| uploaded_by_type | varchar(255) | polymorphic |
| uploaded_by_id | uuid | polymorphic |
| created_at, updated_at, deleted_at | timestamp | |

---

### `application_reviews`

| Column | Type | FK |
|--------|------|-----|
| id | uuid PK | |
| application_id | uuid | → applications.id |
| reviewer_id | bigint | → users.id, nullable |
| from_status | varchar(50) | nullable |
| to_status | varchar(50) | |
| action | varchar(100) | |
| notes | text | nullable |
| metadata | json | nullable |
| reviewed_at | timestamp | |
| created_at, updated_at, deleted_at | timestamp | |

---

### `letter_templates`

| Column | Type | FK |
|--------|------|-----|
| id | uuid PK | |
| code | varchar(50) UK | |
| name | varchar(255) | |
| application_type | varchar(50) | nullable |
| header_html, body_html, footer_html | text | |
| variables | json | nullable |
| is_active | boolean | default true |
| created_at, updated_at, deleted_at | timestamp | |

---

### `letters`

| Column | Type | FK |
|--------|------|-----|
| id | uuid PK | |
| application_id | uuid UK | → applications.id |
| letter_template_id | uuid | → letter_templates.id |
| letter_number_id | uuid | → letter_numbers.id, nullable |
| letter_number | varchar(100) UK | |
| subject | varchar(500) | |
| content_html | text | |
| file_path | varchar(500) | nullable |
| status | varchar(50) | default draft |
| issued_by | bigint | → users.id, nullable |
| issued_at | timestamp | nullable |
| created_at, updated_at, deleted_at | timestamp | |

---

### `letter_numbers`

| Column | Type | FK |
|--------|------|-----|
| id | uuid PK | |
| letter_template_id | uuid | → letter_templates.id |
| prefix | varchar(50) | |
| sequence | unsigned int | |
| year | unsigned small int | |
| formatted_number | varchar(100) UK | |
| letter_id | uuid | → letters.id, nullable |
| reserved_at, used_at | timestamp | nullable |
| created_at, updated_at, deleted_at | timestamp | |

**Unique:** (letter_template_id, year, sequence)

---

### `settings`

| Column | Type | FK |
|--------|------|-----|
| id | uuid PK | |
| group | varchar(100) | |
| key | varchar(100) UK | |
| value | text | nullable |
| type | varchar(20) | default string |
| is_public | boolean | default false |
| created_at, updated_at, deleted_at | timestamp | |

---

### `notifications` *(Laravel)*

| Column | Type | FK |
|--------|------|-----|
| id | uuid PK | |
| type | varchar(255) | notification class |
| notifiable_type | varchar(255) | |
| notifiable_id | bigint | → users.id |
| data | text | JSON |
| read_at | timestamp | nullable |
| created_at, updated_at | timestamp | |

---

## Relasi Utama

```
institutions 1──∞ applicants
applicants 1──∞ applications
application_types 1──∞ applications
work_units 1──∞ applications
applications 1──∞ application_documents
applications 1──∞ application_reviews
applications 1──1 letters
letter_templates 1──∞ letters
letter_templates 1──∞ letter_numbers
users 1──∞ application_reviews
users 1──∞ letters (issued_by)
```

---

## Enum Reference

**ApplicationType:** `research_permit`, `data_collection_permit`

**ApplicationStatus:** `draft`, `submitted`, `in_review`, `revision_required`, `approved`, `rejected`, `letter_issued`, `completed`, `cancelled`

Source: `app/Support/Enums/`
