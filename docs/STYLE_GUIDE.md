# Style Guide — DIKLAT RSUD Daya

Panduan visual dan penggunaan komponen untuk seluruh modul aplikasi.

## Prinsip

1. Gunakan hanya komponen di `resources/views/components/ui/*` dan `layout/*`.
2. Jangan membuat gaya ad-hoc di modul bisnis.
3. Komposisi warna: **80% putih**, **15% maroon (`#6E0323`)**, **5% tosca (`#14B8B1`)**.
4. Copy UI berbahasa Indonesia; identifier kode berbahasa Inggris.

## Design Tokens

Sumber kebenaran:

- CSS tokens: `resources/css/app.css` (`@theme` + utility `ds-*`)
- PHP tokens: `config/theme.php`
- Brand config: `config/diklat.php`

| Token | Nilai |
|-------|--------|
| Primary | `#6E0323` |
| Secondary | `#14B8B1` |
| Background | `#F8FAFC` |
| Surface | `#FFFFFF` |
| Border | `#E5E7EB` |
| Success / Warning / Danger | `#16A34A` / `#F59E0B` / `#DC2626` |
| Text | `#111827` / `#6B7280` |
| Font | Plus Jakarta Sans |
| Radius | sm 8 · md 12 · lg 16 · xl 20 |
| Input height | sm 32 · md 40 · lg 44 |
| Button height | sm 32 · md 40 · lg 44 |
| Sidebar | 288px / 84px collapsed |
| Container | 1280px |
| Z-index | dropdown 20 · sticky 30 · overlay 40 · modal 50 · toast 60 · tooltip 70 |

## Typography Classes

| Class | Penggunaan |
|-------|------------|
| `ds-overline` | Label section kecil |
| `ds-heading-1` … `ds-heading-4` | Hierarki judul |
| `ds-body` | Paragraf |
| `ds-caption` | Metadata / helper |

## Layout Anatomy

```
Sidebar (fixed) → Navbar (sticky) → Main (container) → Footer
```

- Desktop (`lg+`): sidebar tetap, bisa collapse
- Tablet (`lg`–`xl`): default collapse jika belum ada preferensi
- Mobile (`<lg`): sidebar menjadi drawer

Gunakan `<x-layout.page-header>` untuk judul, deskripsi, breadcrumb, dan action.

## Komponen Wajib

### Actions
`button`, `icon-button`, `dropdown`, `popover`, `tooltip`

### Forms
`form`, `form.section`, `input`, `textarea`, `select`, `checkbox`, `radio`, `toggle`, `date-picker`, `file-upload`, `file-preview`, `search-box`, `filter-panel`, `wizard-step`

### Data
`card`, `statistic-card`, `table`, `pagination`, `tabs`, `accordion`, `timeline`, `breadcrumb`, `avatar`, `badge`, `progress-bar`, `chart-container`

### Feedback
`alert`, `toast`, `empty-state`, `skeleton`, `spinner`, `notification-panel`, `modal`, `drawer`

### Livewire UI
- `livewire:ui.form-field-demo` — pola validasi real-time
- `livewire:ui.confirm-action` — dialog konfirmasi global (`open-confirm`)

## Pola Pemakaian

```blade
<x-layout.page-header
    title="Pemohon"
    description="Kelola data pemohon izin."
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Pemohon'],
    ]"
>
    <x-slot:actions>
        <x-ui.button icon="heroicon-o-plus">Tambah</x-ui.button>
    </x-slot:actions>
</x-layout.page-header>

<x-ui.card title="Daftar Pemohon">
    <x-ui.table>...</x-ui.table>
</x-ui.card>
```

```blade
<x-ui.input
    label="Nama"
    name="name"
    wire:model.live.debounce.400ms="name"
    hint="Nama sesuai identitas"
    :error="$errors->first('name')"
    required
/>
```

```js
window.dispatchEvent(new CustomEvent('notify', {
  detail: { type: 'success', title: 'Berhasil', message: 'Data tersimpan.' }
}));
```

```php
$this->dispatch('open-confirm',
    title: 'Hapus data?',
    message: 'Data yang dihapus tidak dapat dikembalikan.',
    event: 'applicant-delete-confirmed',
);
```

## Micro-interactions

| Efek | Class / perilaku |
|------|-------------------|
| Hover card | `hoverable` pada `x-ui.card` → `ds-card-interactive` |
| Ripple button | `ds-ripple` |
| Fade / slide | `animate-fade-in`, `animate-slide-up`, `animate-scale-in` |
| Modal / drawer | Alpine transition + Escape |
| Toast | slide + auto dismiss |
| Skeleton | `x-ui.skeleton` / `ds-skeleton` |

## Aksesibilitas

- Fokus keyboard via `ds-focus` / `:focus-visible`
- Label form wajib; error pakai `aria-invalid`
- Skip link ke `#main-content`
- Modal/drawer: `role="dialog"`, Escape menutup
- Icon button wajib `label` (aria-label)
- Kontras primer maroon di atas putih untuk teks/aksi utama

## Dark Mode

Fondasi siap lewat class `dark` pada `<html>`, toggle navbar, dan CSS variables `--app-*`. Modul berikutnya tidak perlu mengulang token warna.

## Showcase

Buka halaman **UI Kit**: `/design-system/ui-kit`  
Menu sidebar: **UI Kit**.
