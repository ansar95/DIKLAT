# Master Data — DIKLAT RSUD Daya

Dokumentasi modul Master Data (Prompt 03).

## Modul

| Modul | Route | Model |
|-------|-------|-------|
| Hub Master Data | `/master-data` | — |
| Layanan | `/master-data/layanan` | `Service` |
| Persyaratan | `/master-data/persyaratan` | `ServiceRequirement` |
| Kampus | `/master-data/kampus` | `Campus` |
| Jenjang Pendidikan | `/master-data/jenjang` | `EducationLevel` |
| Program Studi | `/master-data/program-studi` | `StudyProgram` |
| Jurusan | `/master-data/jurusan` | `Major` |
| Unit Instalasi | `/master-data/unit-instalasi` | `HospitalUnit` |
| Jenis Penelitian | `/master-data/jenis-penelitian` | `ResearchType` |
| Tarif | `/master-data/tarif` | `Tariff` (+ `TariffHistory`) |
| Rekening | `/master-data/rekening` | `BankAccount` |
| Penandatangan | `/master-data/penandatangan` | `Signatory` |
| Template Surat | `/master-data/template-surat` | `LetterTemplate` |
| Template Email | `/master-data/template-email` | `EmailTemplate` |

## Relasi utama

```
Service 1—N ServiceRequirement
Service 1—N Tariff 1—N TariffHistory
Service 1—N LetterTemplate
Campus 1—N StudyProgram 1—N Major
```

## Lapisan kode

Setiap master (kecuali `TariffHistory`) memiliki:

- Model + Factory
- Repository Interface + Repository
- Service
- DTO
- Action (Create / Update / Delete / ToggleActive)
- Form Request (Store / Update) — pesan Indonesia
- Policy
- Observer
- Livewire Index + Blade view

## Fitur UI

- Tabel modern, search, filter status, sorting, pagination
- Drawer tambah/edit & detail
- Modal konfirmasi hapus (soft delete)
- Toggle aktif/nonaktif
- Toast notifikasi
- Skeleton & empty state
- Riwayat tarif pada detail Tarif

## Seeder

```bash
php artisan db:seed --class=MasterDataSeeder
```

## Tes

```bash
php artisan test --filter=Master
```
