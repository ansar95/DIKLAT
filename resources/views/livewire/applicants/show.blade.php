<div>
    <x-layout.page-header
        :title="$applicant->full_name"
        description="Detail data pribadi, pendidikan, dan riwayat aktivitas pemohon."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pemohon', 'url' => route('applicants.index')],
            ['label' => 'Detail'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-pencil-square" :href="route('applicants.edit', $applicant)">Ubah</x-ui.button>
            <x-ui.button variant="secondary" icon="heroicon-o-power" wire:click="toggleActive">
                {{ $applicant->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
            </x-ui.button>
            <x-ui.button variant="danger" icon="heroicon-o-trash" wire:click="confirmDelete">Hapus</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="ds-stack lg:col-span-1">
            <x-ui.card>
                <div class="flex flex-col items-center text-center">
                    @if ($applicant->photoUrl())
                        <img src="{{ $applicant->photoUrl() }}" alt="{{ $applicant->full_name }}" class="h-36 w-28 rounded-2xl object-cover shadow-soft">
                    @else
                        <x-ui.avatar :name="$applicant->full_name" size="xl" />
                    @endif
                    <h2 class="mt-4 text-lg font-semibold">{{ $applicant->full_name }}</h2>
                    <p class="text-sm text-text-secondary">{{ $applicant->email }}</p>
                    <div class="mt-3">
                        <x-ui.badge :variant="$applicant->is_active ? 'success' : 'gray'" soft>
                            {{ $applicant->is_active ? 'Aktif' : 'Tidak Aktif' }}
                        </x-ui.badge>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Kontak">
                <dl class="ds-stack-sm text-sm">
                    <div>
                        <dt class="ds-caption">Nomor HP</dt>
                        <dd class="font-medium">{{ $applicant->phone }}</dd>
                    </div>
                    <div>
                        <dt class="ds-caption">Email</dt>
                        <dd class="font-medium">{{ $applicant->email }}</dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>

        <div class="ds-stack lg:col-span-2">
            <x-ui.card title="Data Pribadi">
                <div class="ds-grid-2 text-sm">
                    <div>
                        <p class="ds-caption">Tempat, Tanggal Lahir</p>
                        <p class="font-medium">{{ $applicant->birth_place }}, {{ $applicant->birth_date?->format('d F Y') }}</p>
                    </div>
                    <div>
                        <p class="ds-caption">Jenis Kelamin</p>
                        <p class="font-medium">{{ $applicant->gender?->label() }}</p>
                    </div>
                    <div>
                        <p class="ds-caption">Alamat Domisili</p>
                        <p class="font-medium">{{ $applicant->domicile_address }}</p>
                    </div>
                    <div>
                        <p class="ds-caption">Alamat KTP</p>
                        <p class="font-medium">{{ $applicant->identity_address }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Data Pendidikan">
                <div class="ds-grid-2 text-sm">
                    <div>
                        <p class="ds-caption">Kampus</p>
                        <p class="font-medium">{{ $applicant->campus?->name }}</p>
                    </div>
                    <div>
                        <p class="ds-caption">Jenjang</p>
                        <p class="font-medium">{{ $applicant->educationLevel?->name }}</p>
                    </div>
                    <div>
                        <p class="ds-caption">Program Studi</p>
                        <p class="font-medium">{{ $applicant->studyProgram?->name }}</p>
                    </div>
                    <div>
                        <p class="ds-caption">Jurusan</p>
                        <p class="font-medium">{{ $applicant->major?->name }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Catatan Internal">
                <p class="text-sm text-text-secondary">
                    {{ $applicant->internal_notes ?: 'Belum ada catatan internal.' }}
                </p>
            </x-ui.card>

            <x-ui.card title="Timeline Aktivitas" subtitle="Riwayat perubahan data pemohon">
                @if ($applicant->activities->isNotEmpty())
                    <x-ui.timeline :items="$applicant->activities->map(fn ($activity) => [
                        'title' => $activity->title,
                        'description' => $activity->description,
                        'time' => $activity->occurred_at?->format('d/m/Y H:i'),
                        'status' => $activity->type?->value === 'created' ? 'completed' : ($activity->type?->value === 'deleted' ? 'pending' : 'current'),
                    ])->values()->all()" />
                @else
                    <x-ui.empty-state title="Belum ada aktivitas" description="Perubahan data akan tercatat di sini." icon="heroicon-o-clock" />
                @endif
            </x-ui.card>

            <div class="ds-grid-2">
                <x-ui.card title="Riwayat Login" subtitle="Persiapan modul autentikasi mandiri">
                    @if ($applicant->loginHistories->isNotEmpty())
                        <ul class="ds-stack-sm text-sm">
                            @foreach ($applicant->loginHistories as $login)
                                <li class="rounded-lg border border-border px-3 py-2 dark:border-slate-800">
                                    <p class="font-medium">{{ $login->logged_in_at?->format('d/m/Y H:i') }}</p>
                                    <p class="text-xs text-text-secondary">{{ $login->ip_address }} · {{ $login->status }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <x-ui.empty-state title="Belum ada riwayat login" description="Data login akan muncul setelah registrasi mandiri aktif." icon="heroicon-o-lock-closed" />
                    @endif
                </x-ui.card>

                <x-ui.card title="Riwayat Permohonan" subtitle="Pengajuan terkait pemohon ini">
                    @if ($applicant->applications->isNotEmpty())
                        <ul class="space-y-3">
                            @foreach ($applicant->applications as $application)
                                <li class="flex items-center justify-between gap-3 border-b border-border pb-3 last:border-0 last:pb-0">
                                    <div>
                                        <a href="{{ route('applications.show', $application) }}" class="text-sm font-semibold text-primary hover:underline" wire:navigate>
                                            {{ $application->displayNumber() }}
                                        </a>
                                        <p class="text-xs text-text-secondary">{{ $application->title }}</p>
                                        @if ($application->invoice)
                                            <a
                                                href="{{ route('applicant-portal.invoice', ['applicant' => $applicant->id, 'invoice' => $application->invoice->id]) }}"
                                                class="text-xs text-primary hover:underline"
                                                wire:navigate
                                            >
                                                Invoice {{ $application->invoice->invoice_number }} · {{ $application->invoice->formattedTotal() }}
                                            </a>
                                        @endif
                                    </div>
                                    <x-ui.badge :variant="$application->status?->color() ?? 'gray'">{{ $application->status?->label() }}</x-ui.badge>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <x-ui.empty-state title="Belum ada permohonan" description="Pemohon ini belum memiliki pengajuan." icon="heroicon-o-document-text" />
                    @endif
                </x-ui.card>
            </div>

            <x-ui.card title="Dokumen Terunggah">
                @if ($applicant->documents->isNotEmpty())
                    <div class="ds-stack">
                        @foreach ($applicant->documents as $document)
                            <x-ui.file-preview
                                :name="$document->name"
                                :size="$document->size_kb * 1024"
                                :type="$document->mime_type"
                                :url="$document->url()"
                            />
                        @endforeach
                    </div>
                @else
                    <x-ui.empty-state title="Belum ada dokumen" description="Dokumen pendukung dari pengajuan akan muncul di sini." icon="heroicon-o-folder" />
                @endif
            </x-ui.card>
        </div>
    </div>

    @include('livewire.master-data.partials.delete-modal', [
        'title' => 'Hapus Pemohon',
        'message' => 'Pemohon akan dihapus secara soft delete. Lanjutkan?',
    ])
</div>
