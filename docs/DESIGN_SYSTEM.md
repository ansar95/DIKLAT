# Design System

> Style guide operasional lengkap: [`docs/STYLE_GUIDE.md`](STYLE_GUIDE.md)  
> Showcase interaktif: `/design-system/ui-kit` — DIKLAT RSUD Daya

Panduan visual dan komponen UI aplikasi DIKLAT RSUD Daya. Design system dibangun dengan **Tailwind CSS 4**, **Blade components**, **Alpine.js** (via Livewire), dan **Heroicons**.

---

## 1. Brand Identity

| Elemen | Nilai |
|--------|-------|
| Nama aplikasi | DIKLAT RSUD Daya |
| Institusi | RSUD Daya Kota Makassar |
| Unit | Bidang Pendidikan dan Pelatihan |
| Logo mark | Inisial "RD" pada badge primary |

Konfigurasi: `config('diklat.institution')`, `config('diklat.brand')`.

---

## 2. Color Palette

### Primary — Merah RSUD Daya

| Token | Hex | Tailwind class |
|-------|-----|----------------|
| Primary | `#6E0323` | `bg-primary`, `text-primary` |
| Primary 50–900 | Skala generated | `bg-primary-100`, `text-primary-700` |

### Secondary — Teal

| Token | Hex | Tailwind class |
|-------|-----|----------------|
| Secondary | `#14B8B1` | `bg-secondary`, `text-secondary` |
| Secondary 50–900 | Skala generated | `bg-secondary/10` |

### Neutral & Semantic

| Token | Hex | Penggunaan |
|-------|-----|------------|
| Background | `#F8FAFC` | Latar halaman (light) |
| Surface | `#FFFFFF` | Kartu, panel |
| Border | `#E5E7EB` | Garis pemisah |
| Text Primary | `#111827` | Judul, body |
| Text Secondary | `#6B7280` | Subtitle, hint |
| Success | `#16A34A` | Status approved |
| Warning | `#F59E0B` | Status review |
| Danger | `#DC2626` | Error, reject |

Definisi lengkap: `resources/css/app.css` → `@theme` dan `config/diklat.php` → `brand`.

### Dark Mode

Diaktifkan via class `dark` pada `<html>`:

| Token | Light | Dark |
|-------|-------|------|
| `--app-bg` | `#F8FAFC` | `#0f1218` |
| `--app-surface` | `#FFFFFF` | `#171b24` |
| `--app-border` | `#E5E7EB` | `#2a3140` |
| `--app-text` | `#111827` | `#f3f4f6` |
| `--app-muted` | `#6B7280` | `#9ca3af` |

Toggle: `window.diklatTheme.toggle()` — persist `localStorage diklat_theme`.

---

## 3. Typography

| Properti | Nilai |
|----------|-------|
| Font family | **Plus Jakarta Sans** |
| Fallback | `ui-sans-serif, system-ui, sans-serif` |
| Body | `text-sm` (14px), `antialiased` |
| Page title | `text-2xl sm:text-3xl font-bold tracking-tight` |
| Card title | `text-base font-semibold` |
| Label | `text-sm font-medium` (`.ds-label`) |
| Help text | `text-xs` (`.ds-help`) |

Font di-load via Vite/CSS — token `--font-sans` dan `--font-display`.

---

## 4. Spacing & Layout

### Page layout

| Area | Spacing |
|------|---------|
| Main content padding | `px-4 py-6 sm:px-6 lg:px-8` |
| Max content width | `max-w-7xl` (1280px) |
| Sidebar width | `w-72` (288px) expanded, `5.25rem` collapsed |
| Navbar height | `h-16` (64px) |
| Card padding | `px-5 py-4` |

### Border radius

| Token | Value | Usage |
|-------|-------|-------|
| `--radius-sm` | 0.5rem | Badge, small inputs |
| `--radius-md` | 0.75rem | Button, input |
| `--radius-lg` | 1rem | Card |
| `--radius-xl` | 1.25rem | Modal, sidebar items |

### Shadows

| Token | Usage |
|-------|-------|
| `--shadow-soft` | Button, sidebar |
| `--shadow-card` | Card default |
| `--shadow-elevated` | Card hover, toast, modal |

---

## 5. Motion

| Class | Efek |
|-------|------|
| `.animate-fade-in` | Fade 220ms — page entry |
| `.animate-slide-up` | Slide up 280ms — card, toast |
| `.animate-slide-in-left` | Sidebar items |
| `transition duration-150/200/300` | Interactive elements |

Alpine transitions digunakan pada sidebar mobile overlay dan toast stack.

---

## 6. Layout Anatomy

```
┌─────────────────────────────────────────────────────────┐
│ Sidebar (fixed)  │  Navbar (sticky, blur backdrop)      │
│ - Brand          ├───────────────────────────────────────┤
│ - Nav items      │  Main                                 │
│ - Collapse btn   │  ┌─ $header + $actions ─────────┐   │
│                  │  └─ $slot (page content) ────────┘   │
│                  ├───────────────────────────────────────┤
│                  │  Footer                               │
└──────────────────┴───────────────────────────────────────┘
                                          Toast (fixed top)
```

Background halaman: class `.ds-page` — radial gradient primary/secondary subtle.

---

## 7. Component Inventory

### 7.1 Button — `<x-ui.button>`

| Prop | Values | Default |
|------|--------|---------|
| `variant` | primary, secondary, outline, ghost, danger, success | primary |
| `size` | sm, md, lg | md |
| `icon` | heroicon component name | null |
| `iconPosition` | left, right | left |
| `loading` | bool | false |
| `wireTarget` | string | null |
| `href` | url | null (render as `<a>`) |

```blade
<x-ui.button variant="primary" icon="heroicon-o-plus">
    Tambah Pengajuan
</x-ui.button>

<x-ui.button variant="outline" wireTarget="save" loading>
    Menyimpan...
</x-ui.button>
```

### 7.2 Card — `<x-ui.card>`

```blade
<x-ui.card title="Daftar Pengajuan" subtitle="Semua permohonan aktif">
    {{-- content --}}
</x-ui.card>

<x-ui.card>
    <x-slot:header>Custom header</x-slot:header>
    <x-slot:actions>
        <x-ui.button size="sm">Export</x-ui.button>
    </x-slot:actions>
    {{-- content --}}
    <x-slot:footer>Footer actions</x-slot:footer>
</x-ui.card>
```

### 7.3 Badge — `<x-ui.badge>`

```blade
<x-ui.badge variant="success">Disetujui</x-ui.badge>
<x-ui.badge variant="warning" :soft="true">Dalam Review</x-ui.badge>
```

Variant: primary, secondary, success, warning, danger, gray, info.

### 7.4 Form inputs

```blade
<x-ui.input
    label="Judul Pengajuan"
    name="title"
    placeholder="Masukkan judul penelitian"
    :required="true"
    :error="$errors->first('title')"
    hint="Maksimal 500 karakter"
/>

<x-ui.select label="Unit Kerja" name="work_unit_id" :required="true">
    <option value="">Pilih unit kerja</option>
</x-ui.select>

<x-ui.textarea label="Tujuan" name="purpose" rows="4" />

<x-ui.checkbox label="Saya menyetujui persyaratan" name="agreement" />

<x-ui.file-upload label="Upload Proposal" name="proposal" accept=".pdf,.doc,.docx" />
```

Form wrapper:

```blade
<x-ui.form wire:submit="save">
    <x-ui.form.section title="Data Pemohon" description="Informasi identitas">
        {{-- fields --}}
    </x-ui.form.section>
</x-ui.form>
```

### 7.5 Feedback

```blade
{{-- Toast via Livewire --}}
$this->toastSuccess('Berhasil disimpan', 'Pengajuan telah diajukan.');

{{-- Alert inline --}}
<x-ui.alert variant="warning" title="Perhatian">
    Lengkapi dokumen pendukung sebelum submit.
</x-ui.alert>

{{-- Empty state --}}
<x-ui.empty-state
    title="Belum ada pengajuan"
    description="Mulai dengan membuat pengajuan baru."
    icon="heroicon-o-document-text"
>
    <x-slot:actions>
        <x-ui.button href="{{ route('applications.research') }}">Buat Pengajuan</x-ui.button>
    </x-slot:actions>
</x-ui.empty-state>
```

### 7.6 Data display

```blade
<x-ui.statistic-card
    label="Total Pengajuan"
    value="128"
    icon="heroicon-o-document-text"
    tone="primary"
/>

<x-ui.table>
    <x-slot:head>
        <th>No</th><th>Pemohon</th><th>Status</th>
    </x-slot:head>
    {{-- rows --}}
</x-ui.table>

<x-ui.timeline :items="$workflowSteps" />

<x-ui.chart-container title="Volume Pengajuan" height="280px">
    {{-- chart library integration --}}
</x-ui.chart-container>
```

### 7.7 Overlay

```blade
<x-ui.modal name="confirm-delete" title="Hapus data?">
    {{-- body --}}
    <x-slot:footer>
        <x-ui.button variant="ghost">Batal</x-ui.button>
        <x-ui.button variant="danger">Hapus</x-ui.button>
    </x-slot:footer>
</x-ui.modal>

<x-ui.drawer title="Filter" side="right">
    <x-ui.filter-panel />
</x-ui.drawer>
```

### 7.8 Navigation

```blade
<x-ui.tabs :items="[
    ['label' => 'Semua', 'key' => 'all'],
    ['label' => 'Draft', 'key' => 'draft'],
]" active="all" />

<x-ui.wizard-step :step="2" :total="4" title="Upload Dokumen" status="current" />
```

---

## 8. Status Colors (ApplicationStatus)

Mapping dari `ApplicationStatus::color()`:

| Status | Badge variant |
|--------|---------------|
| Draft | gray |
| Submitted | info |
| InReview | warning |
| RevisionRequired | warning |
| Approved | success |
| Rejected | danger |
| LetterIssued | primary |
| Completed | success |
| Cancelled | gray |

---

## 9. Icons

Package: `blade-ui-kit/blade-heroicons`

| Context | Style | Example |
|---------|-------|---------|
| Sidebar, button | Outline | `heroicon-o-home` |
| Active/emphasis | Solid (optional) | `heroicon-s-check-circle` |

Sidebar config `icon` value → rendered as `heroicon-o-{icon}`.

---

## 10. Accessibility

- Focus ring: class `.ds-focus` pada interactive elements
- Toast: `aria-live="polite"`
- Sidebar toggle: `aria-label="Buka menu"`
- Theme toggle: `aria-label="Ganti tema"`
- Disabled nav: `aria-disabled="true" tabindex="-1"`
- `[x-cloak]` mencegah flash Alpine sebelum init

---

## 11. Responsive Behavior

| Breakpoint | Behavior |
|------------|----------|
| `< lg` | Sidebar off-canvas, hamburger menu |
| `≥ lg` | Sidebar fixed, collapsible |
| `md+` | Search box visible di navbar |
| Grid dashboard | `sm:2 col → xl:4 col` statistic cards |

---

## 12. CSS Utility Reference

| Class | Purpose |
|-------|---------|
| `.ds-page` | Page background dengan gradient |
| `.ds-card` | Card container dengan hover lift |
| `.ds-surface` | Flat panel |
| `.ds-input` | Styled text input |
| `.ds-label` | Form label |
| `.ds-help` / `.ds-error` | Helper / error text |
| `.ds-skeleton` | Loading placeholder |
| `.ds-overlay` | Modal/sidebar backdrop |
| `.ds-scrollbar` | Custom scrollbar |

---

## 13. Extending the Design System

Saat menambah komponen baru:

1. Buat file di `resources/views/components/ui/{name}.blade.php`
2. Gunakan token `@theme` — jangan hardcode hex
3. Support dark mode dengan prefix `dark:`
4. Dokumentasikan props di header `@props([...])`
5. Sertakan contoh usage di komentar atau docs ini

Helper brand di PHP:

```php
diklat_brand('primary'); // #6E0323
```
