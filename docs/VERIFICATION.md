# Modul Verifikasi Berkas

Dokumentasi Prompt 06 — DIKLAT RSUD Daya.

## Menu

- Semua Permohonan → `/verifikasi-berkas`
- Menunggu Verifikasi → `/verifikasi-berkas/menunggu`
- Perlu Revisi → `/verifikasi-berkas/perlu-revisi`
- Disetujui → `/verifikasi-berkas/disetujui` (status `awaiting_tariff`)
- Ditolak → `/verifikasi-berkas/ditolak`
- Detail → `/verifikasi-berkas/{id}`

## Alur

1. Pengajuan dikirim → status `awaiting_verification` + email `APP_VERIFICATION_RECEIVED`
2. Petugas memverifikasi tiap dokumen: Sesuai / Perlu Revisi / Ditolak (+ catatan wajib untuk revisi/tolak)
3. Setelah semua dokumen wajib punya keputusan:
   - Semua sesuai → `awaiting_tariff` (Menunggu Penetapan Tarif) + email `APP_VERIFICATION_APPROVED`
   - Ada revisi → `revision_required` + email `APP_REVISION_REQUIRED`
   - Ada penolakan → `rejected` + email `APP_REJECTED`
4. Pada status revisi, hanya dokumen yang diminta revisi yang boleh diganti (Super Admin dapat override)

## Arsitektur

Service `VerificationService` · Actions Start / Verify / ReplaceRevision  
Events VerificationApproved / RevisionRequested / Rejected / DocumentVerified  
Mail via `EmailTemplateRenderer` + `TemplatedApplicationMail` (queue)

## Tes

```bash
php artisan test --filter=Verification
```
