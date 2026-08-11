# Manual Book — DIKLAT RSUD Daya

**Sistem Pengelolaan Izin Penelitian & Pengambilan Data**  
Bidang Pendidikan dan Pelatihan — RSUD Daya Kota Makassar

| | |
|---|---|
| Versi dokumen | 1.0 |
| Tanggal | Agustus 2026 |
| Audience | Pemohon (mahasiswa/peneliti) & Petugas DIKLAT |
| URL default | `http://127.0.0.1:8000` atau virtual host Laragon |
| File PDF | [USER_GUIDE.pdf](USER_GUIDE.pdf) |

---

## Daftar Isi

1. [Pendahuluan](#1-pendahuluan)
2. [Alur Proses Singkat](#2-alur-proses-singkat)
3. [Beranda, Login & Registrasi](#3-beranda-login--registrasi)
4. [Panduan Pemohon](#4-panduan-pemohon)
5. [Panduan Petugas DIKLAT](#5-panduan-petugas-diklat)
6. [Status Pengajuan](#6-status-pengajuan)
7. [Akun Default (Development)](#7-akun-default-development)
8. [Tips & Troubleshooting](#8-tips--troubleshooting)

---

## 1. Pendahuluan

Aplikasi ini digunakan untuk mengajukan dan memproses:

- **Izin Penelitian**
- **Izin Pengambilan Data**

di lingkungan RSUD Daya Kota Makassar. Pemohon mengisi form, mengunggah dokumen, membayar tarif (jika ditetapkan), lalu menerima **surat izin** dalam bentuk PDF ber-QR.

### Peran pengguna

| Peran | Fungsi utama |
|-------|----------------|
| **Pemohon** | Registrasi, buat pengajuan, upload dokumen, bayar, unduh surat |
| **Petugas Verifikasi** | Cek kelengkapan berkas |
| **Petugas Tarif** | Tetapkan tarif / invoice |
| **Petugas Keuangan** | Verifikasi bukti pembayaran |
| **Petugas Persetujuan** | Setujui & terbitkan surat izin |
| **Super Admin** | Akses penuh + master data + manajemen pengguna |

---

## 2. Alur Proses Singkat

```text
Pemohon daftar / login
        │
        ▼
Buat Pengajuan (Penelitian / Pengambilan Data)
        │
        ▼
Upload persyaratan → Kirim pengajuan
        │
        ▼
Verifikasi Berkas  ──(revisi)──► Pemohon perbaiki dokumen
        │
        ▼
Penetapan Tarif → Invoice
        │
        ▼
Pemohon upload bukti bayar
        │
        ▼
Verifikasi Pembayaran
        │
        ▼
Persetujuan akhir → Surat izin PDF terbit
```

---

## 3. Beranda, Login & Registrasi

### 3.1 Beranda

Buka alamat aplikasi. Halaman beranda menampilkan identitas **DIKLAT RSUD Daya** beserta tombol **Masuk** dan **Buat Akun**.

![Beranda](screenshots/01-beranda.png)

### 3.2 Login

1. Klik **Masuk**.
2. Isi **Username / Email** (atau NIM untuk pemohon).
3. Isi **Password**.
4. Klik **Masuk**.

![Halaman Login](screenshots/02-login.png)

### 3.3 Registrasi akun pemohon

1. Klik **Buat Akun**.
2. Lengkapi data diri sesuai form.
3. Setelah berhasil, login dengan akun yang baru dibuat.

![Registrasi](screenshots/03-register.png)

---

## 4. Panduan Pemohon

### 4.1 Buat pengajuan baru

1. Menu **Pengajuan** → **Tambah Pengajuan** (atau tombol **+ Tambah Pengajuan**).
2. Wizard pengajuan biasanya terdiri dari:
   - **Jenis Layanan** — pilih *Penelitian* atau *Pengambilan Data*
   - **Data Pengajuan** — isi judul, tanggal, unit tujuan, dll.
   - **Persyaratan** — unggah dokumen wajib

![Form tambah pengajuan](screenshots/08-pengajuan-tambah.png)

#### Izin Penelitian — data yang diisi

- Judul penelitian  
- **Jenis pengambilan data** (Tesis / Disertasi / Skripsi / Penelitian / Lainnya)  
- Latar belakang singkat  
- Ketua peneliti  
- Tanggal mulai & selesai  
- **Unit / Instalasi Tujuan** (boleh lebih dari satu)

#### Izin Pengambilan Data — data yang diisi

- Tujuan pengambilan data  
- **Jenis pengambilan data** (Tesis / Disertasi / Skripsi / Penelitian / Lainnya)  
- Individu atau kelompok (+ anggota jika kelompok)  
- Lokasi, tanggal, unit tujuan  

#### Persyaratan upload (Pengambilan Data)

Dokumen aktif untuk layanan pengambilan data:

| Dokumen | Wajib |
|---------|-------|
| Surat Kampus | Ya |
| Bukti Setor | Ya (sesuai tahap) |
| Dokumen Tambahan | Tidak |

> Proposal, Kode Etik, dan Surat DPMPTSP **tidak** diminta pada pengajuan pengambilan data.

### 4.2 Simpan draft vs kirim

- **Simpan Draft** — pengajuan belum dikirim; bisa diubah lagi.
- **Kirim / Submit** — sistem memberi **nomor registrasi** (contoh: `DIKLAT/DATA/2026/0002`) dan status menjadi *Menunggu Verifikasi*.

### 4.3 Pantau status & revisi

Buka **Pengajuan** → pilih nomor registrasi Anda.

![Daftar pengajuan](screenshots/07-pengajuan.png)

Jika status **Perlu Revisi**, buka detail lalu unggah ulang dokumen yang diminta petugas.

### 4.4 Pembayaran

Setelah tarif ditetapkan:

1. Buka menu **Pembayaran**.
2. Lihat invoice & rekening tujuan.
3. Transfer sesuai nominal.
4. Upload **bukti transfer**.

![Pembayaran](screenshots/11-pembayaran.png)

### 4.5 Unduh surat izin

Setelah status **Selesai** / surat terbit:

1. Buka detail pengajuan atau menu **Surat Izin**.
2. Unduh PDF surat izin.
3. Surat dapat diverifikasi publik lewat QR / tautan verifikasi.

---

## 5. Panduan Petugas DIKLAT

Login dengan akun petugas (contoh Super Admin). Setelah login, Anda masuk ke **Dashboard Monitoring**.

![Dashboard petugas](screenshots/04-dashboard-petugas.png)

Dashboard menampilkan ringkasan: permohonan hari ini/minggu/bulan, pendapatan, SLA, dan jumlah surat terbit. Gunakan filter periode, jenis layanan, status, kampus, dan unit tujuan bila perlu.

### 5.1 Master Data

Menu **Master Data** mengelola data referensi: layanan, persyaratan, kampus, unit instalasi, tarif, rekening, template surat, dll.

![Master Data](screenshots/05-master-data.png)

### 5.2 Pemohon

Kelola data pemohon yang terdaftar (lihat, tambah, ubah).

![Data pemohon](screenshots/06-pemohon.png)

### 5.3 Pengajuan

Lihat seluruh pengajuan, filter per status/layanan, atau buat pengajuan atas nama pemohon (jika berwenang).

![Semua pengajuan](screenshots/07-pengajuan.png)

![Detail pengajuan](screenshots/17-pengajuan-detail.png)

### 5.4 Verifikasi berkas

1. Menu **Verifikasi Berkas**.
2. Buka permohonan yang menunggu.
3. Periksa setiap dokumen:
   - **Setujui** dokumen yang valid  
   - **Minta revisi** jika kurang/salah (beri catatan)  
   - Atau **tolak** pengajuan jika tidak memenuhi syarat  

![Verifikasi berkas](screenshots/09-verifikasi-berkas.png)

### 5.5 Penetapan tarif

1. Menu **Penetapan Tarif**.
2. Pilih permohonan yang sudah lolos verifikasi.
3. Tetapkan tarif sesuai master tarif → sistem membuat invoice.

![Penetapan tarif](screenshots/10-penetapan-tarif.png)

### 5.6 Verifikasi pembayaran

1. Menu **Verifikasi Pembayaran**.
2. Periksa bukti transfer.
3. Pilih: **Setujui**, **Minta upload ulang**, atau **Tolak**.

![Verifikasi pembayaran](screenshots/12-verifikasi-pembayaran.png)

### 5.7 Persetujuan & surat izin

1. Menu **Persetujuan & Surat Izin**.
2. Buka permohonan yang menunggu persetujuan akhir.
3. **Setujui** untuk menerbitkan surat izin PDF otomatis (format resmi disertai QR).
4. Surat yang sudah terbit dapat diunduh / diarsipkan.

![Daftar persetujuan](screenshots/13-persetujuan.png)

![Persetujuan / daftar surat](screenshots/18-persetujuan-detail.png)

**Isi ringkas surat izin pengambilan data:**

- Judul: *IZIN PENGAMBILAN DATA*
- Tabel DASAR, lokasi pengambilan data, tanggal surat
- Blok MENGIZINKAN + data pemohon
- Detail: judul, tujuan pengambilan data, lama pengambilan data
- Penutup masa berlaku izin

### 5.8 Laporan

Menu **Laporan** untuk ringkasan, laporan permohonan, pembayaran, pendapatan, surat izin, arsip, dan audit trail. Ekspor Excel/PDF tersedia di banyak layar.

![Laporan](screenshots/14-laporan.png)

### 5.9 Pengaturan

Atur kop surat, format nomor surat, dan pengaturan terkait penerbitan.

![Pengaturan](screenshots/15-pengaturan.png)

### 5.10 Manajemen pengguna

Kelola pengguna, role, permission, matrix hak akses, dan log login.

![Manajemen pengguna](screenshots/16-manajemen-pengguna.png)

---

## 6. Status Pengajuan

| Status | Arti |
|--------|------|
| **Draft** | Belum dikirim |
| **Menunggu Verifikasi** | Menunggu cek berkas |
| **Perlu Revisi** | Pemohon harus perbaiki dokumen |
| **Menunggu Penetapan Tarif** | Berkas OK, menunggu tarif |
| **Menunggu Pembayaran** | Invoice sudah ada |
| **Menunggu Persetujuan** | Pembayaran OK, menunggu surat |
| **Selesai** | Surat izin terbit |
| **Ditolak** | Pengajuan ditolak |

---

## 7. Akun Default (Development)

Hanya untuk lingkungan lokal/seeder — **ganti password di produksi**.

| Field | Nilai |
|-------|--------|
| Username | `superadmin` |
| Email | `superadmin@rsuddaya.go.id` |
| Password | `Password123!` |
| Role | Super Admin |

---

## 8. Tips & Troubleshooting

| Masalah | Solusi |
|---------|--------|
| Tidak bisa login | Pastikan akun aktif; cek username/email & password |
| Upload ditolak | Perhatikan format (`pdf`, `jpg`, dll.) dan ukuran maksimal |
| Tombol kirim disabled / error validasi | Lengkapi field bertanda `*` dan dokumen wajib |
| Nomor registrasi bentrok | Hubungi admin; sistem sudah sinkron ke nomor terakhir |
| Surat belum ada | Pastikan status sudah *Selesai* / ada di *Surat Terbit* |
| Format surat lama | Petugas dapat regenerate surat dari modul persetujuan / perintah admin |

### Regenerasi screenshot manual (opsional)

Jika tampilan berubah dan ingin memperbarui gambar di folder `screenshots/`:

```bash
# pastikan server jalan di http://127.0.0.1:8000
node scripts/capture-user-guide-screenshots.cjs
```

---

## Lampiran — Daftar Screenshot

| File | Halaman |
|------|---------|
| `screenshots/01-beranda.png` | Beranda |
| `screenshots/02-login.png` | Login |
| `screenshots/03-register.png` | Registrasi |
| `screenshots/04-dashboard-petugas.png` | Dashboard |
| `screenshots/05-master-data.png` | Master Data |
| `screenshots/06-pemohon.png` | Pemohon |
| `screenshots/07-pengajuan.png` | Daftar pengajuan |
| `screenshots/08-pengajuan-tambah.png` | Form tambah pengajuan |
| `screenshots/09-verifikasi-berkas.png` | Verifikasi berkas |
| `screenshots/10-penetapan-tarif.png` | Penetapan tarif |
| `screenshots/11-pembayaran.png` | Pembayaran |
| `screenshots/12-verifikasi-pembayaran.png` | Verifikasi pembayaran |
| `screenshots/13-persetujuan.png` | Persetujuan |
| `screenshots/14-laporan.png` | Laporan |
| `screenshots/15-pengaturan.png` | Pengaturan |
| `screenshots/16-manajemen-pengguna.png` | Manajemen pengguna |
| `screenshots/17-pengajuan-detail.png` | Detail pengajuan |
| `screenshots/18-persetujuan-detail.png` | Modul persetujuan |

---

© 2026 Bidang Pendidikan dan Pelatihan — RSUD Daya Kota Makassar
