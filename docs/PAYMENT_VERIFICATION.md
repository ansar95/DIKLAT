# Modul Verifikasi Pembayaran

Dokumentasi Prompt 09 — DIKLAT RSUD Daya.

## Menu

- Menunggu Verifikasi → `/verifikasi-pembayaran/menunggu`
- Pembayaran Disetujui → `/verifikasi-pembayaran/disetujui`
- Perlu Upload Ulang → `/verifikasi-pembayaran/upload-ulang`
- Pembayaran Ditolak → `/verifikasi-pembayaran/ditolak`
- Detail → `/verifikasi-pembayaran/{submission}`

## Keputusan Petugas

| Keputusan | Status Bukti | Status Invoice | Status Permohonan |
|-----------|--------------|----------------|-------------------|
| Setujui | Disetujui | Lunas | Menunggu Persetujuan |
| Minta Upload Ulang | Perlu Upload Ulang | Menunggu Verifikasi Pembayaran | Perlu Upload Ulang Bukti Pembayaran |
| Tolak | Ditolak | Dibatalkan | Ditolak |

Catatan wajib untuk upload ulang dan penolakan.

## Versioning

Tabel `payment_proof_versions` menyimpan snapshot bukti lama.

- File lama **tidak dihapus** saat diganti / upload ulang.
- Pemohon pada status upload ulang hanya mengganti bukti; data transfer tetap.

## Email Template

- `APP_PAYMENT_APPROVED`
- `APP_PAYMENT_REUPLOAD`
- `APP_PAYMENT_REJECTED`

## Batasan Prompt Ini

- Modul Persetujuan belum dibuat (status siap: `awaiting_approval`)
- Generate surat belum dibuat

## Tes

```bash
php artisan test --filter=Payment
```
