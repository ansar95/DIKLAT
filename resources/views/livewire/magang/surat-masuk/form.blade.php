<div
    x-data
    x-init="
        @if ($focusKey)
            setTimeout(() => document.getElementById('peserta-{{ $focusKey }}')?.scrollIntoView({ behavior: 'smooth', block: 'start' }), 300);
        @endif
    "
    @magang-participant-added.window="setTimeout(() => document.getElementById('peserta-' + $event.detail.key)?.scrollIntoView({ behavior: 'smooth', block: 'start' }), 150)"
>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="array_filter([
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Surat Masuk Magang', 'url' => route('magang.surat-masuk.index')],
            $suratId ? ['label' => $letter_number ?: 'Detail', 'url' => route('magang.surat-masuk.show', $suratId)] : null,
            ['label' => $suratId ? 'Ubah' : 'Tambah'],
        ])"
    >
        <x-slot:actions>
            <x-ui.button
                variant="outline"
                icon="heroicon-o-arrow-left"
                :href="$suratId ? route('magang.surat-masuk.show', $suratId) : route('magang.surat-masuk.index')"
                wire:navigate
            >
                Kembali
            </x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <form wire:submit="save" novalidate class="space-y-6">
        {{-- Informasi Surat --}}
        <x-ui.card title="Informasi Surat Masuk" subtitle="Data surat dari institusi/kampus pengirim.">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <x-ui.input
                    id="letter_number"
                    label="Nomor Surat"
                    required
                    placeholder="Contoh: 123/UN4/KM/IX/2026"
                    wire:model.blur="letter_number"
                    :error="$errors->first('letter_number')"
                />
                <x-ui.input
                    id="letter_date"
                    type="date"
                    label="Tanggal Surat"
                    required
                    max="{{ today()->toDateString() }}"
                    wire:model.blur="letter_date"
                    :error="$errors->first('letter_date')"
                />
                <x-ui.input
                    id="received_date"
                    type="date"
                    label="Tanggal Diterima"
                    required
                    max="{{ today()->toDateString() }}"
                    wire:model.blur="received_date"
                    :error="$errors->first('received_date')"
                />
                <x-ui.select
                    name="campus_id"
                    label="Institusi / Kampus"
                    required
                    wire:model.live="campus_id"
                    :error="$errors->first('campus_id')"
                    hint="Program studi peserta mengikuti institusi yang dipilih."
                >
                    <option value="">Pilih institusi</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}">{{ $campus->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input
                    id="subject"
                    label="Perihal"
                    required
                    class="md:col-span-2"
                    placeholder="Contoh: Permohonan Praktik Kerja Lapangan"
                    wire:model.blur="subject"
                    :error="$errors->first('subject')"
                />
            </div>

            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                <div>
                    <x-ui.file-upload
                        label="Upload Surat Masuk"
                        :required="! $existingFileName"
                        accept="{{ collect($letterMimes)->map(fn ($m) => '.'.$m)->implode(',') }}"
                        :max-size-mb="round($maxKb / 1024, 1)"
                        wire:model="letter_file"
                        :error="$errors->first('letter_file')"
                        :hint="$existingFileName ? 'Kosongkan jika tidak ingin mengganti file.' : null"
                    />
                    <div wire:loading wire:target="letter_file" class="mt-2 text-xs text-text-secondary">Mengunggah file...</div>

                    @if ($existingFileName && ! $letter_file)
                        <a
                            href="{{ route('magang.surat-masuk.file', $suratId) }}"
                            target="_blank"
                            class="mt-3 flex items-center gap-3 rounded-[var(--radius-lg)] border border-border bg-slate-50 p-3 text-sm hover:border-primary/40 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <x-heroicon-o-paper-clip class="h-4 w-4 text-primary" />
                            <span class="min-w-0 flex-1 truncate">File saat ini: <span class="font-medium">{{ $existingFileName }}</span></span>
                            <x-heroicon-o-arrow-top-right-on-square class="h-4 w-4 text-text-secondary" />
                        </a>
                    @endif
                </div>
                <x-ui.textarea
                    name="notes"
                    label="Catatan"
                    rows="5"
                    placeholder="Catatan internal (opsional)"
                    wire:model.blur="notes"
                    :error="$errors->first('notes')"
                />
            </div>
        </x-ui.card>

        {{-- Peserta --}}
        <div>
            <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-text-primary dark:text-white">Peserta Magang</h2>
                    <p class="text-sm text-text-secondary">
                        {{ count($participants) }} peserta. Nomor registrasi dibuat otomatis saat disimpan.
                    </p>
                </div>
                <x-ui.button variant="secondary" size="sm" icon="heroicon-o-plus" wire:click="addParticipant" wireTarget="addParticipant">
                    Tambah Peserta
                </x-ui.button>
            </div>

            @error('participants')
                <x-ui.alert type="danger" class="mb-3">{{ $message }}</x-ui.alert>
            @enderror

            @if ($campus_id === '')
                <x-ui.alert type="info" class="mb-3">Pilih institusi/kampus terlebih dahulu agar daftar program studi tersedia.</x-ui.alert>
            @endif

            <div class="space-y-4">
                @foreach ($participants as $index => $participant)
                    @php
                        $key = $participant['key'];
                        $field = fn (string $name) => "participants.{$index}.{$name}";
                        $hasError = collect($errors->keys())->contains(fn ($k) => str_starts_with($k, "participants.{$index}.") || str_starts_with($k, "documents.{$key}."));
                        $majors = $majorsByProgram->get($participant['study_program_id'] ?? '', collect());
                    @endphp

                    <div
                        id="peserta-{{ $key }}"
                        wire:key="participant-{{ $key }}"
                        x-data="{ open: true }"
                        class="ds-card scroll-mt-24 overflow-hidden {{ $hasError ? 'ring-2 ring-danger/30' : '' }}"
                    >
                        <div class="flex items-center gap-3 border-b border-border/80 px-5 py-3 dark:border-slate-800">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-sm font-semibold text-primary">
                                {{ $index + 1 }}
                            </span>
                            <button type="button" class="min-w-0 flex-1 text-left" @click="open = !open">
                                <p class="truncate text-sm font-semibold text-text-primary dark:text-white">
                                    {{ filled($participant['full_name']) ? $participant['full_name'] : 'Peserta '.($index + 1) }}
                                </p>
                                <p class="text-xs text-text-secondary">
                                    @if ($participant['registration_number'])
                                        {{ $participant['registration_number'] }} · {{ $participant['status_label'] }}
                                    @else
                                        Peserta baru
                                    @endif
                                </p>
                            </button>
                            @if ($hasError)
                                <x-ui.badge variant="danger" size="sm">Perlu diperbaiki</x-ui.badge>
                            @endif
                            @if ($participant['status_label'] ?? null)
                                <x-ui.badge :variant="$participant['status_color'] ?? 'gray'" size="sm">{{ $participant['status_label'] }}</x-ui.badge>
                            @endif
                            @unless ($participant['locked'] ?? false)
                                <x-ui.icon-button
                                    icon="heroicon-o-trash"
                                    label="Hapus peserta"
                                    variant="ghost"
                                    size="sm"
                                    wire:click="removeParticipant({{ $index }})"
                                    wire:confirm="{{ $participant['id'] ? 'Hapus peserta '.$participant['full_name'].' dari surat ini? Data peserta akan dihapus saat surat disimpan.' : 'Hapus baris peserta ini?' }}"
                                />
                            @endunless
                            <button type="button" class="rounded-md p-1 text-text-secondary hover:bg-slate-100 dark:hover:bg-slate-800" @click="open = !open" :aria-expanded="open">
                                <x-heroicon-o-chevron-down class="h-4 w-4 transition" x-bind:class="open ? 'rotate-180' : ''" />
                            </button>
                        </div>

                        <div x-show="open" x-collapse class="space-y-5 px-5 py-4">
                            @if ($participant['locked'] ?? false)
                                <x-ui.alert type="info">
                                    Peserta sudah diproses verifikasi ({{ $participant['status_label'] }}). Data dan dokumen tidak dapat diubah dari form ini.
                                    @if (($participant['revision'] ?? false) && $participant['id'])
                                        <a href="{{ route('magang.peserta.revision', $participant['id']) }}" class="font-semibold text-primary hover:underline" wire:navigate>Input perbaikan pendaftaran</a>
                                    @endif
                                </x-ui.alert>
                            @elseif ($participant['data_locked'] ?? false)
                                <x-ui.alert type="info">Data peserta sudah diverifikasi sesuai dan dikunci. Dokumen yang belum disetujui masih dapat diganti.</x-ui.alert>
                            @endif

                            <fieldset @disabled($participant['data_locked'] ?? false) class="space-y-5 disabled:opacity-70">
                            <div>
                                <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-text-secondary">Data Pribadi</p>
                                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                    <x-ui.input id="p-{{ $key }}-full_name" label="Nama Lengkap" required class="xl:col-span-2" wire:model.blur="participants.{{ $index }}.full_name" :error="$errors->first($field('full_name'))" />
                                    <x-ui.input id="p-{{ $key }}-nim" label="NIM" hint="Opsional" wire:model.blur="participants.{{ $index }}.nim" :error="$errors->first($field('nim'))" />
                                    <x-ui.input id="p-{{ $key }}-birth_place" label="Tempat Lahir" wire:model.blur="participants.{{ $index }}.birth_place" :error="$errors->first($field('birth_place'))" />
                                    <x-ui.input id="p-{{ $key }}-birth_date" type="date" label="Tanggal Lahir" max="{{ today()->subDay()->toDateString() }}" wire:model.blur="participants.{{ $index }}.birth_date" :error="$errors->first($field('birth_date'))" />
                                    <x-ui.select name="p-{{ $key }}-gender" label="Jenis Kelamin" required wire:model="participants.{{ $index }}.gender" :error="$errors->first($field('gender'))">
                                        <option value="">Pilih jenis kelamin</option>
                                        @foreach ($genders as $gender)
                                            <option value="{{ $gender->value }}">{{ $gender->label() }}</option>
                                        @endforeach
                                    </x-ui.select>
                                </div>
                            </div>

                            <div>
                                <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-text-secondary">Pendidikan</p>
                                <div class="grid gap-4 md:grid-cols-3">
                                    <x-ui.select name="p-{{ $key }}-education_level_id" label="Jenjang Pendidikan" required wire:model="participants.{{ $index }}.education_level_id" :error="$errors->first($field('education_level_id'))">
                                        <option value="">Pilih jenjang</option>
                                        @foreach ($educationLevels as $level)
                                            <option value="{{ $level->id }}">{{ $level->name }}</option>
                                        @endforeach
                                    </x-ui.select>
                                    <x-ui.select name="p-{{ $key }}-study_program_id" label="Program Studi" required :disabled="$campus_id === ''" wire:model.live="participants.{{ $index }}.study_program_id" :error="$errors->first($field('study_program_id'))">
                                        <option value="">{{ $campus_id === '' ? 'Pilih institusi dahulu' : 'Pilih program studi' }}</option>
                                        @foreach ($studyPrograms as $program)
                                            <option value="{{ $program->id }}">{{ $program->name }}</option>
                                        @endforeach
                                    </x-ui.select>
                                    <x-ui.select name="p-{{ $key }}-major_id" label="Jurusan" :disabled="blank($participant['study_program_id'])" wire:model="participants.{{ $index }}.major_id" :error="$errors->first($field('major_id'))" :hint="filled($participant['study_program_id']) && $majors->isEmpty() ? 'Tidak ada jurusan untuk program studi ini.' : null">
                                        <option value="">{{ blank($participant['study_program_id']) ? 'Pilih program studi dahulu' : 'Pilih jurusan (opsional)' }}</option>
                                        @foreach ($majors as $major)
                                            <option value="{{ $major->id }}">{{ $major->name }}</option>
                                        @endforeach
                                    </x-ui.select>
                                </div>
                            </div>

                            <div>
                                <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-text-secondary">Kontak</p>
                                <div class="grid gap-4 md:grid-cols-2">
                                    <x-ui.input id="p-{{ $key }}-phone" type="tel" label="Nomor HP" placeholder="081234567890" wire:model.blur="participants.{{ $index }}.phone" :error="$errors->first($field('phone'))" />
                                    <x-ui.input id="p-{{ $key }}-email" type="email" label="Email" placeholder="nama@email.com" wire:model.blur="participants.{{ $index }}.email" :error="$errors->first($field('email'))" />
                                    <x-ui.textarea name="p-{{ $key }}-address" label="Alamat" rows="2" class="md:col-span-2" wire:model.blur="participants.{{ $index }}.address" :error="$errors->first($field('address'))" />
                                </div>
                            </div>
                            </fieldset>

                            <div>
                                <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-text-secondary">Dokumen Persyaratan</p>
                                @if ($requirements->isEmpty())
                                    <x-ui.alert type="warning">Belum ada persyaratan dokumen Magang yang aktif di Master Persyaratan.</x-ui.alert>
                                @else
                                    <div class="grid gap-4 lg:grid-cols-2">
                                        @foreach ($requirements as $requirement)
                                            @php
                                                $existingDoc = $existingDocuments[$key][$requirement->id] ?? null;
                                                $pending = $documents[$key][$requirement->id] ?? null;
                                                $docError = $errors->first("documents.{$key}.{$requirement->id}");
                                                $docMimes = collect(explode(',', (string) $requirement->allowed_mimes))->map(fn ($m) => trim($m))->filter();
                                            @endphp
                                            <div class="rounded-[var(--radius-lg)] border {{ $docError ? 'border-danger/50' : 'border-border' }} p-4 dark:border-slate-800" wire:key="doc-{{ $key }}-{{ $requirement->id }}">
                                                <div class="mb-3 flex items-start justify-between gap-3">
                                                    <div>
                                                        <p class="text-sm font-medium text-text-primary dark:text-white">
                                                            {{ $requirement->name }}
                                                            @if ($requirement->is_required)
                                                                <span class="text-danger">*</span>
                                                            @endif
                                                        </p>
                                                        <p class="text-xs text-text-secondary">
                                                            {{ $docMimes->map(fn ($m) => strtoupper($m))->implode(', ') ?: 'Semua format' }}
                                                            @if ($requirement->max_size_kb)
                                                                · Maks. {{ number_format($requirement->max_size_kb) }} KB
                                                            @endif
                                                        </p>
                                                    </div>
                                                    @if ($pending)
                                                        <x-ui.badge variant="success" size="sm">Sudah Diupload</x-ui.badge>
                                                    @elseif ($existingDoc)
                                                        <x-ui.badge :variant="$existingDoc['status_color'] ?? 'success'" size="sm">{{ $existingDoc['status_label'] ?? 'Sudah Diupload' }}</x-ui.badge>
                                                    @else
                                                        <x-ui.badge variant="gray" size="sm">Belum Diupload</x-ui.badge>
                                                    @endif
                                                </div>

                                                @if ($existingDoc && ! $pending)
                                                    <a href="{{ route('magang.peserta.dokumen', $existingDoc['id']) }}" target="_blank" class="mb-3 flex items-center gap-2 text-sm text-primary hover:underline">
                                                        <x-heroicon-o-paper-clip class="h-4 w-4" />
                                                        <span class="truncate">{{ $existingDoc['name'] }}</span>
                                                        <span class="text-xs text-text-secondary">(v{{ $existingDoc['version'] }})</span>
                                                    </a>
                                                @endif

                                                @if ($pending)
                                                    <div class="flex items-center gap-3 rounded-[var(--radius-md)] bg-slate-50 p-3 text-sm dark:bg-slate-900">
                                                        <x-heroicon-o-document-check class="h-4 w-4 text-success" />
                                                        <span class="min-w-0 flex-1 truncate">{{ $pending->getClientOriginalName() }}</span>
                                                        <button type="button" class="text-xs font-medium text-danger hover:underline" wire:click="clearDocument('{{ $key }}', '{{ $requirement->id }}')">Batal</button>
                                                    </div>
                                                @elseif ($existingDoc && ($existingDoc['replaceable'] ?? true) === false)
                                                    <p class="text-xs text-text-secondary">Dokumen sudah diverifikasi dan tidak dapat diganti.</p>
                                                @elseif ($participant['locked'] ?? false)
                                                    <p class="text-xs text-text-secondary">Unggah melalui halaman perbaikan pendaftaran.</p>
                                                @else
                                                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-[var(--radius-md)] border border-dashed border-border px-3 py-3 text-sm text-text-secondary transition hover:border-primary/40 hover:bg-primary/5 dark:border-slate-700">
                                                        <x-heroicon-o-cloud-arrow-up class="h-4 w-4 text-primary" />
                                                        <span wire:loading.remove wire:target="documents.{{ $key }}.{{ $requirement->id }}">{{ $existingDoc ? 'Ganti file (versi baru)' : 'Pilih file' }}</span>
                                                        <span wire:loading wire:target="documents.{{ $key }}.{{ $requirement->id }}">Mengunggah...</span>
                                                        <input
                                                            type="file"
                                                            class="sr-only"
                                                            accept="{{ $docMimes->map(fn ($m) => '.'.$m)->implode(',') }}"
                                                            wire:model="documents.{{ $key }}.{{ $requirement->id }}"
                                                        />
                                                    </label>
                                                @endif

                                                @if ($docError)
                                                    <p class="ds-error">{{ $docError }}</p>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <button
                type="button"
                wire:click="addParticipant"
                class="mt-4 flex w-full items-center justify-center gap-2 rounded-[var(--radius-lg)] border-2 border-dashed border-border py-4 text-sm font-medium text-text-secondary transition hover:border-primary/40 hover:bg-primary/5 hover:text-primary dark:border-slate-700"
            >
                <x-heroicon-o-plus class="h-4 w-4" />
                Tambah Peserta
            </button>
        </div>

        <div class="sticky bottom-0 z-10 -mx-4 flex items-center justify-end gap-2 border-t border-border bg-white/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-[var(--radius-lg)] sm:border dark:border-slate-800 dark:bg-slate-900/95">
            <x-ui.button
                variant="ghost"
                :href="$suratId ? route('magang.surat-masuk.show', $suratId) : route('magang.surat-masuk.index')"
                wire:navigate
            >
                Batal
            </x-ui.button>
            <x-ui.button type="submit" icon="heroicon-o-check" wireTarget="save">
                {{ $suratId ? 'Simpan Perubahan' : 'Simpan Surat Masuk' }}
            </x-ui.button>
        </div>
    </form>
</div>
