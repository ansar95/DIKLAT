<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[['label' => 'Master Data', 'url' => route('master-data.index')], ['label' => 'Template Surat']]"
    >
        <x-slot:actions>
            <x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Template</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.alert type="info" title="Cara menyesuaikan surat izin & surat keterangan selesai" class="mb-4">
        Klik <strong>Tambah Template</strong> atau ikon pensil untuk membuka editor mirip Word. Format teks dengan toolbar, lalu klik placeholder agar data pemohon terisi otomatis saat surat diterbitkan.
    </x-ui.alert>

    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', ['searchPlaceholder' => 'Cari template surat...', 'addLabel' => 'Tambah Template'])
        <div wire:loading.flex wire:target="search,status,sortBy,delete,save,toggleActive" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada template surat" description="Tambahkan template dokumen surat izin." icon="heroicon-o-document-duplicate">
                    <x-slot:actions>
                        <x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Template</x-ui.button>
                    </x-slot:actions>
                </x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jenis Surat</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Layanan</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Versi</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                        </tr>
                    </x-slot:head>
                    <x-slot:body>
                        @foreach ($records as $record)
                            <tr wire:key="ltpl-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                                <td class="px-5 py-3 text-sm font-medium">
                                    <a href="{{ route('master-data.letter-templates.edit', $record) }}" class="text-primary hover:underline" wire:navigate>
                                        {{ $record->name }}
                                    </a>
                                </td>
                                <td class="px-5 py-3"><x-ui.badge :variant="$record->letter_type?->color() ?? 'gray'" soft>{{ $record->letter_type?->label() ?? '—' }}</x-ui.badge></td>
                                <td class="px-5 py-3 text-sm">{{ $record->service?->name ?? 'Umum' }}</td>
                                <td class="px-5 py-3 text-sm">{{ $record->version }}</td>
                                <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-ui.icon-button icon="heroicon-o-pencil-square" label="Edit Isi Surat" variant="ghost" size="sm" :href="route('master-data.letter-templates.edit', $record)" wire:navigate />
                                        <x-ui.icon-button icon="heroicon-o-eye" label="Detail" variant="ghost" size="sm" wire:click="openDetail('{{ $record->id }}')" />
                                        <x-ui.icon-button icon="heroicon-o-arrow-path" label="Toggle Status" variant="ghost" size="sm" wire:click="toggleActive('{{ $record->id }}')" />
                                        <x-ui.icon-button icon="heroicon-o-trash" label="Hapus" variant="ghost" size="sm" wire:click="confirmDelete('{{ $record->id }}')" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())
                    <div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>
                @endif
            @endif
        </div>
    </x-ui.card>

    <x-master-data.detail-drawer title="Detail Template Surat" width="42rem">
        @if ($detail)
            <dl class="mb-4 space-y-3 text-sm">
                <div>
                    <dt class="text-text-secondary">Nama</dt>
                    <dd class="mt-1 font-medium">{{ $detail->name }}</dd>
                </div>
                <div>
                    <dt class="text-text-secondary">Jenis Surat</dt>
                    <dd class="mt-1">{{ $detail->letter_type?->label() ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-text-secondary">Layanan</dt>
                    <dd class="mt-1">{{ $detail->service?->name ?? 'Umum' }}</dd>
                </div>
                <div>
                    <dt class="text-text-secondary">Versi</dt>
                    <dd class="mt-1">{{ $detail->version }}</dd>
                </div>
            </dl>
            <div class="mb-4">
                <x-ui.button size="sm" icon="heroicon-o-pencil-square" :href="route('master-data.letter-templates.edit', $detail)" wire:navigate>
                    Edit Isi Surat
                </x-ui.button>
            </div>
            <div class="rounded-lg border border-border bg-slate-50 p-4 text-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="prose prose-sm max-w-none dark:prose-invert">{!! $detail->body !!}</div>
            </div>
        @endif
    </x-master-data.detail-drawer>

    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Template Surat'])
</div>
