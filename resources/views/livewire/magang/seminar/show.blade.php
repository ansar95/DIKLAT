<div>
    @php
        $status = \App\Support\Enums\MagangSeminarStatus::class;
        $decisions = [
            'approve' => ['title' => 'Setujui Pengajuan Seminar', 'confirm' => 'Ya, Setujui', 'variant' => 'success', 'label' => 'Catatan (opsional)', 'hint' => 'Peserta akan menerima email persetujuan dan siap dijadwalkan.'],
            'revision' => ['title' => 'Minta Revisi Pengajuan', 'confirm' => 'Kirim Permintaan Revisi', 'variant' => 'primary', 'label' => 'Catatan Revisi', 'hint' => 'Contoh: Judul seminar perlu diperjelas.'],
            'reject' => ['title' => 'Tolak Pengajuan Seminar', 'confirm' => 'Ya, Tolak', 'variant' => 'danger', 'label' => 'Alasan Penolakan', 'hint' => 'Alasan dikirim ke peserta melalui email.'],
        ];
        $dialog = $decisions[$decision] ?? $decisions['approve'];
        $th = 'px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary';
    @endphp

    <x-layout.page-header
        title="Pengajuan Seminar"
        :description="$peserta->full_name.' · '.$peserta->registration_number"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Seminar', 'url' => route('magang.seminar.index')],
            ['label' => $peserta->full_name],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-left" :href="route('magang.seminar.index')" wire:navigate>Kembali</x-ui.button>
            <x-ui.button variant="outline" icon="heroicon-o-user" :href="route('magang.peserta.show', $peserta)" wire:navigate>Detail Peserta</x-ui.button>
            @if ($canChoose)
                <x-ui.button variant="outline" icon="heroicon-o-adjustments-horizontal" :href="route('magang.seminar.pilihan', $peserta)" wire:navigate>Pilihan Seminar</x-ui.button>
            @endif
            @if ($canAssign)
                <x-ui.button icon="heroicon-o-calendar-days" wire:click="openAssign">Jadwalkan</x-ui.button>
            @endif
        </x-slot:actions>
    </x-layout.page-header>

    @if (! $record->is_current)
        <x-ui.alert type="info" title="Riwayat pengajuan" class="mb-6">Pengajuan ini sudah tidak berlaku karena peserta memiliki pilihan/pengajuan seminar yang lebih baru.</x-ui.alert>
    @endif

    @error('decision')
        <x-ui.alert type="danger" title="Verifikasi tidak dapat diproses" class="mb-6">{{ $message }}</x-ui.alert>
    @enderror

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            <x-ui.card title="Data Peserta">
                @include('livewire.magang.seminar.partials.peserta-info', ['peserta' => $peserta, 'pengajuan' => $record])
            </x-ui.card>

            <x-ui.card title="Pengajuan" :subtitle="$record->optionLabel().' · dipilih '.($record->chosen_at?->translatedFormat('d F Y H:i') ?? '-').' oleh '.($record->chooser?->name ?? '-')">
                @if ($record->isParticipating())
                    <dl class="space-y-3 text-sm">
                        <div><dt class="text-xs text-text-secondary">Judul Seminar</dt><dd class="mt-0.5 text-base font-semibold">{{ $record->title }}</dd></div>
                        <div><dt class="text-xs text-text-secondary">Catatan</dt><dd class="mt-0.5 whitespace-pre-line">{{ filled($record->notes) ? $record->notes : '—' }}</dd></div>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div><dt class="text-xs text-text-secondary">Tanggal Pengajuan</dt><dd class="mt-0.5">{{ $record->submitted_at?->translatedFormat('d F Y H:i') ?? '—' }}</dd></div>
                            <div><dt class="text-xs text-text-secondary">Diajukan oleh</dt><dd class="mt-0.5">{{ $record->submitter?->name ?? '—' }}</dd></div>
                            <div><dt class="text-xs text-text-secondary">Jumlah Revisi</dt><dd class="mt-0.5">{{ $record->revision_count }}x</dd></div>
                        </div>
                    </dl>
                @else
                    <x-ui.alert type="success" title="Tidak mengikuti seminar">Peserta memilih tidak mengikuti seminar. Proses dapat dilanjutkan ke Surat Keterangan Selesai Magang.</x-ui.alert>
                @endif
            </x-ui.card>

            @if ($record->isParticipating())
                <x-ui.card title="Verifikasi">
                    @switch(true)
                        @case($record->status === $status::Submitted)
                            <p class="text-sm text-text-secondary">Pengajuan menunggu verifikasi. Periksa judul seminar lalu tentukan keputusan.</p>
                            @break
                        @case($record->status === $status::RevisionRequired)
                            <x-ui.alert type="warning" title="Menunggu perbaikan peserta">
                                {{ $record->revision_notes }}
                                <span class="mt-1 block text-xs">Diminta oleh {{ $record->revisionRequester?->name ?? '-' }} pada {{ $record->revision_requested_at?->translatedFormat('d F Y H:i') }}.</span>
                            </x-ui.alert>
                            @break
                        @case($record->status === $status::Rejected)
                            <x-ui.alert type="danger" title="Pengajuan ditolak">
                                {{ $record->rejection_reason }}
                                <span class="mt-1 block text-xs">Ditolak oleh {{ $record->rejecter?->name ?? '-' }} pada {{ $record->rejected_at?->translatedFormat('d F Y H:i') }}.</span>
                            </x-ui.alert>
                            @break
                        @default
                            <x-ui.alert type="success" title="Pengajuan disetujui">Disetujui oleh {{ $record->approver?->name ?? '-' }} pada {{ $record->approved_at?->translatedFormat('d F Y H:i') }}.</x-ui.alert>
                    @endswitch

                    @if ($canVerify)
                        <div class="mt-4 flex flex-wrap gap-2 border-t border-border pt-4 dark:border-slate-800">
                            <x-ui.button variant="success" icon="heroicon-o-check-circle" wire:click="openDecision('approve')">Setujui</x-ui.button>
                            <x-ui.button variant="outline" icon="heroicon-o-pencil-square" wire:click="openDecision('revision')">Minta Revisi</x-ui.button>
                            <x-ui.button variant="danger" icon="heroicon-o-x-circle" wire:click="openDecision('reject')">Tolak</x-ui.button>
                        </div>
                    @endif
                </x-ui.card>

                <x-ui.card title="Jadwal & Kehadiran" :padding="false">
                    @if ($rows->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-slate-50 dark:bg-slate-900">
                                    <tr>
                                        <th class="{{ $th }}">Kode</th>
                                        <th class="{{ $th }}">Tanggal & Waktu</th>
                                        <th class="{{ $th }}">Lokasi</th>
                                        <th class="{{ $th }}">Status Jadwal</th>
                                        <th class="{{ $th }}">Kehadiran</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $row)
                                        <tr class="border-t border-border align-top dark:border-slate-800" wire:key="row-{{ $row->id }}">
                                            <td class="px-4 py-3">
                                                <a href="{{ route('magang.seminar.jadwal.show', $row->jadwal_id) }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $row->jadwal?->code }}</a>
                                                @if ($row->removalLabel())
                                                    <span class="block text-xs text-text-secondary">{{ $row->removalLabel() }}</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3">{{ $row->jadwal?->formattedDate(false) }}<span class="block text-xs text-text-secondary">{{ $row->jadwal?->timeRange() }}</span></td>
                                            <td class="px-4 py-3">{{ $row->jadwal?->location }}</td>
                                            <td class="px-4 py-3"><x-ui.badge size="sm" :variant="$row->jadwal?->status->color() ?? 'gray'">{{ $row->jadwal?->status->label() }}</x-ui.badge></td>
                                            <td class="px-4 py-3">
                                                <x-ui.badge size="sm" :variant="$row->attendance()->color()">{{ $row->attendance()->label() }}</x-ui.badge>
                                                @if ($row->attendedTime())<span class="block text-xs text-text-secondary">Jam {{ str_replace(':', '.', $row->attendedTime()) }}</span>@endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="p-5">
                            <x-ui.empty-state title="Belum dijadwalkan" :description="$record->isSchedulable() ? 'Pengajuan sudah disetujui. Tambahkan peserta ke jadwal seminar.' : 'Jadwal dibuat setelah pengajuan disetujui.'" icon="heroicon-o-calendar-days">
                                @if ($canAssign)
                                    <x-slot:actions>
                                        <x-ui.button size="sm" icon="heroicon-o-calendar-days" wire:click="openAssign">Jadwalkan</x-ui.button>
                                    </x-slot:actions>
                                @endif
                            </x-ui.empty-state>
                        </div>
                    @endif
                </x-ui.card>
            @endif
        </div>

        <div class="min-w-0 space-y-6">
            <x-ui.card title="Kesiapan Surat Keterangan Selesai">
                <x-ui.badge :variant="$readiness['color']" size="lg">{{ $readiness['label'] }}</x-ui.badge>
                @if ($readiness['reason'])
                    <p class="mt-2 text-sm text-text-secondary">{{ $readiness['reason'] }}</p>
                @endif
                <p class="mt-3 text-xs text-text-secondary">Seminar bersifat opsional: peserta siap bila penilaian akhir selesai dan seminar Tidak Mengikuti atau Selesai.</p>
            </x-ui.card>

            <x-ui.card title="Timeline Seminar">
                <x-ui.timeline :items="$timeline" />
            </x-ui.card>

            <x-ui.card title="Riwayat Aktivitas" subtitle="Termasuk riwayat revisi dan penolakan.">
                @if ($histories->isNotEmpty())
                    <ul class="space-y-3 text-sm">
                        @foreach ($histories as $history)
                            <li class="border-b border-border/60 pb-3 last:border-0 last:pb-0 dark:border-slate-800" wire:key="history-{{ $history->id }}">
                                <p class="font-medium">{{ $history->event?->label() }}</p>
                                @if ($history->subject)<p class="text-text-secondary">{{ $history->subject }}</p>@endif
                                @if ($history->notes)<p class="whitespace-pre-line text-text-secondary">{{ $history->notes }}</p>@endif
                                <p class="mt-0.5 text-xs text-text-secondary">{{ $history->occurred_at?->translatedFormat('d M Y H:i') }} · {{ $history->actor?->name ?? 'Sistem' }}</p>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-text-secondary">Belum ada aktivitas.</p>
                @endif
            </x-ui.card>
        </div>
    </div>

    {{-- Modal keputusan verifikasi --}}
    <div x-data="{ open: @entangle('showDecision') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeDecision()"></div>
                <div class="relative z-20 w-full max-w-lg" @click.stop>
                    <div class="ds-card overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">{{ $dialog['title'] }}</h2>
                            <p class="text-sm text-text-secondary">{{ $peserta->full_name }} · {{ $record->title }}</p>
                        </div>
                        <div class="space-y-3 px-5 py-4 text-sm">
                            <x-ui.textarea :label="$dialog['label']" wire:model="decisionNotes" :rows="4" :required="$decision !== 'approve'" :hint="$dialog['hint']" :error="$errors->first('notes')" />
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" wire:click="closeDecision">Batal</x-ui.button>
                            <x-ui.button :variant="$dialog['variant']" icon="heroicon-o-check" wire:click="submitDecision" wireTarget="submitDecision">{{ $dialog['confirm'] }}</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Modal jadwalkan --}}
    <div x-data="{ open: @entangle('showAssign') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity class="fixed inset-0 z-[var(--ds-z-modal)] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closeAssign()"></div>
                <div class="relative z-20 w-full max-w-lg" @click.stop>
                    <div class="ds-card overflow-hidden shadow-elevated">
                        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
                            <h2 class="text-lg font-semibold">Jadwalkan Seminar</h2>
                            <p class="text-sm text-text-secondary">{{ $peserta->full_name }} · {{ $peserta->registration_number }}</p>
                        </div>
                        <div class="space-y-3 px-5 py-4 text-sm">
                            @if ($errors->has('peserta_ids'))
                                <x-ui.alert type="danger" title="Peserta tidak dapat dijadwalkan">
                                    @foreach ($errors->get('peserta_ids') as $message)<p>{{ $message }}</p>@endforeach
                                </x-ui.alert>
                            @endif
                            @if ($assignOptions->isEmpty())
                                <x-ui.empty-state title="Belum ada jadwal aktif" description="Buat jadwal seminar terlebih dahulu." icon="heroicon-o-calendar-days">
                                    @if ($canCreateSchedule)
                                        <x-slot:actions>
                                            <x-ui.button size="sm" icon="heroicon-o-plus" :href="route('magang.seminar.jadwal.create')" wire:navigate>Jadwal Seminar</x-ui.button>
                                        </x-slot:actions>
                                    @endif
                                </x-ui.empty-state>
                            @else
                                <x-ui.select label="Jadwal Seminar" wire:model="assignTargetId" required :error="$errors->first('assignTargetId')">
                                    <option value="">Pilih jadwal seminar</option>
                                    @foreach ($assignOptions as $option)
                                        <option value="{{ $option->id }}">{{ $option->code }} · {{ $option->date->translatedFormat('d M Y') }} {{ $option->startTime() }}–{{ $option->endTime() }} · {{ $option->location }} ({{ $option->status->label() }}, {{ $option->peserta_count }} peserta)</option>
                                    @endforeach
                                </x-ui.select>
                            @endif
                        </div>
                        <div class="flex justify-end gap-2 border-t border-border/80 px-5 py-4 dark:border-slate-800">
                            <x-ui.button variant="ghost" wire:click="closeAssign">Batal</x-ui.button>
                            <x-ui.button icon="heroicon-o-calendar-days" wire:click="assign" wireTarget="assign" :disabled="$assignOptions->isEmpty()">Tambahkan ke Jadwal</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
