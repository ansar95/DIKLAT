# Modul Manajemen Pemohon

Dokumentasi Prompt 04 — DIKLAT RSUD Daya.

## Menu

- Data Pemohon → `/pemohon`
- Tambah Pemohon → `/pemohon/tambah`
- Detail → `/pemohon/{id}`
- Ubah → `/pemohon/{id}/ubah`

## Fitur

- Wizard 4 langkah (pribadi, pendidikan, kontak, pas foto)
- Search, filter (kampus, jenjang, prodi, gender, status), sorting, pagination
- Export Excel / CSV / PDF / Cetak
- Soft delete, toggle aktif
- Audit trail aktivitas
- Fondasi Event + Notification (database queue)
- Detail: foto, data lengkap, timeline, dokumen, riwayat login (siap), riwayat permohonan (siap)

## Arsitektur

Model `Applicant` + `ApplicantActivity` + `ApplicantDocument` + `ApplicantLoginHistory`  
Service `ApplicantService` / `ApplicantAuditService`  
Actions Create / Update / Delete / ToggleActive  
Events `ApplicantCreated` / `ApplicantUpdated`  
Notifications database (antrian)

## Seeder

```bash
php artisan db:seed --class=ApplicantSeeder
```
