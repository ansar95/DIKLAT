@props([
    'label' => null,
    'name' => null,
    'accept' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'disabled' => false,
    'multiple' => false,
    'maxSizeMb' => 5,
])

@php
    $inputId = $name ?: 'file-' . uniqid();
    $maxBytes = (int) $maxSizeMb * 1048576;
    // Livewire clears the native input after temp upload; HTML5 required would block submit.
    $isLivewire = $attributes->whereStartsWith('wire:model')->isNotEmpty();
@endphp

<div
    x-data="{
        files: [],
        dragActive: false,
        maxBytes: {{ $maxBytes }},
        multiple: @js($multiple),
        syncing: false,
        formatSize(bytes) {
            if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
            if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return bytes + ' B';
        },
        addFiles(fileList) {
            if (this.syncing) return;
            const incoming = Array.from(fileList || []);
            const valid = incoming.filter(file => file.size <= this.maxBytes);
            this.files = this.multiple ? [...this.files, ...valid] : valid.slice(0, 1);

            // Only rewrite the input when oversized files were dropped/selected.
            if (valid.length !== incoming.length) {
                this.syncInput();
            }
        },
        removeFile(index) {
            this.files.splice(index, 1);
            this.syncInput();
        },
        syncInput() {
            this.syncing = true;
            const dt = new DataTransfer();
            this.files.forEach(file => dt.items.add(file));
            $refs.fileInput.files = dt.files;
            $refs.fileInput.dispatchEvent(new Event('change', { bubbles: true }));
            this.$nextTick(() => { this.syncing = false; });
        },
        onDrop(event) {
            this.dragActive = false;
            if (@js($disabled)) return;
            this.addFiles(event.dataTransfer.files);
            if (@js($isLivewire) && this.files.length) {
                this.syncInput();
            }
        },
    }"
    {{ $attributes->only('class')->merge(['class' => 'w-full']) }}
>
    @if ($label)
        <label for="{{ $inputId }}" class="ds-label">
            {{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    <div
        class="group relative flex cursor-pointer flex-col items-center justify-center rounded-[var(--radius-lg)] border-2 border-dashed border-border bg-slate-50/80 px-6 py-8 text-center transition dark:border-slate-700 dark:bg-slate-900/50"
        :class="{
            'border-primary/50 bg-primary/5 dark:bg-primary/10': dragActive || files.length,
            'hover:border-primary/40 hover:bg-primary/5 dark:hover:border-primary/40 dark:hover:bg-primary/10': !@js($disabled),
            'pointer-events-none opacity-60': @js($disabled),
        }"
        @dragover.prevent="dragActive = true"
        @dragleave.prevent="dragActive = false"
        @drop.prevent="onDrop($event)"
        @click="$refs.fileInput.click()"
        role="button"
        tabindex="0"
        @keydown.enter.prevent="$refs.fileInput.click()"
        @keydown.space.prevent="$refs.fileInput.click()"
    >
        <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-white shadow-soft transition group-hover:scale-105 dark:bg-slate-800">
            <x-heroicon-o-cloud-arrow-up class="h-6 w-6 text-primary" />
        </div>

        <p class="text-sm font-medium text-text-primary dark:text-slate-100">
            <span x-show="!files.length">Klik atau seret file ke sini</span>
            <span x-show="files.length" x-cloak>
                {{ $multiple ? 'Tambah file lain' : 'Ganti file' }}
            </span>
        </p>

        <p class="mt-1 text-xs text-text-secondary">
            @if ($accept)
                Format: {{ $accept }} · Maks. {{ $maxSizeMb }}MB
            @else
                PDF, DOC, XLS, JPG, PNG · Maks. {{ $maxSizeMb }}MB
            @endif
        </p>

        <input
            x-ref="fileInput"
            id="{{ $inputId }}"
            type="file"
            class="sr-only"
            @if ($name) name="{{ $name }}" @endif
            @if ($accept) accept="{{ $accept }}" @endif
            @if ($disabled) disabled @endif
            @if ($multiple) multiple @endif
            @change="addFiles($event.target.files)"
            {{ $attributes->except('class') }}
        />
    </div>

    <ul x-show="files.length" x-cloak class="mt-3 space-y-2">
        <template x-for="(file, index) in files" :key="file.name + index">
            <li class="flex items-center gap-3 rounded-[var(--radius-lg)] border border-border bg-white p-3 shadow-soft dark:border-slate-800 dark:bg-slate-900">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[var(--radius-md)] bg-primary/10 text-primary dark:bg-primary/20">
                    <x-heroicon-o-document class="h-4 w-4" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-text-primary dark:text-slate-100" x-text="file.name"></p>
                    <p class="text-xs text-text-secondary" x-text="formatSize(file.size)"></p>
                </div>
                <button
                    type="button"
                    class="ds-focus ds-ripple inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[var(--radius-md)] text-text-secondary transition hover:bg-red-50 hover:text-danger dark:hover:bg-red-950/40"
                    @click.stop="removeFile(index)"
                    aria-label="Hapus file"
                >
                    <x-heroicon-o-x-mark class="h-4 w-4" />
                </button>
            </li>
        </template>
    </ul>

    @if ($hint && ! $error)
        <p class="ds-help">{{ $hint }}</p>
    @endif

    @if ($error)
        <p class="ds-error">{{ $error }}</p>
    @endif
</div>
