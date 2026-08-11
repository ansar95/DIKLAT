# Laporan & Arsip Digital

Dokumentasi Prompt 13 — DIKLAT RSUD Daya.

## Menu

| Submenu | Route |
|---------|-------|
| Ringkasan | `/laporan` |
| Laporan Permohonan | `/laporan/permohonan` |
| Laporan Penelitian | `/laporan/penelitian` |
| Laporan Pengambilan Data | `/laporan/pengambilan-data` |
| Laporan Pembayaran | `/laporan/pembayaran` |
| Laporan Pendapatan | `/laporan/pendapatan` |
| Laporan Surat Izin | `/laporan/surat-izin` |
| Arsip Surat | `/laporan/arsip-surat` |
| Arsip Dokumen | `/laporan/arsip-dokumen` |
| Audit Trail | `/laporan/audit-trail` |

## Ringkasan

Modul laporan operasional dan arsip digital seluruh siklus permohonan. Data diambil dari `ReportService` / `ReportRepository` dengan filter global yang konsisten.

## Arsitektur

| Layer | Kelas |
|-------|--------|
| Livewire | `App\Livewire\Reports\*` |
| Filter trait | `InteractsWithReportFilters`, `InteractsWithReportTable` |
| Export trait | `InteractsWithReportExports` |
| Service | `App\Services\Report\ReportService` |
| Repository | `App\Repositories\ReportRepository` |
| Policy / Gate | `reports.view`, `reports.export`, `reports.print` |
| Surat (download/resend) | `App\Services\Approval\ApprovalService` (reuse) |

## Filter Global

Filter tersedia di partial `livewire/reports/partials/filter-panel.blade.php`:

| Filter | Keterangan |
|--------|------------|
| Periode | Hari ini, minggu, bulan, tahun, 30 hari, 12 bulan, kustom |
| Jenis Layanan | Penelitian / Pengambilan Data |
| Status Permohonan | Status operasional |
| Kampus, Prodi, Jurusan, Jenjang | Data pemohon |
| Unit Tujuan | Relasi unit rumah sakit |
| Verifikator | Petugas verifikasi berkas |
| Penandatangan | Penandatangan surat |
| Pencarian | Nomor registrasi, pemohon, judul |
| Modul / Pengguna / Tipe Aktivitas | Khusus Audit Trail |

Tombol **Reset Filter** mengembalikan default periode 12 bulan terakhir.

> Metode pembayaran tidak ditampilkan sebagai filter karena skema saat ini hanya mencatat transfer bank (`sender_bank`, dll.) tanpa field `payment_method`.

## Halaman

### Ringkasan (`Summary`)

Statistik dari `summaryStats()`: total permohonan, penelitian, pengambilan data, surat terbit, pendapatan, ditolak, revisi, rata-rata SLA. Quick links ke sub-laporan.

### Laporan Permohonan (`Applications`)

Tabel permohonan dengan kolom registrasi, pemohon, jenis, judul, kampus/prodi, status, tanggal pengajuan, SLA, petugas terakhir, nomor surat. Route preset:

- `reports.research` → filter jenis penelitian
- `reports.data-collection` → filter jenis pengambilan data

### Laporan Pembayaran (`Payments`)

Kartu total tagihan/lunas/belum lunas + tabel invoice.

### Laporan Pendapatan (`Revenue`)

Grafik pendapatan harian/bulanan/tahunan via `window.diklatChart` + ringkasan angka.

### Laporan Surat Izin (`Letters`)

Tabel surat terbit dengan preview, download, cetak, kirim ulang email. Export Excel/CSV/PDF.

### Arsip Surat (`LetterArchive`)

Mirip arsip persetujuan dengan filter laporan global. Preview, download, cetak, verifikasi QR (`letters.verify`), resend, hint `emailed_at`.

### Arsip Dokumen (`DocumentArchive`)

Dokumen persyaratan ditampilkan per kelompok permohonan. Preview URL, download via Storage. Versi = `updated_at`.

### Audit Trail (`AuditTrail`)

Gabungan aktivitas permohonan, pemohon, dan autentikasi (login). Filter modul, pengguna, periode.

## Export

Partial `export-actions.blade.php`: Excel, CSV, PDF (Gate `reports.export`), Cetak (Gate `reports.print`).

| Export Class | PDF View |
|--------------|----------|
| `ReportApplicationsExport` | `exports/report-applications-pdf` |
| `ReportPaymentsExport` | `exports/report-payments-pdf` |
| `ReportLettersExport` | `exports/report-letters-pdf` |
| `ReportDocumentsExport` | `exports/report-documents-pdf` |
| `ReportAuditTrailExport` | `exports/report-audit-pdf` |

Header PDF: **DIKLAT RSUD Daya**, warna `#6E0323`.

## Hak Akses

| Permission | Fungsi |
|------------|--------|
| `reports.view` | Akses semua halaman laporan |
| `reports.export` | Export Excel, CSV, PDF |
| `reports.print` | Tombol cetak (window.print) |

## Testing

```bash
php artisan test --filter=Report
```

File: `tests/Feature/Report/ReportModuleTest.php`
