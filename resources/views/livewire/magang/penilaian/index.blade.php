<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Magang'],
            ['label' => 'Penilaian Akhir'],
        ]"
    >
        @can('viewAny', \App\Models\Master\AssessmentPredicate::class)
            <x-slot:actions>
                <x-ui.button variant="outline" icon="heroicon-o-trophy" :href="route('master-data.predicates')" wire:navigate>Master Predikat</x-ui.button>
            </x-slot:actions>
        @endcan
    </x-layout.page-header>

    @php
        $th = 'px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary';
        $sortIcon = fn (string $column) => $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '';
        $hasFilters = $search !== '' || $status !== '' || $campus_id !== '' || $study_program_id !== '' || $period_number !== '' || $date !== '';
        $cards = [
            ['status' => 'not_ready', 'tone' => 'warning', 'change' => 'Pemantauan periode belum lengkap'],
            ['status' => 'ready', 'tone' => 'secondary', 'change' => 'Seluruh lembar periode selesai'],
            ['status' => 'in_progress', 'tone' => 'primary', 'change' => 'Draft penilaian tersimpan'],
            ['status' => 'completed', 'tone' => 'success', 'change' => 'Penilaian final & terkunci'],
        ];
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as $card)
            @php $enum = \App\Support\Enums\MagangPenilaianAkhirStatus::from($card['status']); @endphp
            <button type="button" wire:click="setStatus('{{ $card['status'] }}')" @class([
                'ds-focus block w-full rounded-[var(--radius-lg)] text-left',
                'ring-2 ring-primary/40' => $status === $card['status'],
            ])>
                <x-ui.statistic-card :label="$enum->label()" :value="number_format($summary[$card['status']])" :icon="$enum->icon()" :tone="$card['tone']" :change="$card['change']" />
            </button>
        @endforeach
    </div>

    <x-ui.card class="mb-4" title="Filter & Pencarian">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div class="md:col-span-2 xl:col-span-1">
                <x-ui.search-box placeholder="Cari nama atau nomor registrasi..." wire:model.live.debounce.400ms="search" />
            </div>
            <x-ui.select label="Status Penilaian" wire:model.live="status">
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
            <x-ui.select label="Program Studi" wire:model.live="study_program_id">
                <option value="">Semua program studi</option>
                @foreach ($studyPrograms as $program)
                    <option value="{{ $program->id }}">{{ $program->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select label="Memiliki Periode" wire:model.live="period_number">
                <option value="">Semua periode</option>
                @for ($i = 1; $i <= $maxPeriod; $i++)
                    <option value="{{ $i }}">Periode {{ $i }}</option>
                @endfor
            </x-ui.select>
            <x-ui.input type="date" label="Magang Berlangsung pada Tanggal" wire:model.live="date" />
        </div>
        @if ($hasFilters)
            <div class="mt-3 flex justify-end">
                <x-ui.button variant="ghost" size="sm" icon="heroicon-o-x-mark" wire:click="resetFilters">Reset filter</x-ui.button>
            </div>
        @endif
    </x-ui.card>

    <div wire:loading.delay class="mb-4 w-full">
        <x-ui.skeleton variant="table-row" :lines="5" />
    </div>

    <div wire:loading.remove.delay>
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th class="{{ $th }}">No</th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('registration_number')">Nomor Registrasi {{ $sortIcon('registration_number') }}</button></th>
                    <th class="{{ $th }}"><button type="button" wire:click="sortBy('full_name')">Nama {{ $sortIcon('full_name') }}</button></th>
                    <th class="{{ $th }}">Institusi</th>
                    <th class="{{ $th }}">Program Studi</th>
                    <th class="{{ $th }}">Jumlah Periode</th>
                    <th class="{{ $th }}">Jumlah Monitoring</th>
                    <th class="{{ $th }}">Status Pemantauan</th>
                    <th class="{{ $th }}">Status Penilaian Akhir</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                </tr>
            </x-slot:head>

            @if ($records->count())
                @foreach ($records as $item)
                    @php
                        $valid = $item->penempatan->reject(fn ($p) => $p->isCancelled());
                        $completedSheets = $valid->filter(fn ($p) => $p->lembarPemantauan?->isCompleted())->count();
                        $monitoring = $valid->sum(fn ($p) => $p->lembarPemantauan?->entries_count ?? 0);
                        $finalStatus = $service->statusFor($item);
                    @endphp
                    <tr class="border-t border-border align-top dark:border-slate-800" wire:key="penilaian-{{ $item->id }}">
                        <td class="px-4 py-3 text-sm text-text-secondary">{{ $records->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 text-sm">
                            <a href="{{ route('magang.penilaian.show', $item) }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $item->registration_number ?? '—' }}</a>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium">{{ $item->full_name }}</td>
                        <td class="px-4 py-3 text-sm">{{ $item->suratMasuk?->campus?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm">{{ $item->studyProgram?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm"><span class="font-semibold">{{ $valid->count() }}</span> <span class="text-text-secondary">periode</span></td>
                        <td class="px-4 py-3 text-sm"><span class="font-semibold">{{ $monitoring }}</span> <span class="text-text-secondary">kali</span></td>
                        <td class="px-4 py-3">
                            @if ($valid->isNotEmpty() && $completedSheets === $valid->count())
                                <x-ui.badge variant="success">Selesai</x-ui.badge>
                            @else
                                <x-ui.badge variant="warning">{{ $completedSheets }}/{{ $valid->count() }} lembar selesai</x-ui.badge>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <x-ui.badge :variant="$finalStatus->color()">{{ $finalStatus->label() }}</x-ui.badge>
                            @if ($item->penilaianAkhir?->isFinal() && ($item->penilaianAkhir->predikat_code || $item->penilaianAkhir->final_score !== null))
                                <span class="mt-1 block text-xs font-medium text-text-secondary">Hasil: {{ $item->penilaianAkhir->resultLabel() }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <x-ui.button size="sm" variant="outline" icon="heroicon-o-clipboard-document-check" :href="route('magang.penilaian.show', $item)" wire:navigate>
                                {{ in_array($finalStatus, [\App\Support\Enums\MagangPenilaianAkhirStatus::Ready, \App\Support\Enums\MagangPenilaianAkhirStatus::InProgress], true) ? 'Nilai' : 'Lihat Rekap' }}
                            </x-ui.button>
                        </td>
                    </tr>
                @endforeach
            @else
                <x-slot:empty>
                    <x-ui.empty-state
                        title="Belum ada peserta dengan data pemantauan"
                        description="{{ $hasFilters ? 'Tidak ada peserta yang sesuai dengan filter.' : 'Peserta tampil di sini setelah memiliki lembar pemantauan (menu Magang › Lembar Pemantauan).' }}"
                        icon="heroicon-o-clipboard-document-check"
                    />
                </x-slot:empty>
            @endif
        </x-ui.table>

        <div class="mt-4">
            {{ $records->links() }}
        </div>
    </div>
</div>
