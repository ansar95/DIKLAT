# Arsitektur Aplikasi DIKLAT RSUD Daya

Dokumen ini menjelaskan fondasi teknis aplikasi **DIKLAT RSUD Daya** — sistem pengelolaan izin penelitian dan pengambilan data di lingkungan RSUD Daya Kota Makassar.

**Status:** Prompt 01–05 selesai (Foundation, Design System, Master Data, Pemohon, Engine Pengajuan). Modul lanjutan (verifikasi, pembayaran, approval, surat, workspace) belum diimplementasikan.

---

## 1. Struktur Folder Aplikasi

```
appiapp1/
├── app/
│   ├── Actions/
│   │   └── Concerns/              # BaseAction
│   ├── Contracts/
│   │   └── Repositories/          # RepositoryInterface
│   ├── DTOs/
│   │   └── Concerns/              # BaseDto
│   ├── Events/
│   │   └── Concerns/              # BaseEvent
│   ├── Http/
│   │   ├── Controllers/           # Controller dasar Laravel
│   │   └── Requests/
│   │       └── Concerns/          # BaseFormRequest
│   ├── Livewire/
│   │   ├── Concerns/              # WithPageMeta, InteractsWithToast
│   │   ├── Dashboard/             # Dashboard Livewire
│   │   └── Modules/               # ModuleShell (shell modul fondasi)
│   ├── Models/
│   │   ├── BaseModel.php          # UUID + SoftDeletes untuk domain
│   │   └── User.php               # Auth user (bigint id)
│   ├── Observers/
│   │   └── Concerns/              # BaseObserver
│   ├── Policies/
│   │   └── Concerns/              # BasePolicy
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   ├── EventServiceProvider.php
│   │   └── RepositoryServiceProvider.php
│   ├── Repositories/
│   │   └── Concerns/              # BaseRepository
│   ├── Services/
│   │   └── Concerns/              # BaseService
│   └── Support/
│       ├── Enums/                 # ApplicationType, ApplicationStatus
│       ├── Helpers/               # helpers.php (diklat_brand, diklat_module_enabled)
│       └── Traits/                # HasUuid
├── bootstrap/
├── config/
│   ├── diklat.php                 # Konfigurasi aplikasi DIKLAT
│   └── navigation.php             # Definisi sidebar
├── database/
│   ├── blueprints/                # Referensi skema (SCHEMA.md)
│   ├── factories/
│   ├── migrations/                # users, cache, jobs (foundation)
│   └── seeders/
├── docs/                          # Dokumentasi fondasi
├── public/
├── resources/
│   ├── css/app.css                # Tailwind 4 + design tokens
│   ├── js/app.js                  # Theme toggle, Vite entry
│   └── views/
│       ├── components/
│       │   ├── layout/            # sidebar, navbar, footer
│       │   ├── layouts/           # app.blade.php (shell utama)
│       │   └── ui/                # Design system components
│       ├── livewire/              # View Livewire
│       └── pages/                 # module.blade.php (shell modul)
├── routes/
│   └── web.php
└── tests/
```

**Catatan:** Layer Application (`app/Services/Application/`, `app/Repositories/ApplicationRepository.php`, Events/Listeners/Notifications Application & Applicant) sudah aktif. Folder `app/Mail/` masih kosong (email belum dikirim).

---

## 2. Struktur Namespace

| Namespace | Peran |
|-----------|-------|
| `App\Models` | Eloquent models; domain extends `BaseModel` |
| `App\Livewire\{Module}` | Komponen Livewire per modul |
| `App\Livewire\Concerns` | Trait reusable Livewire |
| `App\Http\Controllers` | Controller HTTP (minimal pada fondasi) |
| `App\Http\Requests\{Module}` | FormRequest validasi input |
| `App\Services\{Module}` | Orkestrasi business logic |
| `App\Repositories\{Module}` | Akses data ke database |
| `App\DTOs\{Module}` | Data transfer object immutable |
| `App\Actions\{Module}` | Operasi tunggal (single-purpose) |
| `App\Events\{Module}` | Domain events |
| `App\Listeners\{Module}` | Event listeners |
| `App\Observers\{Module}` | Model lifecycle hooks |
| `App\Policies\{Module}` | Authorization policies |
| `App\Notifications\{Module}` | Notifikasi database/mail |
| `App\Mail\{Module}` | Mailable classes |
| `App\Support\Enums` | Backed enums domain |
| `App\Support\Traits` | Trait shared |
| `App\Contracts\Repositories` | Interface repository |

Autoload PSR-4: `App\` → `app/`. Helper global: `app/Support/Helpers/helpers.php`.

---

## 3. Struktur Modul

Modul dikontrol oleh `config/diklat.php` → key `modules`. Sidebar membaca flag ini via helper `diklat_module_enabled()`.

| Modul | Config key | Route prefix | Status |
|-------|------------|--------------|--------|
| Dashboard | `dashboard` | `/dashboard` | Livewire aktif |
| Master Data | `master_data` | `/master-data/*` | CRUD lengkap (13 master) |
| Pemohon | `applicants` | `/pemohon` | CRUD wizard + audit |
| Pengajuan | `applications` | `/pengajuan/*` | Engine aktif (draft → kirim) |
| Workspace | `workspace` | `/workspace` | Placeholder view |
| Surat | `letters` | `/surat` | Placeholder view |
| Laporan | `reports` | `/laporan` | Placeholder view |
| Pengaturan | `settings` | `/pengaturan` | Placeholder view |
| Role & Permission | `roles_permissions` | `/role-permission` | **Disabled** (`disabled: true`, badge "Soon") |

### Sub-modul Master Data (aktif)

- Layanan, Persyaratan, Kampus, Jenjang, Prodi, Jurusan, Unit Instalasi, Jenis Penelitian, Tarif, Rekening, Penandatangan, Template Surat, Template Email

### Sub-modul Pengajuan (aktif)

- Semua / Penelitian / Pengambilan Data + filter status (Draft, Menunggu Verifikasi, dll.)
- Detail & wizard tambah/ubah draft

Lihat `docs/APPLICATIONS.md` untuk detail Engine Pengajuan.

---

## 4. Struktur Layout

Layout utama: `resources/views/components/layouts/app.blade.php` (alias `<x-layouts.app>`).

```
┌─────────────────────────────────────────────────────────────┐
│  <html> — theme init (localStorage diklat_theme)            │
├──────────┬──────────────────────────────────────────────────┤
│          │  <x-layout.navbar>  — sticky header              │
│ Sidebar  ├──────────────────────────────────────────────────┤
│ (fixed)  │  <main>                                          │
│          │    @isset($header) + @isset($actions)             │
│          │    {{ $slot }}                                   │
│          ├──────────────────────────────────────────────────┤
│          │  <x-layout.footer>                               │
└──────────┴──────────────────────────────────────────────────┘
│  <x-ui.toast> — global notification stack                   │
└─────────────────────────────────────────────────────────────┘
```

**Alpine state di `<body>`:**
- `sidebarOpen` — mobile drawer
- `sidebarCollapsed` — desktop collapse (persisted: `localStorage diklat_sidebar_collapsed`)

**Slot layout:**
- `$slot` — konten halaman
- `$header` — judul/deskripsi halaman
- `$actions` — tombol aksi kanan header
- `$title` — meta `<title>` tab browser

Halaman shell modul menggunakan `resources/views/pages/module.blade.php` yang membungkus `<x-ui.empty-state>`.

---

## 5. Struktur Design System

Design system didefinisikan di:

1. **`config/diklat.php`** → `brand` (hex tokens)
2. **`resources/css/app.css`** → Tailwind CSS 4 `@theme`, utility classes (`ds-*`)
3. **`resources/views/components/ui/*`** → Blade components

### Token CSS (`@theme`)

| Token | Nilai | Penggunaan |
|-------|-------|------------|
| `--color-primary` | `#6E0323` | Brand RSUD Daya |
| `--color-secondary` | `#14B8B1` | Aksen teal |
| `--color-background` | `#F8FAFC` | Latar halaman |
| `--color-surface` | `#FFFFFF` | Kartu/panel |
| `--color-border` | `#E5E7EB` | Border |
| `--color-success/warning/danger` | Semantic colors | Status |
| `--font-sans` | Plus Jakarta Sans | Tipografi |
| `--radius-sm/md/lg/xl` | 0.5–1.25rem | Border radius |
| `--shadow-soft/card/elevated` | Custom shadows | Depth |

### Utility classes

- `.ds-page` — background gradient halaman
- `.ds-card`, `.ds-surface` — panel
- `.ds-input`, `.ds-label`, `.ds-help`, `.ds-error` — form
- `.ds-focus` — focus ring accessible
- `.animate-fade-in`, `.animate-slide-up` — motion

Detail lengkap: lihat [`DESIGN_SYSTEM.md`](./DESIGN_SYSTEM.md).

---

## 6. Struktur Komponen Blade

### Layout (`resources/views/components/layout/`)

| Komponen | File | Fungsi |
|----------|------|--------|
| `<x-layout.sidebar>` | `sidebar.blade.php` | Navigasi utama dari `config/navigation.php` |
| `<x-layout.navbar>` | `navbar.blade.php` | Header, search, theme toggle, notifikasi, profil |
| `<x-layout.footer>` | `footer.blade.php` | Copyright institusi |

### Layout shell (`resources/views/components/layouts/`)

| Komponen | File |
|----------|------|
| `<x-layouts.app>` | `app.blade.php` |

### UI (`resources/views/components/ui/`)

| Kategori | Komponen |
|----------|----------|
| **Tampilan** | `card`, `badge`, `alert`, `empty-state`, `statistic-card`, `timeline`, `chart-container` |
| **Aksi** | `button`, `dropdown`, `modal`, `drawer`, `toast` |
| **Form** | `form`, `form.section`, `input`, `textarea`, `select`, `checkbox`, `radio`, `date-picker`, `file-upload` |
| **Data** | `table`, `pagination`, `filter-panel`, `search-box` |
| **Navigasi** | `tabs`, `accordion`, `wizard-step` |
| **Feedback** | `spinner`, `skeleton`, `notification-panel` |

Semua ikon menggunakan **blade-heroicons** (`<x-heroicon-o-*>` atau prop `icon="heroicon-o-*"`).

---

## 7. Struktur Komponen Livewire

```
app/Livewire/
├── Concerns/
│   ├── InteractsWithToast.php    # dispatch event 'notify'
│   └── WithPageMeta.php          # pageTitle(), pageDescription()
├── Dashboard/
│   └── Index.php                 # Dashboard operasional (statistik awal = 0)
└── Modules/
    └── ModuleShell.php           # Shell generik modul (belum dipakai di routes)
```

| Komponen | View | Layout | Keterangan |
|----------|------|--------|------------|
| `Dashboard\Index` | `livewire/dashboard/index.blade.php` | `components.layouts.app` | Satu-satunya Livewire full-page aktif |
| `Modules\ModuleShell` | `livewire/modules/module-shell.blade.php` | `components.layouts.app` | Template untuk modul mendatang |

**Atribut Livewire 4 yang dipakai:**
- `#[Layout('components.layouts.app')]`
- `#[Title('Dashboard')]`

Modul mendatang mengikuti pola: `app/Livewire/{Module}/{Action}.php` + view mirror di `resources/views/livewire/{module}/`.

---

## 8. Struktur Service

```
app/Services/
├── Concerns/
│   └── BaseService.php           # Abstract base (orchestration layer)
└── {Module}/
    └── {Entity}Service.php       # Contoh: Applications/ApplicationService.php
```

**Tanggung jawab Service:**
- Mengorkestrasi beberapa repository dan action
- Menjalankan business rules dan transaksi database
- Memicu domain events
- **Tidak** berisi query Eloquent langsung (delegasi ke repository)

`BaseService` adalah abstract base class untuk seluruh service domain.

---

## 9. Struktur Repository

```
app/Repositories/
├── Concerns/
│   └── BaseRepository.php        # CRUD + soft delete
└── {Module}/
    └── {Entity}Repository.php
```

**Binding DI:** `RepositoryServiceProvider` → array `$bindings` (interface → implementasi).

`BaseRepository` implements `RepositoryInterface` dengan metode:

| Metode | Deskripsi |
|--------|-----------|
| `all()` | Semua record |
| `paginate($perPage)` | Pagination (default 15, sesuai config) |
| `findById()` / `findOrFail()` | Lookup UUID |
| `create()` / `update()` | Persist |
| `delete()` / `restore()` / `forceDelete()` | Soft delete lifecycle |

Semua domain model extends `BaseModel` (UUID string PK, `$guarded = []`).

---

## 10. Struktur DTO

```
app/DTOs/
├── Concerns/
│   └── BaseDto.php
└── {Module}/
    └── {Purpose}Dto.php          # Contoh: CreateApplicationDto.php
```

`BaseDto` implements `Arrayable` dengan kontrak:

```php
abstract public function toArray(): array;
abstract public static function fromArray(array $data): static;
public static function fromRequest(FormRequest $request): static;
```

DTO digunakan untuk memindahkan data terstruktur antar layer tanpa expose Model langsung ke Livewire/Controller.

---

## 11. Struktur Action

```
app/Actions/
├── Concerns/
│   └── BaseAction.php
└── {Module}/
    └── {Verb}{Entity}Action.php  # Contoh: SubmitApplicationAction.php
```

`BaseAction` — single public method `execute(...)` + invokable `__invoke()`.

**Kapan pakai Action vs Service:**
- **Action** — satu operasi atomik (submit, approve, issue letter)
- **Service** — workflow kompleks yang mengkomposisi beberapa action

---

## 12. Struktur Event

```
app/Events/
├── Concerns/
│   └── BaseEvent.php             # Dispatchable + SerializesModels
└── {Module}/
    └── {Entity}{PastTense}.php   # Contoh: ApplicationSubmitted.php
```

`EventServiceProvider`:
- `$listen` — mapping manual event → listener
- `shouldDiscoverEvents(): false` — discovery dimatikan; registrasi eksplisit

Listener ditempatkan di `app/Listeners/{Module}/`.

---

## 13. Struktur Observer

```
app/Observers/
├── Concerns/
│   └── BaseObserver.php          # Stub semua lifecycle hooks
└── {Entity}Observer.php
```

Registrasi di `AppServiceProvider` atau `EventServiceProvider`:

```php
Application::observe(ApplicationObserver::class);
```

Observer untuk side-effect ringan (audit timestamp, cache invalidation). Business logic berat tetap di Service/Action.

---

## 14. Struktur Policy

```
app/Policies/
├── Concerns/
│   └── BasePolicy.php            # Default deny-all CRUD
└── {Entity}Policy.php
```

`BasePolicy` menyediakan `before()`, `viewAny`, `view`, `create`, `update`, `delete`, `restore`, `forceDelete` — semua default `false`.

Authorization dipanggil dari Livewire/Controller via `$this->authorize()` atau `@can` Blade. Modul Role & Permission belum aktif; policies akan di-wire setelah RBAC.

---

## 15. Struktur Konfigurasi Aplikasi

### `config/diklat.php`

| Section | Isi |
|---------|-----|
| `name` | Nama aplikasi (`DIKLAT_APP_NAME`) |
| `institution` | Nama RS, unit, kota |
| `brand` | Palet warna hex |
| `pagination` | Default 15, opsi [10,15,25,50,100] |
| `uploads` | Disk, max KB, MIME allowed |
| `ui` | Cookie sidebar/theme, default theme |
| `modules` | Feature flags per modul |

### `config/navigation.php`

Array `main` berisi item sidebar:

```php
[
    'label' => 'Dashboard',
    'route' => 'dashboard',        // route name
    'icon' => 'home',              // suffix heroicon-o-{icon}
    'module' => 'dashboard',       // key config diklat.modules
    'children' => [...],           // optional submenu
    'disabled' => true,              // optional
    'badge' => 'Soon',             // optional
]
```

---

## 16. Struktur Routing

File: `routes/web.php`

| Pattern | Handler | Route name |
|---------|---------|------------|
| `/` | redirect → `/dashboard` | — |
| `/dashboard` | `Dashboard\Index` (Livewire) | `dashboard` |
| `/master-data/*` | `pages.module` view | `master-data.*` |
| `/pemohon` | `pages.module` | `applicants.index` |
| `/pengajuan/*` | `pages.module` | `applications.*` |
| `/workspace` | `pages.module` | `workspace.index` |
| `/surat` | `pages.module` | `letters.index` |
| `/laporan` | `pages.module` | `reports.index` |
| `/pengaturan` | `pages.module` | `settings.index` |
| `/role-permission` | `pages.module` | `roles.index` |

Navigasi Livewire: `wire:navigate` pada link sidebar.

---

## 17. Struktur Sidebar

Sidebar (`<x-layout.sidebar>`) membaca `config('navigation.main')` dan:

1. Filter item berdasarkan `diklat.modules.{module}` atau flag `disabled`
2. Render ikon via `<x-dynamic-component :component="'heroicon-o-'.$icon">`
3. Expand/collapse submenu dengan Alpine (`x-data="{ open: ... }"`)
4. Highlight active route via `request()->routeIs()`
5. Item disabled: `pointer-events-none opacity-50`, badge "Soon"
6. Collapse desktop: lebar `5.25rem` vs `18rem` (`w-72`)

---

## 18. Standar Penamaan File

| Layer | Pola | Contoh |
|-------|------|--------|
| Model | `{Entity}.php` singular PascalCase | `Application.php` |
| Migration | `{timestamp}_create_{table}_table.php` | `create_applications_table.php` |
| Repository | `{Entity}Repository.php` | `ApplicationRepository.php` |
| Service | `{Entity}Service.php` | `ApplicationService.php` |
| DTO | `{Verb}{Entity}Dto.php` | `CreateApplicationDto.php` |
| Action | `{Verb}{Entity}Action.php` | `SubmitApplicationAction.php` |
| FormRequest | `{Verb}{Entity}Request.php` | `StoreApplicationRequest.php` |
| Policy | `{Entity}Policy.php` | `ApplicationPolicy.php` |
| Observer | `{Entity}Observer.php` | `ApplicationObserver.php` |
| Event | `{Entity}{PastTense}.php` | `ApplicationSubmitted.php` |
| Listener | `{Handle}{Event}.php` | `HandleApplicationSubmitted.php` |
| Livewire | `{Module}/{Action}.php` | `Applications/Index.php` |
| Blade UI | `{name}.blade.php` kebab-case | `statistic-card.blade.php` |
| Blade Livewire | `{module}/{action}.blade.php` | `applications/index.blade.php` |
| Enum | `{Name}.php` | `ApplicationStatus.php` |
| Test | `{Entity}Test.php` | `ApplicationServiceTest.php` |

---

## 19. Standar Penamaan Class

| Elemen | Konvensi | Contoh |
|--------|----------|--------|
| Class | PascalCase, singular untuk entity | `ApplicationRepository` |
| Interface | `{Name}Interface` | `RepositoryInterface` |
| Trait | Deskriptif, prefix `With`/`Has`/`Interacts` | `InteractsWithToast`, `HasUuid` |
| Enum case | PascalCase | `ApplicationStatus::InReview` |
| Enum value | snake_case string | `'in_review'` |
| Method | camelCase, verb-first | `findById()`, `submitApplication()` |
| Property Livewire | camelCase public | `$searchQuery` |
| Route name | kebab-case dot notation | `applications.research` |
| Config key | snake_case | `master_data`, `roles_permissions` |
| Blade component | kebab-case tag | `<x-ui.statistic-card>` |

---

## 20. Konvensi Coding

### Layering (wajib)

1. **Livewire / Controller** — UI state, validasi via FormRequest, dispatch ke Service/Action
2. **FormRequest** — validasi & authorization input
3. **Action / Service** — business logic
4. **Repository** — query & persist
5. **Model** — relasi, cast, accessor; extends `BaseModel` untuk domain
6. **Event → Listener / Notification / Mail** — side effects async

### Larangan

- ❌ Query Eloquent langsung di Livewire
- ❌ Business logic di Blade
- ❌ Hardcode warna hex di view (gunakan token Tailwind / `diklat_brand()`)

### Standar lain

- **UI copy:** Bahasa Indonesia (label, pesan error, empty state)
- **Code identifiers:** English (class, method, variable, enum value)
- **Strict mode:** `Model::shouldBeStrict(!app()->isProduction())` di `AppServiceProvider`
- **Primary key domain:** UUID string via `HasUuid` trait
- **Soft delete:** Semua tabel domain via `SoftDeletes` on `BaseModel`
- **Formatting:** Laravel Pint (`vendor/bin/pint`)

---

## Diagram Alur Request

```mermaid
flowchart LR
    subgraph Presentation
        LW[Livewire Component]
        CTRL[Controller]
    end

    subgraph Validation
        FR[FormRequest]
    end

    subgraph Business
        ACT[Action]
        SVC[Service]
    end

    subgraph Data
        REPO[Repository]
        MDL[Model]
    end

    subgraph SideEffects
        EVT[Event]
        LST[Listener]
        QUE[Queue Job]
        NOT[Notification]
        MAIL[Mail]
    end

    LW --> FR
    CTRL --> FR
    FR --> ACT
    FR --> SVC
    ACT --> SVC
    SVC --> REPO
    ACT --> REPO
    REPO --> MDL
    SVC --> EVT
    ACT --> EVT
    EVT --> LST
    LST --> QUE
    LST --> NOT
    LST --> MAIL
    MDL --> EVT
```

---

## Referensi Terkait

- [`DATABASE_BLUEPRINT.md`](./DATABASE_BLUEPRINT.md) — Skema database rencana
- [`CODING_STANDARDS.md`](./CODING_STANDARDS.md) — Standar coding detail
- [`DESIGN_SYSTEM.md`](./DESIGN_SYSTEM.md) — Komponen UI & token visual
