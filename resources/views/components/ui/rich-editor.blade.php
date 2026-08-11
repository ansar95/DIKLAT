@props([
    'label' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'height' => '320px',
    'property' => 'body',
])

@php
    $editorId = 'quill-'.str_replace('.', '-', uniqid('', true));
@endphp

<div {{ $attributes->class('w-full') }}>
    @if ($label)
        <label class="ds-label" for="{{ $editorId }}">
            {{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    <div
        wire:ignore
        x-data="{
            quill: null,
            content: @entangle($property),
            syncing: false,
            async init() {
                await this.ensureQuill();
                await this.$nextTick();

                const toolbarOptions = [
                    [{ header: [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ list: 'ordered' }, { list: 'bullet' }, { indent: '-1' }, { indent: '+1' }],
                    [{ align: [] }],
                    ['blockquote', 'clean'],
                    [{ table: 'TD' }],
                ];

                this.quill = new Quill(this.$refs.editor, {
                    theme: 'snow',
                    modules: {
                        table: true,
                        toolbar: {
                            container: toolbarOptions,
                            handlers: {
                                table: () => this.insertTable(3, 3),
                            },
                        },
                    },
                    placeholder: 'Tulis isi surat seperti di Microsoft Word...',
                });

                const initial = this.content || '';
                if (initial) {
                    this.quill.root.innerHTML = initial;
                }

                this.quill.on('text-change', () => {
                    if (this.syncing) return;
                    const html = this.quill.root.innerHTML;
                    const empty = html === '<p><br></p>' || html === '<p></p>';
                    this.content = empty ? '' : html;
                });

                this.$watch('content', (value) => {
                    if (! this.quill) return;
                    const next = value || '';
                    if (next === this.quill.root.innerHTML) return;
                    if (next === '' && (this.quill.root.innerHTML === '<p><br></p>' || this.quill.root.innerHTML === '<p></p>')) return;
                    this.syncing = true;
                    this.quill.root.innerHTML = next || '<p><br></p>';
                    this.syncing = false;
                });
            },
            ensureQuill() {
                if (window.Quill) {
                    return Promise.resolve();
                }

                return new Promise((resolve, reject) => {
                    const existing = document.querySelector('script[data-diklat-quill]');
                    if (existing) {
                        if (window.Quill) {
                            resolve();
                            return;
                        }
                        existing.addEventListener('load', () => resolve(), { once: true });
                        existing.addEventListener('error', reject, { once: true });
                        return;
                    }

                    const script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js';
                    script.dataset.diklatQuill = '1';
                    script.onload = () => resolve();
                    script.onerror = reject;
                    document.head.appendChild(script);
                });
            },
            tableModule() {
                return this.quill ? this.quill.getModule('table') : null;
            },
            insertTable(rows = 3, cols = 3) {
                const table = this.tableModule();
                if (! table) return;
                table.insertTable(Number(rows) || 3, Number(cols) || 3);
                this.$wire.call('refreshPreview');
            },
            insertHtml(html) {
                if (! this.quill || ! html) return;
                const range = this.quill.getSelection(true);
                const index = range ? range.index : Math.max(this.quill.getLength() - 1, 0);
                this.quill.clipboard.dangerouslyPasteHTML(index, html, 'user');
                this.$wire.call('refreshPreview');
            },
            insertIdentityBlock() {
                const open = '{' + '{';
                const close = '}' + '}';
                this.insertHtml(
                    '<p style=\"text-align:center\"><strong>SURAT IZIN ' + open + 'jenis_layanan' + close + '</strong></p>' +
                    '<table class=\"surat-meta\">' +
                    '<tbody>' +
                    '<tr><td style=\"width:140px\">Nomor</td><td>: ' + open + 'nomor_surat' + close + '</td></tr>' +
                    '<tr><td>Tanggal</td><td>: ' + open + 'tanggal_terbit' + close + '</td></tr>' +
                    '<tr><td>No. Registrasi</td><td>: ' + open + 'nomor_pengajuan' + close + '</td></tr>' +
                    '</tbody>' +
                    '</table><p><br></p>'
                );
            },
            insertDataTable() {
                const open = '{' + '{';
                const close = '}' + '}';
                this.insertHtml(
                    '<table class=\"surat-data\">' +
                    '<tbody>' +
                    '<tr><td style=\"width:180px\"><strong>Nama</strong></td><td>' + open + 'nama_pemohon' + close + '</td></tr>' +
                    '<tr><td><strong>Kampus</strong></td><td>' + open + 'nama_kampus' + close + '</td></tr>' +
                    '<tr><td><strong>Program Studi</strong></td><td>' + open + 'program_studi' + close + '</td></tr>' +
                    '<tr><td><strong>Judul</strong></td><td>' + open + 'judul' + close + '</td></tr>' +
                    '<tr><td><strong>Unit Tujuan</strong></td><td>' + open + 'unit_tujuan' + close + '</td></tr>' +
                    '<tr><td><strong>Periode</strong></td><td>' + open + 'tanggal_mulai' + close + ' s.d. ' + open + 'tanggal_selesai' + close + '</td></tr>' +
                    '</tbody>' +
                    '</table><p><br></p>'
                );
            },
            insertRowAbove() { this.tableModule()?.insertRowAbove(); },
            insertRowBelow() { this.tableModule()?.insertRowBelow(); },
            insertColumnLeft() { this.tableModule()?.insertColumnLeft(); },
            insertColumnRight() { this.tableModule()?.insertColumnRight(); },
            deleteRow() { this.tableModule()?.deleteRow(); },
            deleteColumn() { this.tableModule()?.deleteColumn(); },
            deleteTable() { this.tableModule()?.deleteTable(); },
            insertPlaceholder(key) {
                if (! this.quill || ! key) return;
                const token = '{' + '{' + key + '}' + '}';
                const range = this.quill.getSelection(true);
                const index = range ? range.index : Math.max(this.quill.getLength() - 1, 0);
                this.quill.insertText(index, token, 'user');
                this.quill.setSelection(index + token.length);
                this.$wire.call('refreshPreview');
            },
        }"
        @quill-insert-placeholder.window="insertPlaceholder($event.detail?.key ?? $event.detail)"
        @quill-insert-identity.window="insertIdentityBlock()"
        @quill-insert-data-table.window="insertDataTable()"
        class="diklat-quill overflow-hidden rounded-[var(--radius-lg)] border border-border bg-white dark:border-slate-700 dark:bg-slate-950"
    >
        <div class="flex flex-wrap items-center gap-2 border-b border-border bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-900">
            <span class="text-xs font-semibold text-text-secondary">Tabel:</span>
            <button type="button" class="ds-btn-table" @click="insertTable(2, 2)" title="Sisip tabel 2x2">2×2</button>
            <button type="button" class="ds-btn-table" @click="insertTable(3, 3)" title="Sisip tabel 3x3">3×3</button>
            <button type="button" class="ds-btn-table" @click="insertTable(4, 2)" title="Sisip tabel 4 baris × 2 kolom">4×2</button>
            <span class="mx-1 h-4 w-px bg-border"></span>
            <button type="button" class="ds-btn-table" @click="insertRowBelow()" title="Tambah baris di bawah">+ Baris</button>
            <button type="button" class="ds-btn-table" @click="insertColumnRight()" title="Tambah kolom di kanan">+ Kolom</button>
            <button type="button" class="ds-btn-table" @click="deleteRow()" title="Hapus baris aktif">Hapus baris</button>
            <button type="button" class="ds-btn-table" @click="deleteColumn()" title="Hapus kolom aktif">Hapus kolom</button>
            <button type="button" class="ds-btn-table ds-btn-table-danger" @click="deleteTable()" title="Hapus seluruh tabel">Hapus tabel</button>
            <span class="mx-1 h-4 w-px bg-border"></span>
            <button type="button" class="ds-btn-table ds-btn-table-primary" @click="insertIdentityBlock()" title="Judul jenis izin + nomor surat">
                Jenis izin + nomor
            </button>
            <button type="button" class="ds-btn-table ds-btn-table-primary" @click="insertDataTable()" title="Tabel data pemohon">
                Tabel data pemohon
            </button>
        </div>
        <div x-ref="editor" id="{{ $editorId }}" class="diklat-quill-editor" style="min-height: {{ $height }};"></div>
    </div>

    @if ($hint && ! $error)
        <p class="ds-help">{{ $hint }}</p>
    @endif

    @if ($error)
        <p class="ds-error">{{ $error }}</p>
    @endif
</div>

@once
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
        <style>
            .diklat-quill .ql-toolbar.ql-snow { border: 0; border-bottom: 1px solid var(--color-border, #e2e8f0); font-family: inherit; padding: 8px; }
            .diklat-quill .ql-container.ql-snow { border: 0; font-family: inherit; font-size: 14px; }
            .diklat-quill .ql-editor { min-height: 280px; line-height: 1.65; padding: 16px; }
            .diklat-quill .ql-editor.ql-blank::before { color: #94a3b8; font-style: normal; }
            .diklat-quill .ql-editor table { width: 100%; border-collapse: collapse; margin: 12px 0; }
            .diklat-quill .ql-editor table td,
            .diklat-quill .ql-editor table th {
                border: 1px solid #cbd5e1;
                padding: 6px 10px;
                vertical-align: top;
                min-width: 48px;
            }
            .diklat-quill .ql-editor table.surat-meta td { border: 0; padding: 2px 8px 2px 0; }
            .dark .diklat-quill .ql-snow .ql-stroke { stroke: #cbd5e1; }
            .dark .diklat-quill .ql-snow .ql-fill { fill: #cbd5e1; }
            .dark .diklat-quill .ql-snow .ql-picker { color: #e2e8f0; }
            .dark .diklat-quill .ql-editor.ql-blank::before { color: #64748b; }
            .dark .diklat-quill .ql-editor table td,
            .dark .diklat-quill .ql-editor table th { border-color: #475569; }
            .ds-btn-table {
                border: 1px solid #cbd5e1;
                background: #fff;
                border-radius: 0.5rem;
                padding: 0.25rem 0.55rem;
                font-size: 11px;
                font-weight: 600;
                color: #334155;
                line-height: 1.4;
            }
            .ds-btn-table:hover { border-color: #6E0323; color: #6E0323; background: #fff7f9; }
            .ds-btn-table-primary { border-color: #6E0323; color: #6E0323; background: #fff7f9; }
            .ds-btn-table-danger { color: #b91c1c; }
            .dark .ds-btn-table { background: #0f172a; border-color: #334155; color: #e2e8f0; }
            .dark .ds-btn-table:hover,
            .dark .ds-btn-table-primary { background: #1e293b; border-color: #14B8B1; color: #14B8B1; }
        </style>
    @endpush
@endonce
