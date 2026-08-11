# Modul Penetapan Tarif

Dokumentasi Prompt 07 — DIKLAT RSUD Daya.

## Menu

- Menunggu Penetapan Tarif → `/penetapan-tarif/menunggu`
- Tarif Ditetapkan → `/penetapan-tarif/ditetapkan`
- Menunggu Pembayaran → `/penetapan-tarif/menunggu-pembayaran`
- Detail → `/penetapan-tarif/{id}`

## Portal Pemohon

- Invoice / pembayaran → `/pembayaran/{invoice}`
- Alias lama `/portal/pemohon/{applicant}/invoice/{invoice}` dialihkan ke halaman pembayaran

## Alur

1. Permohonan status `awaiting_tariff` (lolos verifikasi)
2. Petugas memilih tarif master, dapat mengubah nominal (+ alasan), menambah biaya lain, memilih rekening aktif
3. Sistem membuat Invoice (nomor otomatis, jatuh tempo dari `config/diklat.php` → `invoice.payment_due_days`)
4. Status permohonan → `awaiting_payment`
5. Status invoice → `unpaid` (Belum Dibayar)
6. Email `APP_INVOICE_ISSUED` dikirim ke pemohon

## Konfigurasi

```php
// config/diklat.php
'invoice' => [
    'format' => '{PREFIX}/INV/{YEAR}/{SEQ}',
    'prefix' => 'DIKLAT',
    'payment_due_days' => 7,
],
```

## Tes

```bash
php artisan test --filter=Tariff
```
