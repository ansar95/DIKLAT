# Modul Engine Pengajuan

Dokumentasi Prompt 05 — DIKLAT RSUD Daya.

## Menu

- Semua Pengajuan → `/pengajuan`
- Pengajuan Penelitian → `/pengajuan/penelitian`
- Pengajuan Pengambilan Data → `/pengajuan/pengambilan-data`
- Draft / status filter → `/pengajuan/draft`, `/pengajuan/menunggu-verifikasi`, dll.
- Tambah → `/pengajuan/tambah`
- Detail → `/pengajuan/{id}`
- Ubah draft → `/pengajuan/{id}/ubah`

## Fitur

- Engine generik berbasis `service_id` (PEN / DATA) — layanan baru dapat ditambahkan tanpa modul baru
- Wizard 4 langkah: Pemohon → Layanan → Data dinamis → Persyaratan
- Form penelitian & pengambilan data (termasuk anggota kelompok)
- Persyaratan dari Master `service_requirements` (bukan hardcode)
- Upload drag & drop, preview, ganti file
- Simpan Draft & Kirim Pengajuan
- Nomor registrasi otomatis (configurable di `config/diklat.php` → `registration`)
- Status awal Draft → Menunggu Verifikasi saat dikirim
- Data table: search, filter, sort, pagination, export Excel/CSV/PDF/cetak
- Audit trail aktivitas + Event/Notification (database queue)

## Arsitektur

Model: `Application`, `ApplicationMember`, `ApplicationDocument`, `ApplicationActivity`, `RegistrationSequence`  
Service: `ApplicationService`, `ApplicationAuditService`, `RegistrationNumberGenerator`  
Actions: SaveDraft / Submit / Delete  
Events: Created / Updated / Submitted  

## Seeder

```bash
php artisan db:seed --class=ApplicationSeeder
```

## Tes

```bash
php artisan test --filter=Application
```
