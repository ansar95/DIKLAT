# DIKLAT RSUD Daya

Sistem pengelolaan **izin penelitian** dan **izin pengambilan data** untuk Bidang Pendidikan dan Pelatihan (DIKLAT) — RSUD Daya Kota Makassar.

---

## Stack Teknologi

| Layer | Teknologi |
|-------|-----------|
| Backend | Laravel 13, PHP 8.3+ |
| Frontend | Livewire 4, Blade, Alpine.js (via Livewire) |
| Styling | Tailwind CSS 4, Vite 8 |
| Database | MySQL |
| Icons | blade-heroicons |
| Queue | Database driver |
| Cache / Session | Database driver |

### Arsitektur Aplikasi

Repository · Service · DTO · Action · FormRequest · Policy · Observer · Event · Listener · Queue · Notification · Mail · UUID · SoftDeletes

---

## Status Proyek

**Prompt 01 — Foundation: ✅ Selesai**  
**Prompt 02 — Design System & Layout: ✅ Selesai**  
**Prompt 03 — Database & Master Data: ✅ Selesai**  
**Prompt 04 — Manajemen Pemohon: ✅ Selesai**  
**Prompt 05 — Engine Pengajuan: ✅ Selesai**  
**Prompt 06 — Verifikasi Berkas: ✅ Selesai**  
**Prompt 07 — Penetapan Tarif: ✅ Selesai**  
**Prompt 08 — Modul Pembayaran (Upload Bukti Bayar): ✅ Selesai**  
**Prompt 09 — Modul Verifikasi Pembayaran: ✅ Selesai**  
**Prompt 10 — Modul Persetujuan & Penerbitan Surat Izin: ✅ Selesai**  
**Prompt 11 — Dashboard & Monitoring: ✅ Selesai**  
**Prompt 12 — Role & Permission (RBAC): ✅ Selesai**  
**Prompt 13 — Laporan & Arsip Digital: ✅ Selesai**

Yang sudah tersedia:

- Struktur folder & base classes (Repository, Service, DTO, Action, dll.)
- Design system + UI Kit + style guide
- Migration & seeder Master Data (14 tabel)
- CRUD lengkap 13 master dinamis (Livewire + Design System)
- Modul Manajemen Pemohon (wizard CRUD, filter, export, audit trail, event/notification)
- Engine Pengajuan generik (penelitian & pengambilan data, draft, nomor registrasi, upload persyaratan)
- Modul Verifikasi Berkas (per dokumen, revisi, email template, lanjut ke penetapan tarif)
- Modul Penetapan Tarif (invoice otomatis, rekening tujuan, email, portal invoice pemohon)
- Modul Pembayaran (upload bukti bayar, konfirmasi transfer, riwayat, email, audit trail)
- Modul Verifikasi Pembayaran (setujui / upload ulang / tolak, versioning bukti, email, export)
- Modul Persetujuan & Surat Izin (persetujuan akhir, PDF otomatis, QR verifikasi publik, arsip, email lampiran)
- Dashboard Monitoring (statistik real-time, grafik Chart.js, filter global, timeline, notifikasi, quick action, export)
- Autentikasi petugas (login/logout, session, middleware auth + active)
- Manajemen Pengguna & RBAC (users, roles, permissions, access matrix, login logs, profil)
- Dokumentasi: `docs/MASTER_DATA.md`, `docs/APPLICANTS.md`, `docs/APPLICATIONS.md`, `docs/VERIFICATION.md`, `docs/TARIFF_DETERMINATION.md`, `docs/PAYMENTS.md`, `docs/PAYMENT_VERIFICATION.md`, `docs/APPROVALS.md`, `docs/DASHBOARD.md`, `docs/ROLES_PERMISSIONS.md`, `docs/REPORTS.md`

**Belum diimplementasikan:** Workspace.

---

## Quick Start

### Prasyarat

- [Laragon](https://laravel.com/docs/installation#installation-using-laragon) (PHP 8.3+, Composer, Node.js)
- MySQL (database `appiapp1` sesuai `.env`)

### Instalasi

```bash
# Clone / buka project di Laragon
cd c:\laragon\www\appiapp1

# Install dependencies
composer install
npm install

# Environment
copy .env.example .env
php artisan key:generate

# Pastikan database MySQL `appiapp1` sudah dibuat di Laragon
php artisan migrate

# Build assets
npm run build
```

### Menjalankan Development Server

**Opsi 1 — Laragon:** Aktifkan virtual host Laragon, akses via browser.

**Opsi 2 — Manual (dua terminal):**

```bash
# Terminal 1 — Laravel
php artisan serve

# Terminal 2 — Vite HMR
npm run dev
```

**Opsi 3 — All-in-one (Composer script):**

```bash
composer dev
```

Menjalankan concurrently: `php artisan serve`, queue worker, log tail (Pail), dan `npm run dev`.

Akses aplikasi: [http://localhost:8000](http://localhost:8000) → login di `/login`, lalu dashboard.

```bash
# Seed RBAC + master data (membuat Super Admin)
php artisan db:seed
```

### MySQL (Laragon)

Ubah `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=diklat_rsud_daya
DB_USERNAME=root
DB_PASSWORD=
```

Buat database, lalu `php artisan migrate`.

### Variabel DIKLAT (opsional)

```env
DIKLAT_APP_NAME="DIKLAT RSUD Daya"
DIKLAT_INSTITUTION_NAME="RSUD Daya Kota Makassar"
DIKLAT_UNIT_NAME="Bidang Pendidikan dan Pelatihan"
DIKLAT_CITY=Makassar
DIKLAT_UPLOAD_DISK=local
DIKLAT_UPLOAD_MAX_KB=5120
```

---

## Dokumentasi

| Dokumen | Deskripsi |
|---------|-----------|
| [docs/user-guide/USER_GUIDE.md](docs/user-guide/USER_GUIDE.md) | **Manual book / user guide** (pemohon & petugas) + screenshot |
| [docs/user-guide/USER_GUIDE.pdf](docs/user-guide/USER_GUIDE.pdf) | Manual book lengkap dalam format **PDF** |
| [docs/user-guide/USER_GUIDE_PEMOHON.pdf](docs/user-guide/USER_GUIDE_PEMOHON.pdf) | Manual book khusus **pemohon** (PDF) |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Arsitektur folder, modul, routing, konvensi |
| [docs/DATABASE_BLUEPRINT.md](docs/DATABASE_BLUEPRINT.md) | Blueprint skema database + ER diagram |
| [docs/CODING_STANDARDS.md](docs/CODING_STANDARDS.md) | Standar coding & layering |
| [docs/DESIGN_SYSTEM.md](docs/DESIGN_SYSTEM.md) | Warna, tipografi, komponen UI |
| [database/blueprints/SCHEMA.md](database/blueprints/SCHEMA.md) | Referensi skema ringkas |

---

## Struktur Modul

| Modul | Route | Status |
|-------|-------|--------|
| Dashboard | `/dashboard` | Monitoring aktif |
| Master Data | `/master-data/*` | CRUD aktif |
| Pemohon | `/pemohon` | Modul aktif |
| Pengajuan | `/pengajuan/*` | Modul aktif |
| Verifikasi / Tarif / Bayar / Persetujuan | terkait menu sidebar | Modul aktif |
| Workspace | `/workspace` | Placeholder |
| Laporan | `/laporan/*` | Modul aktif |
| Pengaturan | `/pengaturan` | Placeholder |
| Login | `/login` | Auth petugas aktif |
| Manajemen Pengguna | `/manajemen-pengguna/*` | RBAC aktif |
| Profil | `/profil` | Aktif |

Default Super Admin (seeder): `superadmin` / `Password123!`

---

## Testing & Code Quality

```bash
# PHPUnit
php artisan test
# atau
composer test

# Laravel Pint (code formatter)
./vendor/bin/pint
```

---

## Lisensi

Aplikasi internal RSUD Daya Kota Makassar. Framework Laravel dilisensikan under [MIT license](https://opensource.org/licenses/MIT).
