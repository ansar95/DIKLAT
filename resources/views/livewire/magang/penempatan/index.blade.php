<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Penempatan'],
        ]"
    >
        @can('viewAny', \App\Models\Master\ClinicalInstructor::class)
            <x-slot:actions>
                <x-ui.button variant="outline" icon="heroicon-o-user-circle" :href="route('master-data.clinical-instructors')" wire:navigate>Master CI</x-ui.button>
            </x-slot:actions>
        @endcan
    </x-layout.page-header>

    @php
        $th = 'px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary';
        $sortIcon = fn (string $column) => $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '';
        $hasFilters = $search !== '' || $status !== '' || $campus_id !== '' || $ruangan_id !== '' || $ci_id !== '' || $date !== '' || $period_number !== '';
        $canSelect = $canCreate || $canBulk;
        $pageIds = $records->pluck('id')->all();
        $pageSelected = $pageIds !== [] && array_diff($pageIds, $selected) === [];
        $cards = [
            ['label' => 'Siap Ditempatkan', 'value' => $summary['ready'], 'icon' => 'heroicon-o-check-badge', 'tone' => 'success', 'status' => 'unplaced', 'change' => 'Selesai orientasi, belum ada periode'],
            ['label' => 'Sudah Memiliki Penempatan', 'value' => $summary['placed'], 'icon' => 'heroicon-o-map-pin', 'tone' => 'primary', 'status' => 'placed', 'change' => 'Minimal satu periode'],
            ['label' => 'Sedang Aktif', 'value' => $summary['active'], 'icon' => 'heroicon-o-play-circle', 'tone' => 'secondary', 'status' => 'active', 'change' => 'Periode berjalan hari ini'],
            ['label' => 'Periode Mendatang', 'value' => $summary['upcoming'], 'icon' => 'heroicon-o-calendar-days', 'tone' => 'primary', 'status' => 'scheduled', 'change' => 'Periode berstatus Terjadwal'],
            ['label' => 'Belum Ada Periode Berikutnya', 'value' => $summary['no_next'], 'icon' => 'heroicon-o-exclamation-triangle', 'tone' => 'warning', 'status' => 'no_next', 'change' => 'Masa magang belum tercakup'],
        ];
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5">
        @foreach ($cards as $card)
            <button type="button" wire:click="setStatus('{{ $card['status'] }}')" @class([
                'ds-focus block w-full rounded-[var(--radius-lg)] text-left',
                'ring-2 ring-primary/40' => $status === $card['status'],
            ])>
                <x-ui.statistic-card :label="$card['label']" :value="number_format($card['value'])" :icon="$card['icon']" :tone="$card['tone']" :change="$card['change']" />
            </button>
        @endforeach
    </div>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="md:col-span-2">
                <x-ui.search-box placeholder="Cari nama atau nomor registrasi..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Status Penempatan" wire:model.live="status">
                <option value="">Semua status</option>
                @foreach ($statusFilters as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Institusi" wire:model.live="campus_id">
                <option value="">Semua institusi</option>
                @foreach ($campuses as $campus)
                    <option value="{{ $campus->id }}">{{ $campus->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Ruangan" wire:model.live="ruangan_id">
                <option value="">Semua ruangan</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}">{{ $room->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Clinical Instructor (CI)" wire:model.live="ci_id">
                <option value="">Semua CI</option>
                @foreach ($instructors as $instructor)
                    <option value="{{ $instructor->id }}">{{ $instructor->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input type="date" label="Ditempatkan pada Tanggal" wire:model.live="date" />
            <x-ui.select label="Periode" wire:model.live="period_number">
                <option value="">Semua periode</option>
                @for ($i = 1; $i <= $maxPeriod; $i++)
                    <option value="{{ $i }}">Periode {{ $i }}</option>
                @endfor
            </x-ui.select>
        </div>
        @if ($hasFilters)
            <div class="mt-3 flex justify-end">
                <x-ui.button variant="ghost" size="sm" icon="heroicon-o-x-mark" wire:click="resetFilters">Reset filter</x-ui.button>
            </div>
        @endif
    </x-ui.card>

    @if ($canSelect)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-[var(--radius-lg)] border border-border bg-surface px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm text-text-secondary">
                <strong class="text-text-primary dark:text-white">{{ count($selected) }}</strong> peserta dipilih
                @if (count($selected))
                    · <button type="button" class="font-medium text-primary hover:underline" wire:click="clearSelection">Kosongkan pilihan</button>
                @endif
            </p>
            <div class="flex flex-wrap gap-2">
                @if ($canCreate)
                    <x-ui.button variant="outline" icon="heroicon-o-calendar" wire:click="openInternship" :disabled="count($selected) === 0">Atur Masa Magang</x-ui.button>
                @endif
                @if ($canBulk)
                    <x-ui.button icon="heroicon-o-user-group" wire:click="openBulk" :disabled="count($selected) === 0">Tetapkan Beberapa Peserta</x-ui.button>
                @endif
            </div>
        </div>
    @endif

    <div wire:loading.delay class="mb-4 w-full">
        <x-ui.skeleton variant="table-row" :lines="5" />
    </div>

    <div wire:loading.remove.delay>
        <x-ui.table>
            <x-slot:head>
                <tr>
                    @if ($canSelect)
                        <th class="w-10 px-4 py-3">
                            <input type="checkbox" @checked($pageSelected) wire:click="togglePage({{ json_encode($pageIds) }})" class="h-4 w-4 rounded border-border text-primary focus:ring-primary/30" aria-label="Pilih semua di halaman ini">
                        </th>
                    @endif
                    <th class="{{ $th }}">No</th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('registration_number')">Nomor Registrasi {{ $sortIcon('registration_number') }}</button></th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('full_name')">Nama {{ $sortIcon('full_name') }}</button></th>
                    <th class="{{ $th }}">Institusi</th>
                    <th class="{{ $th }}">Prodi</th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('internship_start_date')">Periode Magang {{ $sortIcon('internship_start_date') }}</button></th>
                    <th class="{{ $th }}">Jumlah Periode</th>
                    <th class="{{ $th }}">Penempatan Saat Ini</th>
                    <th class="{{ $th }}">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $peserta)
                    @php
                        $placement = $peserta->placementSummary();
                        $current = $peserta->currentPenempatan();
                        $next = $peserta->nextPenempatan();
                    @endphp
                    <tr class="border-t border-border align-top dark:border-slate-800" wire:key="penempatan-{{ $peserta->id }}">
                        @if ($canSelect)
                            <td class="px-4 py-3">
                                <input type="checkbox" value="{{ $peserta->id }}" wire:model.live="selected" class="h-4 w-4 rounded border-border text-primary focus:ring-primary/30" aria-label="Pilih {{ $peserta->full_name }}">
                            </td>
                        @endif
                        <td class="px-4 py-3 text-sm text-text-secondary">{{ $records->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 text-sm">
                            <a href="{{ route('magang.penempatan.show', $peserta) }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $peserta->registration_number }}</a>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium">{{ $peserta->full_name }}</td>
                        <td class="px-4 py-3 text-sm">{{ $peserta->suratMasuk?->campus?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm">{{ $peserta->studyProgram?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm">
                            @if ($peserta->hasInternshipPeriod())
                                {{ $peserta->internshipPeriodLabel() }}
                            @else
                                <span class="text-amber-700 dark:text-amber-300">Belum ditentukan</span>
                                @if ($canCreate)
                                    <button type="button" class="block text-xs font-medium text-primary hover:underline" wire:click="openInternship('{{ $peserta->id }}')">Atur masa magang</button>
                                @endif
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm font-semibold">{{ $placement['valid_count'] }} <span class="font-normal text-text-secondary">periode</span></td>
                        <td class="px-4 py-3 text-sm">
                            @if ($current)
                                <p class="font-medium">{{ $current->ruangan?->name ?? '—' }}</p>
                                <p class="text-xs text-text-secondary">CI: {{ $current->ci?->name ?? '—' }}</p>
                                <p class="text-xs text-text-secondary">{{ $current->periodLabel() }} · {{ $current->dateRange() }}</p>
                            @elseif ($next)
                                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700 dark:text-sky-300">Mendatang</p>
                                <p class="font-medium">{{ $next->ruangan?->name ?? '—' }}</p>
                                <p class="text-xs text-text-secondary">{{ $next->periodLabel() }} · {{ $next->dateRange() }}</p>
                            @else
                                <span class="text-text-secondary">Belum ada penempatan aktif.</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <x-ui.badge :variant="$placement['color']">{{ $placement['label'] }}</x-ui.badge>
                            @if ($placement['needs_next'])
                                <span class="mt-1 block text-xs text-amber-700 dark:text-amber-300">Belum ada periode berikutnya</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <x-ui.button size="sm" variant="outline" icon="heroicon-o-eye" :href="route('magang.penempatan.show', $peserta)" wire:navigate>Kelola</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            @else
                <x-slot:empty>
                    <x-ui.empty-state
                        title="Belum ada peserta"
                        description="{{ $hasFilters ? 'Tidak ada peserta yang sesuai dengan filter.' : 'Peserta muncul di sini setelah menyelesaikan orientasi (Lolos Verifikasi, Lunas, dan Hadir orientasi).' }}"
                        icon="heroicon-o-map-pin"
                    />
                </x-slot:empty>
            @endif
        </x-ui.table>

        <div class="mt-4">
            {{ $records->links() }}
        </div>
    </div>

    {{-- Modal tetapkan beberapa peserta sekaligus --}}
    <div x-data="{ open: @entangle('showBulk') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeBulk()"></div>
                <div class="relative z-20 flex max-h-[92vh] w-full max-w-3xl flex-col" @click.stop>
                    <div class="ds-card flex min-h-0 flex-col overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">Tetapkan Beberapa Peserta</h2>
                            <p class="text-sm text-text-secondary">{{ count($selected) }} peserta dipilih. Setiap peserta mendapat satu periode penempatan sendiri dengan ruangan dan CI yang sama.</p>
                        </div>
                        <div class="min-h-0 space-y-4 overflow-y-auto px-5 py-4 text-sm">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-ui.input type="date" label="Tanggal Mulai" wire:model.live="bulk_start_date" required :error="$errors->first('start_date')" />
                                <x-ui.input type="date" label="Tanggal Selesai" wire:model.live="bulk_end_date" required :error="$errors->first('end_date')" />
                                <x-ui.select label="Ruangan" wire:model.live="bulk_ruangan_id" required :error="$errors->first('ruangan_id') ?: ($bulkPreview['errors']['ruangan_id'] ?? null)" hint="Hanya ruangan aktif dari Master Unit / Ruangan.">
                                    <option value="">Pilih ruangan</option>
                                    @foreach ($rooms as $room)
                                        <option value="{{ $room->id }}">{{ $room->name }}</option>
                                    @endforeach
                                </x-ui.select>
                                <x-ui.select label="Clinical Instructor (CI)" wire:model.live="bulk_ci_id" required :error="$errors->first('ci_id') ?: ($bulkPreview['errors']['ci_id'] ?? null)" hint="Satu CI dapat membimbing beberapa peserta.">
                                    <option value="">Pilih CI</option>
                                    @foreach ($instructors as $instructor)
                                        <option value="{{ $instructor->id }}">{{ $instructor->optionLabel() }}</option>
                                    @endforeach
                                </x-ui.select>
                            </div>
                            <x-ui.textarea label="Catatan" wire:model="bulk_notes" rows="2" placeholder="Opsional, dikirim ke peserta" :error="$errors->first('notes')" />

                            @if ($errors->has('peserta_ids'))
                                <x-ui.alert type="danger" title="Penempatan tidak disimpan">
                                    <ul class="list-disc space-y-0.5 pl-4">
                                        @foreach ($errors->get('peserta_ids') as $message)
                                            <li>{{ $message }}</li>
                                        @endforeach
                                    </ul>
                                </x-ui.alert>
                            @endif

                            @if ($bulkPreview)
                                <div class="grid gap-4 md:grid-cols-2">
                                    <div class="rounded-[var(--radius-md)] border border-green-200 bg-green-50/60 p-3 dark:border-green-900 dark:bg-green-950/30">
                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-green-800 dark:text-green-300">Berhasil · {{ count($bulkPreview['ok']) }}</p>
                                        @forelse ($bulkPreview['ok'] as $item)
                                            <div class="border-t border-green-200/70 py-1.5 first:border-t-0 dark:border-green-900/60" wire:key="ok-{{ $item['peserta']->id }}">
                                                <p class="font-medium">{{ $item['peserta']->full_name }} <span class="text-xs font-normal text-text-secondary">{{ $item['peserta']->registration_number }}</span></p>
                                                @foreach ($item['warnings'] as $warning)
                                                    <p class="text-xs text-amber-700 dark:text-amber-300">{{ $warning }}</p>
                                                @endforeach
                                            </div>
                                        @empty
                                            <p class="text-xs text-text-secondary">Tidak ada peserta yang dapat diproses.</p>
                                        @endforelse
                                    </div>
                                    <div class="rounded-[var(--radius-md)] border border-red-200 bg-red-50/60 p-3 dark:border-red-900 dark:bg-red-950/30">
                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-red-700 dark:text-red-300">Gagal · {{ count($bulkPreview['failed']) }}</p>
                                        @forelse ($bulkPreview['failed'] as $item)
                                            <div class="border-t border-red-200/70 py-1.5 first:border-t-0 dark:border-red-900/60" wire:key="failed-{{ $item['peserta']->id }}">
                                                <p class="font-medium">{{ $item['peserta']->full_name }} <span class="text-xs font-normal text-text-secondary">{{ $item['peserta']->registration_number }}</span></p>
                                                <p class="text-xs text-red-700 dark:text-red-300">{{ $item['reason'] }}</p>
                                            </div>
                                        @empty
                                            <p class="text-xs text-text-secondary">Semua peserta memenuhi syarat.</p>
                                        @endforelse
                                    </div>
                                </div>
                                @if (count($bulkPreview['failed']))
                                    <x-ui.alert type="warning">
                                        Penempatan diproses sekaligus: bila ada peserta yang gagal, tidak ada data yang disimpan.
                                        <button type="button" class="font-semibold underline" wire:click="removeFailed">Keluarkan {{ count($bulkPreview['failed']) }} peserta gagal dari pilihan</button>
                                    </x-ui.alert>
                                @endif
                            @else
                                <div>
                                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-text-secondary">Peserta terpilih</p>
                                    <ul class="divide-y divide-border rounded-[var(--radius-md)] border border-border dark:divide-slate-800 dark:border-slate-800">
                                        @foreach ($selectedPeserta as $item)
                                            <li class="flex items-center justify-between gap-2 px-3 py-1.5" wire:key="sel-{{ $item->id }}">
                                                <span class="font-medium">{{ $item->full_name }}</span>
                                                <span class="text-xs text-text-secondary">{{ $item->registration_number }} · Masa magang {{ $item->internshipPeriodLabel() }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <p class="mt-2 text-xs text-text-secondary">Isi tanggal untuk melihat pratinjau peserta yang berhasil dan gagal.</p>
                                </div>
                            @endif
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" wire:click="closeBulk">Batal</x-ui.button>
                            <x-ui.button
                                icon="heroicon-o-check"
                                wire:click="bulkAssign"
                                wireTarget="bulkAssign"
                                wire:confirm="Tetapkan penempatan untuk {{ count($selected) }} peserta? Email pemberitahuan dikirim ke setiap peserta."
                                :disabled="! $bulkPreview || count($bulkPreview['failed']) > 0 || count($bulkPreview['ok']) === 0"
                            >Tetapkan Penempatan</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Modal atur masa magang --}}
    <div x-data="{ open: @entangle('showInternship') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeInternship()"></div>
                <div class="relative z-20 w-full max-w-lg" @click.stop>
                    <div class="ds-card overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">Atur Masa Magang</h2>
                            <p class="text-sm text-text-secondary">{{ count($selected) }} peserta dipilih. Semua periode penempatan harus berada di dalam masa magang.</p>
                        </div>
                        <div class="space-y-4 px-5 py-4 text-sm">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-ui.input type="date" label="Tanggal Mulai Magang" wire:model="internship_start_date" required :error="$errors->first('internship_start_date')" />
                                <x-ui.input type="date" label="Tanggal Selesai Magang" wire:model="internship_end_date" required :error="$errors->first('internship_end_date')" />
                            </div>
                            <x-ui.textarea label="Catatan" wire:model="internship_note" rows="2" placeholder="Opsional" :error="$errors->first('note')" />
                            <ul class="max-h-40 divide-y divide-border overflow-y-auto rounded-[var(--radius-md)] border border-border dark:divide-slate-800 dark:border-slate-800">
                                @foreach ($selectedPeserta as $item)
                                    <li class="flex items-center justify-between gap-2 px-3 py-1.5" wire:key="int-{{ $item->id }}">
                                        <span class="font-medium">{{ $item->full_name }}</span>
                                        <span class="text-xs text-text-secondary">Saat ini: {{ $item->internshipPeriodLabel() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($errors->has('peserta_ids'))
                                <x-ui.alert type="danger" title="Masa magang tidak disimpan">
                                    <ul class="list-disc space-y-0.5 pl-4">
                                        @foreach ($errors->get('peserta_ids') as $message)
                                            <li>{{ $message }}</li>
                                        @endforeach
                                    </ul>
                                </x-ui.alert>
                            @endif
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" wire:click="closeInternship">Batal</x-ui.button>
                            <x-ui.button icon="heroicon-o-check" wire:click="saveInternship" wireTarget="saveInternship">Simpan Masa Magang</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
