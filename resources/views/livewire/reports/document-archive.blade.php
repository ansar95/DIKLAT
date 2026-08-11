<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Laporan', 'url' => route('reports.index')],
            ['label' => $title],
        ]"
    >
        <x-slot:actions>
            @include('livewire.reports.partials.export-actions')
        </x-slot:actions>
    </x-layout.page-header>

    @include('livewire.reports.partials.filter-panel', ['options' => $options, 'showType' => false])

    <div wire:loading.delay class="mb-4">
        <x-ui.skeleton variant="table-row" :lines="5" />
    </div>

    <div wire:loading.remove.delay class="space-y-4">
        @forelse ($grouped as $applicationId => $documents)
            @php $first = $documents->first(); @endphp
            <x-ui.card
                :title="$first->application?->displayNumber().' — '.$first->application?->applicant?->full_name"
                :subtitle="$first->application?->title"
            >
                <x-ui.table>
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Persyaratan</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama File</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Ukuran</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Diunggah</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Versi</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($documents as $document)
                        <tr class="border-t border-border dark:border-slate-800" wire:key="doc-{{ $document->id }}">
                            <td class="px-5 py-3 text-sm font-medium">{{ $document->requirement?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-sm">{{ $document->original_name }}</td>
                            <td class="px-5 py-3 text-sm text-text-secondary">{{ $document->formattedSize() }}</td>
                            <td class="px-5 py-3">
                                <x-ui.badge :variant="$document->verification_status?->color() ?? 'gray'">{{ $document->verification_status?->label() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-3 text-sm text-text-secondary">{{ $document->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3 text-sm text-text-secondary" title="Timestamp versi terakhir">{{ $document->updated_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap justify-end gap-1">
                                    @if ($document->url())
                                        <x-ui.icon-button icon="heroicon-o-eye" label="Preview" variant="ghost" size="sm" :href="$document->url()" target="_blank" />
                                    @endif
                                    <x-ui.icon-button icon="heroicon-o-arrow-down-tray" label="Download" variant="ghost" size="sm" wire:click="download('{{ $document->id }}')" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>
        @empty
            <x-ui.empty-state title="Belum ada dokumen" description="Dokumen persyaratan yang diunggah akan muncul di sini." icon="heroicon-o-folder-open" />
        @endforelse

        <div class="mt-4">{{ $records->links() }}</div>
    </div>
</div>
