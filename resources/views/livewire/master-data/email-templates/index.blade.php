<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Master Data', 'url' => route('master-data.index')], ['label' => 'Template Email']]" />
    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', ['searchPlaceholder' => 'Cari template email...', 'addLabel' => 'Tambah Template'])
        <div wire:loading.flex wire:target="search,status,sortBy,delete,save,toggleActive" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada template email" description="Tambahkan template notifikasi email sistem." icon="heroicon-o-envelope"><x-slot:actions><x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Template</x-ui.button></x-slot:actions></x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head><tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kode</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Subjek</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr></x-slot:head>
                    <x-slot:body>@foreach ($records as $record)<tr wire:key="etpl-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                        <td class="px-5 py-3 text-sm font-medium">{{ $record->name }}</td>
                        <td class="px-5 py-3 text-sm"><x-ui.badge variant="secondary" soft>{{ $record->code }}</x-ui.badge></td>
                        <td class="px-5 py-3 text-sm">{{ Str::limit($record->subject, 40) }}</td>
                        <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                        <td class="px-5 py-3 text-right">@include('livewire.master-data.partials.row-actions', ['id' => $record->id])</td>
                    </tr>@endforeach</x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())<div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>@endif
            @endif
        </div>
    </x-ui.card>
    <x-master-data.form-drawer :title="$editingId ? 'Edit Template Email' : 'Tambah Template Email'" width="42rem">
        <div class="space-y-4">
            <x-ui.input label="Nama" wire:model="name" required :error="$errors->first('name')" />
            <x-ui.input label="Kode" wire:model="code" required hint="Identifikator unik, contoh: application_submitted" :error="$errors->first('code')" />
            <x-ui.input label="Subjek Email" wire:model="subject" required :error="$errors->first('subject')" />
            <x-ui.textarea label="Isi Email" wire:model="body" rows="10" required :error="$errors->first('body')" />
            <x-ui.toggle label="Status Aktif" wire:model="is_active" :checked="$is_active" />
        </div>
    </x-master-data.form-drawer>
    <x-master-data.detail-drawer title="Detail Template Email" width="42rem">
        @if ($detail)
            <dl class="mb-4 space-y-3 text-sm">
                <div><dt class="text-text-secondary">Nama</dt><dd class="mt-1 font-medium">{{ $detail->name }}</dd></div>
                <div><dt class="text-text-secondary">Kode</dt><dd class="mt-1">{{ $detail->code }}</dd></div>
                <div><dt class="text-text-secondary">Subjek</dt><dd class="mt-1">{{ $detail->subject }}</dd></div>
            </dl>
            <div class="rounded-lg border border-border bg-slate-50 p-4 text-sm dark:border-slate-800 dark:bg-slate-900">
                <pre class="whitespace-pre-wrap font-sans text-text-primary">{{ $detail->body }}</pre>
            </div>
        @endif
    </x-master-data.detail-drawer>
    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Template Email'])
</div>
