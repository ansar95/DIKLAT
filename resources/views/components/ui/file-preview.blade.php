@props([
    'name',
    'size' => null,
    'type' => null,
    'url' => null,
    'removable' => false,
])

@php
    $mime = strtolower($type ?? '');
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    $isImage = str_starts_with($mime, 'image/') || in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
    $isPdf = str_contains($mime, 'pdf') || $extension === 'pdf';
    $isDoc = str_contains($mime, 'word') || str_contains($mime, 'document') || in_array($extension, ['doc', 'docx']);

    if ($isImage) {
        $icon = 'heroicon-o-photo';
        $iconBg = 'bg-sky-50 text-sky-600 dark:bg-sky-950/40 dark:text-sky-400';
    } elseif ($isPdf) {
        $icon = 'heroicon-o-document-text';
        $iconBg = 'bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-400';
    } elseif ($isDoc) {
        $icon = 'heroicon-o-document';
        $iconBg = 'bg-blue-50 text-blue-600 dark:bg-blue-950/40 dark:text-blue-400';
    } else {
        $icon = 'heroicon-o-paper-clip';
        $iconBg = 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400';
    }

    $formattedSize = null;
    if (! is_null($size)) {
        if (is_numeric($size)) {
            $bytes = (float) $size;
            if ($bytes >= 1048576) {
                $formattedSize = number_format($bytes / 1048576, 1) . ' MB';
            } elseif ($bytes >= 1024) {
                $formattedSize = number_format($bytes / 1024, 1) . ' KB';
            } else {
                $formattedSize = $bytes . ' B';
            }
        } else {
            $formattedSize = $size;
        }
    }
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-3 rounded-[var(--radius-lg)] border border-border bg-white p-3 shadow-soft dark:border-slate-800 dark:bg-slate-900']) }}>
    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[var(--radius-md)] {{ $iconBg }}">
        <x-dynamic-component :component="$icon" class="h-5 w-5" />
    </div>

    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium text-text-primary dark:text-slate-100">{{ $name }}</p>
        @if ($formattedSize)
            <p class="text-xs text-text-secondary">{{ $formattedSize }}</p>
        @endif
    </div>

    <div class="flex shrink-0 items-center gap-1">
        @if ($url)
            <a
                href="{{ $url }}"
                download
                class="ds-focus ds-ripple inline-flex h-8 w-8 items-center justify-center rounded-[var(--radius-md)] text-text-secondary transition hover:bg-slate-100 hover:text-primary dark:hover:bg-slate-800"
                aria-label="Unduh {{ $name }}"
            >
                <x-heroicon-o-arrow-down-tray class="h-4 w-4" />
            </a>
        @endif

        @if ($removable)
            <button
                type="button"
                class="ds-focus ds-ripple inline-flex h-8 w-8 items-center justify-center rounded-[var(--radius-md)] text-text-secondary transition hover:bg-red-50 hover:text-danger dark:hover:bg-red-950/40"
                aria-label="Hapus {{ $name }}"
                @click="$dispatch('remove-file', { name: @js($name) })"
            >
                <x-heroicon-o-x-mark class="h-4 w-4" />
            </button>
        @endif
    </div>
</div>
