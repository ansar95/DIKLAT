# Dashboard Monitoring

Dokumentasi Prompt 11 — DIKLAT RSUD Daya.

## Menu

- Dashboard → `/dashboard`

## Ringkasan

Dashboard Monitoring adalah pusat informasi operasional seluruh siklus permohonan (pengajuan → verifikasi → tarif → pembayaran → persetujuan → surat).

Semua angka, grafik, aktivitas, dan daftar permohonan diambil dari data nyata di database (bukan dummy).

## Arsitektur

| Layer | Kelas |
|-------|--------|
| Livewire | `App\Livewire\Dashboard\Index` |
| Notifikasi navbar | `App\Livewire\Notifications\Bell` |
| Service | `App\Services\Dashboard\DashboardService` |
| Repository | `App\Repositories\DashboardRepository` |
| Contract | `App\Contracts\Repositories\DashboardRepositoryInterface` |
| Export Excel | `App\Exports\DashboardSummaryExport` |
| Export PDF | `resources/views/exports/dashboard-summary-pdf.blade.php` |

## Filter Global

Filter memengaruhi statistik ringkasan, grafik, aktivitas terbaru, dan daftar permohonan:

| Filter | Keterangan |
|--------|------------|
| Periode | Hari ini, minggu ini, bulan ini, tahun ini, 30 hari, 12 bulan, kustom |
| Jenis Layanan | Penelitian / Pengambilan Data |
| Status Permohonan | Status operasional |
| Kampus | Dari data pemohon |
| Unit Tujuan | Relasi unit rumah sakit |

Widget **hari/minggu/bulan ini** dan **pendapatan bulan ini** mengikuti filter dimensi (jenis/status/kampus/unit), tetapi tidak dipersempit ulang oleh filter periode global agar tetap merepresentasikan periode kalender berjalan.

## Kartu Statistik (klikable)

| Kartu | Tujuan |
|-------|--------|
| Total Permohonan | `/pengajuan` |
| Pengajuan Penelitian | `/pengajuan/penelitian` |
| Pengajuan Pengambilan Data | `/pengajuan/pengambilan-data` |
| Menunggu Verifikasi Berkas | `/verifikasi/menunggu` |
| Perlu Revisi Berkas | `/verifikasi/revisi` |
| Menunggu Penetapan Tarif | `/tarif/menunggu` |
| Menunggu Pembayaran | `/pembayaran/menunggu` |
| Menunggu Verifikasi Pembayaran | `/verifikasi-pembayaran/menunggu` |
| Menunggu Persetujuan | `/persetujuan/menunggu` |
| Surat Terbit | `/persetujuan/surat-terbit` |
| Permohonan Ditolak | `/pengajuan/ditolak` |

## Grafik

Chart.js (Vite) dengan helper Alpine `window.diklatChart`:

1. Permohonan per Bulan  
2. Jenis Layanan  
3. Kampus  
4. Program Studi  
5. Unit/Instalasi Tujuan  
6. Status Permohonan  
7. Pendapatan Tarif per Bulan  
8. Rata-rata SLA (hari hingga surat terbit)

## Widget

- Permohonan Hari Ini / Minggu Ini / Bulan Ini  
- Pendapatan Bulan Ini  
- Rata-rata SLA  
- Total Surat Terbit  

## Aktivitas & Permohonan Terbaru

- Timeline dari `application_activities` (waktu, pengguna, aktivitas, nomor registrasi)  
- 10 permohonan terbaru dengan tautan ke detail  

## Notifikasi

- Panel di dashboard + lonceng di navbar (`Notifications\Bell`)  
- Sumber: tabel `notifications` (channel database)  
- Dapat ditandai dibaca per item atau semua  

## Quick Action

Tambah Pemohon · Buat Pengajuan · Verifikasi Berkas · Penetapan Tarif · Verifikasi Pembayaran · Persetujuan & Surat · Laporan

## Export

| Fitur | Cara |
|-------|------|
| Cetak | `window.print()` |
| Excel | Ringkasan statistik (Maatwebsite Excel) |
| PDF | Ringkasan statistik (DomPDF) |

## Warna Identitas

- Primary: `#6E0323`  
- Secondary: `#14B8B1`  

## Catatan

Role & Permission belum diimplementasikan pada prompt ini. Dashboard siap dipakai seluruh role pada tahap berikutnya.
