# Modul Pembayaran (Upload Bukti Bayar)

Dokumentasi Prompt 08 — DIKLAT RSUD Daya.

## Menu

- Menunggu Pembayaran → `/pembayaran` atau `/pembayaran/menunggu`
- Riwayat Pembayaran → `/pembayaran/riwayat`
- Detail / Upload → `/pembayaran/{invoice}`

Alias portal lama (redirect):

- `/portal/pemohon/{applicant}/invoice/{invoice}` → `/pembayaran/{invoice}`

## Alur

1. Invoice berstatus `unpaid` dan permohonan `awaiting_payment`
2. Pemohon membuka detail pembayaran (ringkasan invoice, rekening tujuan, rincian biaya)
3. Pemohon mengisi konfirmasi transfer + mengunggah bukti (JPG/JPEG/PNG/PDF)
4. Status invoice & permohonan → `awaiting_payment_verification` (Menunggu Verifikasi Pembayaran)
5. Email `APP_PAYMENT_SUBMITTED` dikirim ke pemohon
6. Sebelum diverifikasi petugas, pemohon dapat mengganti atau menghapus bukti

## Lanjutan

Verifikasi pembayaran petugas: lihat `docs/PAYMENT_VERIFICATION.md` (Prompt 09).

## Batasan Prompt 08

- Verifikasi pembayaran → Prompt 09
- Persetujuan / generate surat → prompt berikutnya

## Konfigurasi

```php
// config/diklat.php
'payment' => [
    'proof_mimes' => ['jpg', 'jpeg', 'png', 'pdf'],
    'proof_max_kb' => 2048,
],
'modules' => [
    'payments' => true,
],
```

## Audit Trail

- `payment_proof_uploaded`
- `payment_proof_replaced`
- `payment_proof_deleted`
- `payment_confirmation_updated`
- `status_changed` (ke Menunggu Verifikasi Pembayaran)

## Tes

```bash
php artisan test --filter=Payment
```
