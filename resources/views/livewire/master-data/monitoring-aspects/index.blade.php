<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Master Data', 'url' => route('master-data.index')], ['label' => 'Aspek Pemantauan']]" />
    <x-ui.alert type="info" class="mb-4">Aspek disalin ke lembar pemantauan saat lembar dibuat. Perubahan di halaman ini hanya berlaku untuk lembar baru; lembar yang sudah ada tetap memakai aspek lamanya.</x-ui.alert>
    <x-ui.card :padding="false">
        @include('livewire.master-data.partials.table-toolbar', [
            'searchPlaceholder' => 'Cari kode atau nama aspek...',
            'addLabel' => 'Tambah Aspek',
            'filterView' => 'livewire.master-data.partials.filters.assessment-type-select',
            'filterData' => ['types' => $types],
        ])
        <div wire:loading.flex wire:target="search,status,filterType,sortBy,delete,save,toggleActive" class="flex-col">@include('livewire.master-data.partials.table-skeleton')</div>
        <div wire:loading.remove wire:target="search,status,filterType,sortBy,delete,save,toggleActive">
            @if ($records->total() === 0)
                <x-ui.empty-state title="Belum ada aspek pemantauan" description="Tambahkan aspek yang akan dinilai CI pada Lembar Pemantauan Magang." icon="heroicon-o-clipboard-document-check"><x-slot:actions><x-ui.button size="sm" icon="heroicon-o-plus" wire:click="openCreate">Tambah Aspek</x-ui.button></x-slot:actions></x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head><tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Urutan</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Kode</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama Aspek</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Tipe Penilaian</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Wajib</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                    </tr></x-slot:head>
                    <x-slot:body>@foreach ($records as $record)<tr wire:key="aspek-{{ $record->id }}" class="border-t border-border dark:border-slate-800">
                        <td class="px-5 py-3 text-sm tabular-nums">{{ $record->sort_order }}</td>
                        <td class="px-5 py-3 font-mono text-xs font-semibold">{{ $record->code }}</td>
                        <td class="px-5 py-3 text-sm">
                            <span class="font-medium">{{ $record->name }}</span>
                            @if ($record->description)<span class="block text-xs text-text-secondary">{{ \Illuminate\Support\Str::limit($record->description, 80) }}</span>@endif
                        </td>
                        <td class="px-5 py-3 text-sm">
                            {{ $record->assessment_type->label() }}
                            @if ($record->assessment_type === \App\Support\Enums\MonitoringAssessmentType::Numeric)
                                <span class="block text-xs text-text-secondary">{{ rtrim(rtrim(number_format($record->min_score, 2, ',', '.'), '0'), ',') }} – {{ rtrim(rtrim(number_format($record->max_score, 2, ',', '.'), '0'), ',') }}</span>
                            @elseif ($record->assessment_type === \App\Support\Enums\MonitoringAssessmentType::Choice)
                                <span class="block text-xs text-text-secondary">{{ implode(' / ', $record->options ?? []) }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-sm">@if ($record->is_required)<x-ui.badge variant="primary" size="sm">Wajib</x-ui.badge>@else<span class="text-text-secondary">Opsional</span>@endif</td>
                        <td class="px-5 py-3">@include('livewire.master-data.partials.status-badge', ['active' => $record->is_active])</td>
                        <td class="px-5 py-3 text-right">@include('livewire.master-data.partials.row-actions', ['id' => $record->id])</td>
                    </tr>@endforeach</x-slot:body>
                </x-ui.table>
                @if ($records->hasPages())<div class="border-t border-border px-5 py-4 dark:border-slate-800">{{ $records->links() }}</div>@endif
            @endif
        </div>
    </x-ui.card>
    <x-master-data.form-drawer :title="$editingId ? 'Edit Aspek Pemantauan' : 'Tambah Aspek Pemantauan'" width="36rem">
        <div class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2"><x-ui.input label="Kode" wire:model="code" required placeholder="Contoh: KEHADIRAN" hint="Huruf kapital, angka, dan garis bawah." :error="$errors->first('code')" class="uppercase" /></div>
                <x-ui.input label="Urutan" type="number" min="0" wire:model="sort_order" :error="$errors->first('sort_order')" />
            </div>
            <x-ui.input label="Nama Aspek" wire:model="name" required :error="$errors->first('name')" />
            <x-ui.select label="Tipe Penilaian" wire:model.live="assessment_type" required :error="$errors->first('assessment_type')">
                @foreach ($types as $type)
                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                @endforeach
            </x-ui.select>
            @if ($assessment_type === 'numeric')
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input label="Nilai Minimum" type="number" step="0.01" wire:model="min_score" required :error="$errors->first('min_score')" />
                    <x-ui.input label="Nilai Maksimum" type="number" step="0.01" wire:model="max_score" required :error="$errors->first('max_score')" />
                </div>
            @elseif ($assessment_type === 'choice')
                <x-ui.textarea label="Opsi Pilihan" wire:model="options_text" rows="4" required placeholder="Satu opsi per baris, contoh:&#10;Baik&#10;Cukup&#10;Kurang" hint="Minimal 2 opsi, satu opsi per baris." :error="$errors->first('options') ?: $errors->first('options.*')" />
            @endif
            <x-ui.textarea label="Keterangan" wire:model="description_text" rows="3" hint="Panduan singkat penilaian untuk CI." :error="$errors->first('description')" />
            <x-ui.toggle label="Wajib diisi" wire:model="is_required" :checked="$is_required" />
            <x-ui.toggle label="Status Aktif" wire:model="is_active" :checked="$is_active" />
            <p class="text-xs text-text-secondary">Aspek wajib harus diisi pada setiap monitoring sebelum lembar dapat diselesaikan. Aspek nonaktif tidak disertakan pada lembar baru.</p>
        </div>
    </x-master-data.form-drawer>
    <x-master-data.detail-drawer title="Detail Aspek Pemantauan">@if ($detail)<dl class="space-y-4 text-sm">
        <div><dt class="text-text-secondary">Kode</dt><dd class="mt-1 font-mono font-semibold">{{ $detail->code }}</dd></div>
        <div><dt class="text-text-secondary">Nama Aspek</dt><dd class="mt-1 font-medium">{{ $detail->name }}</dd></div>
        <div><dt class="text-text-secondary">Tipe Penilaian</dt><dd class="mt-1">{{ $detail->assessment_type->label() }}</dd></div>
        @if ($detail->assessment_type === \App\Support\Enums\MonitoringAssessmentType::Numeric)
            <div><dt class="text-text-secondary">Rentang Nilai</dt><dd class="mt-1">{{ $detail->min_score }} – {{ $detail->max_score }}</dd></div>
        @elseif ($detail->assessment_type === \App\Support\Enums\MonitoringAssessmentType::Choice)
            <div><dt class="text-text-secondary">Opsi</dt><dd class="mt-1">{{ implode(', ', $detail->options ?? []) }}</dd></div>
        @endif
        <div><dt class="text-text-secondary">Urutan</dt><dd class="mt-1">{{ $detail->sort_order }}</dd></div>
        <div><dt class="text-text-secondary">Wajib</dt><dd class="mt-1">{{ $detail->is_required ? 'Ya' : 'Tidak' }}</dd></div>
        <div><dt class="text-text-secondary">Keterangan</dt><dd class="mt-1 whitespace-pre-line">{{ $detail->description ?? '—' }}</dd></div>
        <div><dt class="text-text-secondary">Status</dt><dd class="mt-1">@include('livewire.master-data.partials.status-badge', ['active' => $detail->is_active])</dd></div>
    </dl>@endif</x-master-data.detail-drawer>
    @include('livewire.master-data.partials.delete-modal', ['title' => 'Hapus Aspek Pemantauan'])
</div>
