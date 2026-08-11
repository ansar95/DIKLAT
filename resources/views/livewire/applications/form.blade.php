<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pengajuan', 'url' => route('applications.index')],
            ['label' => $applicationId ? 'Ubah Draft' : 'Tambah'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('applications.index')">Kembali</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.card class="mb-6">
        <x-ui.wizard-step :steps="$steps" :current="$wizardStep" />
    </x-ui.card>

    <x-ui.card>
        <div class="ds-stack-lg">
            @if ($step === 1 && ! $skipApplicantStep)
                <div>
                    <h3 class="text-base font-semibold text-text-primary">Pilih Pemohon</h3>
                    <p class="mt-1 text-sm text-text-secondary">Pilih pemohon yang sudah terdaftar untuk pengajuan ini.</p>
                </div>
                <x-ui.select label="Pemohon" wire:model.live="applicant_id" required :error="$errors->first('applicant_id')">
                    <option value="">Pilih pemohon</option>
                    @foreach ($applicants as $applicant)
                        <option value="{{ $applicant->id }}">{{ $applicant->full_name }} — {{ $applicant->email }}</option>
                    @endforeach
                </x-ui.select>
                @if ($applicants->isEmpty())
                    <x-ui.alert type="warning" title="Belum ada pemohon">
                        Tambahkan pemohon terlebih dahulu pada menu Pemohon.
                    </x-ui.alert>
                @endif
            @endif

            @if ($step === 2)
                <div>
                    <h3 class="text-base font-semibold text-text-primary">Pilih Jenis Layanan</h3>
                    <p class="mt-1 text-sm text-text-secondary">Form berikutnya menyesuaikan layanan yang dipilih.</p>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($services as $service)
                        <label @class([
                            'cursor-pointer rounded-[var(--radius-lg)] border p-5 transition',
                            'border-primary bg-primary/5 shadow-soft' => $service_id === $service->id,
                            'border-border hover:border-primary/40' => $service_id !== $service->id,
                        ])>
                            <input type="radio" class="sr-only" wire:model.live="service_id" value="{{ $service->id }}">
                            <p class="text-sm font-semibold text-text-primary">{{ $service->name }}</p>
                            <p class="mt-1 text-xs text-text-secondary">{{ $service->description }}</p>
                            <p class="mt-3 text-xs font-medium text-primary">Kode: {{ $service->code }}</p>
                        </label>
                    @endforeach
                </div>
                @error('service_id') <p class="ds-error">{{ $message }}</p> @enderror
                @error('type') <p class="ds-error">{{ $message }}</p> @enderror
            @endif

            @if ($step === 3)
                @if ($type === 'research_permit')
                    <div>
                        <h3 class="text-base font-semibold text-text-primary">Data Pengajuan Penelitian</h3>
                        <p class="mt-1 text-sm text-text-secondary">Lengkapi informasi inti penelitian.</p>
                    </div>
                    <div class="space-y-4">
                        <x-ui.input label="Judul Penelitian" wire:model="application_title" required :error="$errors->first('application_title')" />
                        <div class="ds-grid-2">
                            <x-ui.select label="Jenis Pengambilan Data" wire:model.live="collection_type" required :error="$errors->first('collection_type')">
                                <option value="">Pilih jenis</option>
                                @foreach ($collectionTypes as $collectionType)
                                    <option value="{{ $collectionType->value }}">{{ $collectionType->label() }}</option>
                                @endforeach
                            </x-ui.select>
                            @if ($collection_type === 'lainnya')
                                <x-ui.input
                                    label="Sebutkan Jenis Lainnya"
                                    wire:model="collection_type_other"
                                    required
                                    :error="$errors->first('collection_type_other')"
                                />
                            @endif
                        </div>
                        <x-ui.textarea label="Latar Belakang Singkat" wire:model="background" required :rows="4" :error="$errors->first('background')" />
                        <x-ui.input label="Ketua Peneliti" wire:model="lead_researcher_name" required :error="$errors->first('lead_researcher_name')" />
                        <div class="ds-grid-2">
                            <x-ui.date-picker label="Tanggal Mulai Penelitian" wire:model="start_date" required :error="$errors->first('start_date')" />
                            <x-ui.date-picker label="Tanggal Selesai Penelitian" wire:model="end_date" required :error="$errors->first('end_date')" />
                        </div>
                        <p class="text-xs text-text-secondary">Lama penelitian dihitung dari tanggal mulai hingga tanggal selesai.</p>
                    </div>
                @elseif ($type === 'data_collection_permit')
                    <div>
                        <h3 class="text-base font-semibold text-text-primary">Data Pengajuan Pengambilan Data</h3>
                        <p class="mt-1 text-sm text-text-secondary">Lengkapi informasi pengambilan data.</p>
                    </div>
                    <div class="ds-grid-2">
                        <x-ui.textarea label="Tujuan Pengambilan Data" wire:model.live="purpose" required :rows="3" :error="$errors->first('purpose')" class="md:col-span-2" />
                        <x-ui.input label="Judul Ringkas (opsional)" wire:model="application_title" :error="$errors->first('application_title')" />
                        <x-ui.select label="Jenis Pengambilan Data" wire:model.live="collection_type" required :error="$errors->first('collection_type')">
                            <option value="">Pilih jenis</option>
                            @foreach ($collectionTypes as $collectionType)
                                <option value="{{ $collectionType->value }}">{{ $collectionType->label() }}</option>
                            @endforeach
                        </x-ui.select>
                        @if ($collection_type === 'lainnya')
                            <x-ui.input
                                label="Sebutkan Jenis Lainnya"
                                wire:model="collection_type_other"
                                required
                                :error="$errors->first('collection_type_other')"
                            />
                        @endif
                        <div>
                            <p class="ds-label">Individu atau Kelompok <span class="text-danger">*</span></p>
                            <div class="mt-2 flex flex-wrap gap-4">
                                @foreach ($participantModes as $mode)
                                    <x-ui.radio
                                        :label="$mode->label()"
                                        name="participant_mode"
                                        :value="$mode->value"
                                        wire:model.live="participant_mode"
                                    />
                                @endforeach
                            </div>
                            @error('participant_mode') <p class="ds-error">{{ $message }}</p> @enderror
                        </div>
                        <x-ui.input label="Jumlah Anggota" type="number" min="1" wire:model="member_count" required :error="$errors->first('member_count')" />
                        <x-ui.input label="Lokasi Pengambilan Data" wire:model="location" required :error="$errors->first('location')" />
                        <x-ui.date-picker label="Tanggal Mulai" wire:model="start_date" required :error="$errors->first('start_date')" />
                        <x-ui.date-picker label="Tanggal Selesai" wire:model="end_date" required :error="$errors->first('end_date')" />
                        <x-ui.textarea label="Keterangan" wire:model="notes" :rows="3" :error="$errors->first('notes')" class="md:col-span-2" />
                    </div>

                    @if ($participant_mode === 'group')
                        <div class="mt-2 space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-sm font-semibold">Anggota Kelompok</h4>
                                <x-ui.button type="button" size="sm" variant="outline" icon="heroicon-o-plus" wire:click="addMember">Tambah Anggota</x-ui.button>
                            </div>
                            @forelse ($members as $index => $member)
                                <div class="rounded-[var(--radius-lg)] border border-border p-4" wire:key="member-{{ $index }}">
                                    <div class="mb-3 flex items-center justify-between">
                                        <p class="text-sm font-medium">Anggota {{ $index + 1 }}</p>
                                        <x-ui.button type="button" size="sm" variant="ghost" wire:click="removeMember({{ $index }})">Hapus</x-ui.button>
                                    </div>
                                    <div class="ds-grid-2">
                                        <x-ui.input label="Nama" wire:model="members.{{ $index }}.name" required :error="$errors->first('members.'.$index.'.name')" />
                                        <x-ui.input label="NIM" wire:model="members.{{ $index }}.nim" />
                                        <x-ui.select label="Program Studi" wire:model="members.{{ $index }}.study_program_id">
                                            <option value="">Pilih prodi</option>
                                            @foreach ($studyPrograms as $program)
                                                <option value="{{ $program->id }}">{{ $program->name }}</option>
                                            @endforeach
                                        </x-ui.select>
                                        <x-ui.select label="Jurusan" wire:model="members.{{ $index }}.major_id">
                                            <option value="">Pilih jurusan</option>
                                            @foreach ($majors as $major)
                                                <option value="{{ $major->id }}">{{ $major->name }}</option>
                                            @endforeach
                                        </x-ui.select>
                                        <x-ui.input label="Email" type="email" wire:model="members.{{ $index }}.email" />
                                        <x-ui.input label="Nomor HP" wire:model="members.{{ $index }}.phone" />
                                    </div>
                                </div>
                            @empty
                                <x-ui.empty-state title="Belum ada anggota" description="Tambahkan anggota kelompok." icon="heroicon-o-users" />
                            @endforelse
                            @error('members') <p class="ds-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                @else
                    <x-ui.alert type="warning" title="Jenis layanan belum dipilih">
                        Kembali ke langkah sebelumnya untuk memilih jenis layanan.
                    </x-ui.alert>
                @endif

                @if (in_array($type, ['research_permit', 'data_collection_permit'], true))
                    <div class="mt-4">
                        <p class="ds-label">Unit / Instalasi Tujuan <span class="text-danger">*</span></p>
                        <p class="mb-3 text-xs text-text-secondary">Dapat memilih lebih dari satu unit (ceklis).</p>
                        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                            @foreach ($hospitalUnits as $unit)
                                <label class="flex cursor-pointer items-start gap-3 rounded-[var(--radius-lg)] border border-border p-3 hover:border-primary/40">
                                    <input
                                        type="checkbox"
                                        class="ds-focus mt-0.5 h-4 w-4 rounded border-border text-primary"
                                        value="{{ $unit->id }}"
                                        wire:model="hospital_unit_ids"
                                    >
                                    <span>
                                        <span class="block text-sm font-medium">{{ $unit->name }}</span>
                                        <span class="block text-xs text-text-secondary">{{ $unit->code }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('hospital_unit_ids') <p class="ds-error">{{ $message }}</p> @enderror
                    </div>
                @endif
            @endif

            @if ($step === 4)
                <div>
                    <h3 class="text-base font-semibold text-text-primary">Upload Persyaratan</h3>
                    <p class="mt-1 text-sm text-text-secondary">Persyaratan diambil dari Master Persyaratan layanan terpilih.</p>
                </div>

                @forelse ($requirements as $requirement)
                    @php
                        $mimes = collect(explode(',', $requirement->allowed_mimes))->map(fn ($m) => trim($m))->filter();
                        $accept = $mimes->map(fn ($m) => '.'.$m)->implode(',');
                        $existing = $existingDocuments[$requirement->id] ?? null;
                    @endphp
                    <div class="rounded-[var(--radius-lg)] border border-border p-4" wire:key="req-{{ $requirement->id }}">
                        <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold">{{ $requirement->name }}</p>
                                <p class="text-xs text-text-secondary">
                                    Format: {{ $mimes->implode(', ') }} · Maks. {{ number_format($requirement->max_size_kb / 1024, 1) }} MB
                                </p>
                                @if ($requirement->notes)
                                    <p class="mt-1 text-xs text-text-secondary">{{ $requirement->notes }}</p>
                                @endif
                            </div>
                            <x-ui.badge :variant="$requirement->is_required ? 'danger' : 'gray'">
                                {{ $requirement->is_required ? 'Wajib' : 'Opsional' }}
                            </x-ui.badge>
                        </div>

                        @if ($existing && empty($uploads[$requirement->id]))
                            <div class="mb-3 flex items-center justify-between rounded-[var(--radius-md)] bg-slate-50 p-3 dark:bg-slate-900">
                                <div>
                                    <p class="text-sm font-medium">{{ $existing['name'] }}</p>
                                    @if (! empty($existing['document_number']))
                                        <p class="text-xs text-text-secondary">No. dokumen: {{ $existing['document_number'] }}</p>
                                    @endif
                                    <a href="{{ $existing['url'] }}" target="_blank" class="text-xs text-primary hover:underline">Preview / unduh</a>
                                </div>
                                <x-ui.badge variant="success">Terunggah</x-ui.badge>
                            </div>
                        @endif

                        <div class="grid gap-3 md:grid-cols-2">
                            <x-ui.input
                                label="Nomor Surat / Nomor Dokumen"
                                wire:model="documentNumbers.{{ $requirement->id }}"
                                placeholder="Contoh: 123/UN/2026"
                                :required="$requirement->is_required || $existing || ! empty($uploads[$requirement->id])"
                                :error="$errors->first('documentNumbers.'.$requirement->id)"
                            />
                            <div>
                                <x-ui.file-upload
                                    :label="$existing ? 'Ganti file' : 'Unggah file'"
                                    wire:model="uploads.{{ $requirement->id }}"
                                    :accept="$accept"
                                    :max-size-mb="max(1, (int) ceil($requirement->max_size_kb / 1024))"
                                    :required="$requirement->is_required && ! $existing"
                                    :error="$errors->first('uploads.'.$requirement->id)"
                                />
                            </div>
                        </div>

                        @if (! empty($uploads[$requirement->id]))
                            <div class="mt-2 flex items-center justify-between text-sm">
                                <span class="text-text-secondary">File baru siap diunggah.</span>
                                <x-ui.button type="button" size="sm" variant="ghost" wire:click="clearUpload('{{ $requirement->id }}')">Hapus pilihan</x-ui.button>
                            </div>
                        @endif
                    </div>
                @empty
                    <x-ui.empty-state
                        title="Belum ada persyaratan"
                        description="Atur persyaratan layanan pada Master Data terlebih dahulu."
                        icon="heroicon-o-folder"
                    />
                @endforelse
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-6">
                <div>
                    @if ($step > ($skipApplicantStep ? 2 : 1))
                        <x-ui.button type="button" variant="ghost" wire:click="previousStep">Sebelumnya</x-ui.button>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="button" variant="outline" wire:click="saveDraft" wire:loading.attr="disabled">
                        Simpan Draft
                    </x-ui.button>
                    @if ($step < 4)
                        <x-ui.button type="button" wire:click="nextStep">Lanjut</x-ui.button>
                    @else
                        <x-ui.button type="button" wire:click="submit" wire:loading.attr="disabled">
                            Kirim Pengajuan
                        </x-ui.button>
                    @endif
                </div>
            </div>
        </div>
    </x-ui.card>
</div>
