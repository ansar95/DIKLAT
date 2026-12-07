<div>
    <x-layout.page-header
        :title="$record->letter_number"
        :description="'Surat masuk dari '.($record->campus?->name ?? '-')"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Surat Masuk Magang', 'url' => route('magang.surat-masuk.index')],
            ['label' => $record->letter_number],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-left" :href="route('magang.surat-masuk.index')" wire:navigate>Kembali</x-ui.button>
            @can('update', $record)
                <x-ui.button variant="outline" icon="heroicon-o-pencil-square" :href="route('magang.surat-masuk.edit', $record)" wire:navigate>Edit Surat</x-ui.button>
                <x-ui.button icon="heroicon-o-user-plus" :href="route('magang.surat-masuk.edit', $record).'?tambah-peserta=1'" wire:navigate>Tambah Peserta</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-layout.page-header>

    @php
        $info = [
            ['label' => 'Nomor Surat', 'value' => $record->letter_number],
            ['label' => 'Tanggal Surat', 'value' => $record->letter_date?->translatedFormat('d F Y')],
            ['label' => 'Tanggal Diterima', 'value' => $record->received_date?->translatedFormat('d F Y')],
            ['label' => 'Institusi / Kampus', 'value' => $record->campus?->name],
            ['label' => 'Perihal', 'value' => $record->subject],
        ];
    @endphp

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-1">
        {{-- Card 1: Informasi Surat --}}
        <x-ui.card title="Informasi Surat" class="min-w-0">
            <dl class="space-y-3">
                @foreach ($info as $item)
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-text-secondary">{{ $item['label'] }}</dt>
                        <dd class="mt-0.5 text-sm text-text-primary dark:text-slate-100">{{ $item['value'] ?: '—' }}</dd>
                    </div>
                @endforeach
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-text-secondary">Status</dt>
                    <dd class="mt-1"><x-ui.badge :variant="$record->status?->color() ?? 'gray'">{{ $record->status?->label() }}</x-ui.badge></dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-text-secondary">File Surat</dt>
                    <dd class="mt-1">
                        @if ($record->file_path)
                            <a href="{{ route('magang.surat-masuk.file', $record) }}" target="_blank" class="flex items-center gap-3 rounded-[var(--radius-lg)] border border-border p-3 text-sm transition hover:border-primary/40 hover:bg-primary/5 dark:border-slate-800">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[var(--radius-md)] bg-primary/10 text-primary">
                                    <x-dynamic-component :component="$record->isImage() ? 'heroicon-o-photo' : 'heroicon-o-document-text'" class="h-4 w-4" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-medium">{{ $record->file_original_name }}</span>
                                    <span class="text-xs text-text-secondary">{{ $record->formattedFileSize() }}</span>
                                </span>
                                <x-heroicon-o-arrow-top-right-on-square class="h-4 w-4 text-text-secondary" />
                            </a>
                        @else
                            <span class="text-sm text-text-secondary">—</span>
                        @endif
                    </dd>
                </div>
                @if ($record->notes)
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-text-secondary">Catatan</dt>
                        <dd class="mt-0.5 whitespace-pre-line text-sm">{{ $record->notes }}</dd>
                    </div>
                @endif
                <div class="border-t border-border pt-3 text-xs text-text-secondary dark:border-slate-800">
                    Dicatat oleh {{ $record->creator?->name ?? 'Sistem' }} · {{ $record->created_at?->translatedFormat('d M Y H:i') }}
                    @if ($record->updater && $record->updated_at?->ne($record->created_at))
                        <br>Diperbarui oleh {{ $record->updater->name }} · {{ $record->updated_at->translatedFormat('d M Y H:i') }}
                    @endif
                </div>
            </dl>
        </x-ui.card>

        {{-- Akun portal per permohonan --}}
        <x-ui.card title="Akun Portal Permohonan" subtitle="Satu akun untuk institusi memantau peserta dan membayar tagihan.">
            @if ($record->portalUser)
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-secondary/10 text-secondary-700">
                        <x-heroicon-o-user-circle class="h-6 w-6" />
                    </span>
                    <div class="min-w-0 text-sm">
                        <p class="font-semibold">{{ $record->portalUser->name }}</p>
                        <p class="truncate text-text-secondary">{{ $record->portalUser->email }}</p>
                        <p class="text-xs text-text-secondary">Username: {{ $record->portalUser->username ?? '-' }}</p>
                        <x-ui.badge size="sm" :variant="$record->portalUser->is_active ? 'success' : 'gray'" class="mt-1">{{ $record->portalUser->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                    </div>
                </div>
                @can('managePortalAccount', $record)
                    <div class="mt-4 flex flex-wrap gap-2 border-t border-border pt-3 dark:border-slate-800">
                        <x-ui.button size="sm" variant="outline" icon="heroicon-o-key" wire:click="resendPortalAccess" wire:confirm="Buat password baru dan kirim ke email akun portal?" wireTarget="resendPortalAccess">Kirim Ulang Akses</x-ui.button>
                        <x-ui.button size="sm" variant="ghost" icon="heroicon-o-link-slash" wire:click="unlinkPortalAccount" wire:confirm="Lepas akun portal dari permohonan ini? Akun tidak dihapus." wireTarget="unlinkPortalAccount">Lepas Akun</x-ui.button>
                    </div>
                @endcan
            @else
                <p class="text-sm text-text-secondary">Belum ada akun portal. Buat akun agar institusi dapat melihat posisi peserta, invoice, dan mengunggah bukti pembayaran.</p>
                @can('managePortalAccount', $record)
                    <div class="mt-3">
                        <x-ui.button size="sm" icon="heroicon-o-user-plus" wire:click="openPortalForm">Buat / Hubungkan Akun</x-ui.button>
                    </div>
                @endcan
            @endif
        </x-ui.card>
        </div>

        <div class="min-w-0 space-y-6 xl:col-span-2">
            {{-- Card 2: Daftar Peserta --}}
            <x-ui.card title="Daftar Peserta" :subtitle="$record->peserta->count().' peserta terdaftar dari surat ini.'" :padding="false">
                @if ($record->peserta->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-2 border-b border-border px-4 py-3 text-sm dark:border-slate-800">
                        <span class="font-semibold">{{ $record->peserta->count() }} Peserta</span>
                        <span class="text-text-secondary">–</span>
                        @foreach ($record->pesertaStatusSummary() as $item)
                            <x-ui.badge size="sm" :variant="$item['status']->color()">{{ $item['count'] }} {{ $item['status']->shortLabel() }}</x-ui.badge>
                        @endforeach
                    </div>
                @endif
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-900">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">No</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nama</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">NIM</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Program Studi</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Jenjang</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Nomor HP</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-text-secondary">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($record->peserta as $peserta)
                                <tr class="border-t border-border dark:border-slate-800" wire:key="peserta-{{ $peserta->id }}">
                                    <td class="px-4 py-3 text-text-secondary">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('magang.peserta.show', $peserta) }}" class="font-medium text-primary hover:underline" wire:navigate>{{ $peserta->full_name }}</a>
                                        <p class="text-xs text-text-secondary">{{ $peserta->registration_number }}</p>
                                    </td>
                                    <td class="px-4 py-3">{{ $peserta->nim ?: '—' }}</td>
                                    <td class="px-4 py-3">{{ $peserta->studyProgram?->name ?? '—' }}</td>
                                    <td class="px-4 py-3">{{ $peserta->educationLevel?->name ?? '—' }}</td>
                                    <td class="px-4 py-3">{{ $peserta->phone ?: '—' }}</td>
                                    <td class="px-4 py-3"><x-ui.badge :variant="$peserta->status?->color() ?? 'gray'">{{ $peserta->status?->label() }}</x-ui.badge></td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex justify-end gap-1">
                                            <x-ui.icon-button icon="heroicon-o-eye" label="Lihat Peserta" variant="ghost" size="sm" :href="route('magang.peserta.show', $peserta)" wire:navigate title="Lihat Peserta" />
                                            @can('viewVerification', \App\Models\Magang\MagangPeserta::class)
                                                <x-ui.icon-button icon="heroicon-o-clipboard-document-check" label="Verifikasi" variant="ghost" size="sm" :href="route('magang.verifikasi.show', $peserta)" wire:navigate title="Verifikasi" />
                                            @endcan
                                            @can('update', $record)
                                                @unless ($peserta->isLockedForRegistrationEdit())
                                                    <x-ui.icon-button icon="heroicon-o-pencil-square" label="Edit Peserta" variant="ghost" size="sm" :href="route('magang.surat-masuk.edit', $record).'?peserta='.$peserta->id" wire:navigate title="Edit Peserta" />
                                                @endunless
                                            @endcan
                                            <x-ui.icon-button icon="heroicon-o-paper-clip" label="Lihat Dokumen" variant="ghost" size="sm" href="#dokumen-{{ $peserta->id }}" title="Lihat Dokumen" />
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8">
                                        <x-ui.empty-state title="Belum ada peserta" description="Tambahkan peserta magang untuk surat ini." icon="heroicon-o-users" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>

            {{-- Card 3: Dokumen per peserta --}}
            <x-ui.card title="Dokumen Peserta" subtitle="Status unggahan dokumen persyaratan setiap peserta.">
                @if ($record->peserta->isEmpty())
                    <p class="text-sm text-text-secondary">Belum ada peserta.</p>
                @else
                    <div class="space-y-4">
                        @foreach ($record->peserta as $peserta)
                            @php
                                $docs = $peserta->dokumenAktif->keyBy('service_requirement_id');
                                $requirementList = $requirements->concat(
                                    $peserta->dokumenAktif->pluck('persyaratan')->filter()->reject(fn ($r) => $requirements->contains('id', $r->id))
                                );
                            @endphp
                            <div id="dokumen-{{ $peserta->id }}" class="scroll-mt-24 rounded-[var(--radius-lg)] border border-border p-4 dark:border-slate-800">
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-semibold">{{ $peserta->full_name }}</p>
                                        <p class="text-xs text-text-secondary">{{ $peserta->registration_number }}</p>
                                    </div>
                                </div>
                                <ul class="divide-y divide-border dark:divide-slate-800">
                                    @forelse ($requirementList as $requirement)
                                        @php $doc = $docs->get($requirement->id); @endphp
                                        <li class="flex flex-wrap items-center gap-3 py-2.5">
                                            <x-heroicon-o-document-text class="h-4 w-4 text-text-secondary" />
                                            <div class="min-w-0 flex-1">
                                                <p class="text-sm">{{ $requirement->name }} @if ($requirement->is_required)<span class="text-danger">*</span>@endif</p>
                                                @if ($doc)
                                                    <p class="truncate text-xs text-text-secondary">{{ $doc->original_name }} · v{{ $doc->version }} · {{ $doc->uploaded_at?->translatedFormat('d M Y H:i') }}</p>
                                                @endif
                                            </div>
                                            @if ($doc)
                                                <x-ui.badge :variant="$doc->statusOrPending()->color()" size="sm">{{ $doc->statusOrPending()->label() }}</x-ui.badge>
                                                <x-ui.button variant="ghost" size="sm" icon="heroicon-o-eye" :href="route('magang.peserta.dokumen', $doc)" target="_blank">Lihat</x-ui.button>
                                            @else
                                                <x-ui.badge variant="gray" size="sm">Belum Diupload</x-ui.badge>
                                            @endif
                                        </li>
                                    @empty
                                        <li class="py-2.5 text-sm text-text-secondary">Belum ada persyaratan dokumen yang aktif.</li>
                                    @endforelse
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>
    </div>

    {{-- Drawer akun portal --}}
    <div x-data="{ open: @entangle('showPortalForm') }" x-cloak>
        <template x-teleport="body">
            <div x-show="open" class="fixed inset-0 z-[var(--ds-z-modal)] flex justify-end" role="dialog" aria-modal="true">
                <div class="ds-overlay" @click="$wire.closePortalForm()"></div>
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="translate-x-full"
                    class="relative z-10 flex h-full w-full max-w-md flex-col bg-white shadow-elevated dark:bg-slate-900"
                    @click.stop
                >
                    <div class="border-b border-border px-5 py-4 dark:border-slate-800">
                        <h2 class="text-lg font-semibold">Akun Portal Permohonan</h2>
                        <p class="text-sm text-text-secondary">{{ $record->letter_number }} · {{ $record->campus?->name ?? '-' }}</p>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        <x-ui.alert type="info" title="Satu akun per permohonan">
                            Bila email sudah terdaftar sebagai akun portal magang, akun tersebut langsung dihubungkan. Akun baru menerima username dan password melalui email.
                        </x-ui.alert>
                        <x-ui.input label="Nama Penanggung Jawab" wire:model="portalName" required :error="$errors->first('name')" placeholder="Koordinator magang institusi" />
                        <x-ui.input label="Email" type="email" wire:model="portalEmail" required :error="$errors->first('email')" />
                        <x-ui.input label="Nomor HP (opsional)" wire:model="portalPhone" :error="$errors->first('phone')" />
                    </div>
                    <div class="flex justify-end gap-2 border-t border-border px-5 py-4 dark:border-slate-800">
                        <x-ui.button variant="ghost" wire:click="closePortalForm">Batal</x-ui.button>
                        <x-ui.button icon="heroicon-o-check" wire:click="savePortalAccount" wireTarget="savePortalAccount">Simpan</x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
