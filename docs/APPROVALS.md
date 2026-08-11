# Modul Persetujuan & Penerbitan Surat Izin

Dokumentasi Prompt 10 — DIKLAT RSUD Daya.

## Menu

- Menunggu Persetujuan → `/persetujuan/menunggu`
- Disetujui → `/persetujuan/disetujui`
- Ditolak → `/persetujuan/ditolak`
- Surat Terbit → `/persetujuan/surat-terbit`
- Arsip Surat → `/persetujuan/arsip-surat`
- Detail → `/persetujuan/{application}`

## Verifikasi Publik (tanpa login)

`/verifikasi-surat/{uuid}`

## Keputusan

| Keputusan | Status Permohonan | Efek tambahan |
|-----------|-------------------|---------------|
| Setujui | Selesai | Surat otomatis + email PDF |
| Tolak | Ditolak | Email penolakan |
| Kembalikan Verifikasi Berkas | Menunggu Verifikasi | — |
| Kembalikan Penetapan Tarif | Menunggu Penetapan Tarif | Invoice & pembayaran dihapus agar dapat ditetapkan ulang |
| Kembalikan Verifikasi Pembayaran | Menunggu Verifikasi Pembayaran | Status bukti → menunggu verifikasi |

Alasan wajib kecuali Setujui.

## Nomor Surat

```php
// config/diklat.php
'letter' => [
    'format' => '{PREFIX}/SRT/{SERVICE}/{YEAR}/{SEQ}',
    'prefix' => 'DIKLAT',
],
```

## Arsip

Tabel `issued_letters`: PDF, QR, UUID, nomor, penandatangan, status Valid/Tidak Valid.

## Email

- `APP_LETTER_ISSUED` (lampiran PDF)
- `APP_APPROVAL_REJECTED`
- `APP_APPROVAL_RETURNED`

## Tes

```bash
php artisan test --filter=Approval
```
