<div>
    @php
        $preview = fn (string $url, ?string $name, ?string $mime) => json_encode([
            'url' => $url,
            'name' => (string) $name,
            'kind' => $mime === 'application/pdf' ? 'pdf' : (str_starts_with((string) $mime, 'image/') ? 'image' : 'other'),
        ]);
        $documentStatuses = \App\Support\Enums\MagangDokumenStatus::class;
    @endphp

    <x-layout.page-header
        :title="'Perbaikan Pendaftaran: '.$record->full_name"
        :description="$record->registration_number.' · '.($record->suratMasuk?->campus?->name ?? '-')"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Peserta Magang', 'url' => route('magang.peserta.index')],
            ['label' => $record->registration_number, 'url' => route('magang.peserta.show', $record)],
            ['label' => 'Perbaikan'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" icon="heroicon-o-arrow-left" :href="route('magang.peserta.show', $record)" wire:navigate>Kembali</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    @if (! $isRevision)
        <x-ui.card>
            <x-ui.empty-state
                title="Tidak ada perbaikan yang diminta"
                :description="'Status pendaftaran saat ini: '.($record->status?->label() ?? '-').'.'"
                icon="heroicon-o-check-circle"
            >
                <x-slot:actions>
                    <x-ui.button size="sm" variant="outline" :href="route('magang.peserta.show', $record)" wire:navigate>Lihat Detail Peserta</x-ui.button>
                </x-slot:actions>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        <x-ui.alert type="warning" title="Data/Dokumen Anda memerlukan perbaikan." class="mb-6">
            <p>Bagian yang perlu diperbaiki:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($revisionItems as $item)
                    <li><strong>{{ $item['label'] }}</strong>@if (filled($item['notes'])): {{ $item['notes'] }}@endif</li>
                @endforeach
            </ul>
            @if (filled($record->verification_notes))
                <p class="mt-2 whitespace-pre-line">Catatan petugas: {{ $record->verification_notes }}</p>
            @endif
            <p class="mt-2">Hanya bagian yang ditandai yang dapat diubah. Dokumen yang sudah disetujui tidak perlu diunggah ulang.</p>
        </x-ui.alert>

        @error('revision')
            <x-ui.alert type="danger" class="mb-4">{{ $message }}</x-ui.alert>
        @enderror

        <form wire:submit="submit" novalidate class="space-y-6">
            <x-ui.card title="Data Peserta">
                <x-slot:actions>
                    <x-ui.badge :variant="$record->dataStatusOrPending()->color()">{{ $record->dataStatusOrPending()->label() }}</x-ui.badge>
                </x-slot:actions>

                @if ($editData)
                    @if (filled($record->data_notes))
                        <x-ui.alert type="warning" class="mb-4">Catatan petugas: {{ $record->data_notes }}</x-ui.alert>
                    @endif
                    @error('data')<p class="ds-error mb-3">{{ $message }}</p>@enderror
                    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        <x-ui.input id="rev-full_name" label="Nama Lengkap" required class="xl:col-span-2" wire:model.blur="form.full_name" :error="$errors->first('data.full_name')" />
                        <x-ui.input id="rev-nim" label="NIM" wire:model.blur="form.nim" :error="$errors->first('data.nim')" />
                        <x-ui.input id="rev-birth_place" label="Tempat Lahir" wire:model.blur="form.birth_place" :error="$errors->first('data.birth_place')" />
                        <x-ui.input id="rev-birth_date" type="date" label="Tanggal Lahir" max="{{ today()->subDay()->toDateString() }}" wire:model.blur="form.birth_date" :error="$errors->first('data.birth_date')" />
                        <x-ui.select name="rev-gender" label="Jenis Kelamin" required wire:model="form.gender" :error="$errors->first('data.gender')">
                            <option value="">Pilih jenis kelamin</option>
                            @foreach ($genders as $gender)
                                <option value="{{ $gender->value }}">{{ $gender->label() }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.select name="rev-education_level_id" label="Jenjang Pendidikan" required wire:model="form.education_level_id" :error="$errors->first('data.education_level_id')">
                            <option value="">Pilih jenjang</option>
                            @foreach ($educationLevels as $level)
                                <option value="{{ $level->id }}">{{ $level->name }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.select name="rev-study_program_id" label="Program Studi" required wire:model.live="form.study_program_id" :error="$errors->first('data.study_program_id')">
                            <option value="">Pilih program studi</option>
                            @foreach ($studyPrograms as $program)
                                <option value="{{ $program->id }}">{{ $program->name }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.select name="rev-major_id" label="Jurusan" :disabled="blank($form['study_program_id'] ?? null)" wire:model="form.major_id" :error="$errors->first('data.major_id')">
                            <option value="">Pilih jurusan (opsional)</option>
                            @foreach ($majors as $major)
                                <option value="{{ $major->id }}">{{ $major->name }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.input id="rev-phone" type="tel" label="Nomor HP" wire:model.blur="form.phone" :error="$errors->first('data.phone')" />
                        <x-ui.input id="rev-email" type="email" label="Email" wire:model.blur="form.email" :error="$errors->first('data.email')" />
                        <x-ui.textarea name="rev-address" label="Alamat" rows="2" class="md:col-span-2 xl:col-span-3" wire:model.blur="form.address" :error="$errors->first('data.address')" />
                    </div>
                @else
                    <p class="text-sm text-text-secondary">Data peserta tidak diminta untuk diperbaiki.</p>
                @endif
            </x-ui.card>

            <x-ui.card title="Dokumen Persyaratan">
                <ul class="space-y-4">
                    @foreach ($checklist as $item)
                        @php
                            $requirement = $item['requirement'];
                            $doc = $item['document'];
                            $status = $item['status'];
                            $replaceable = $record->canReplaceDocument($doc);
                            $pending = $documents[$requirement->id] ?? null;
                            $docError = $errors->first("documents.{$requirement->id}");
                            $docMimes = collect(explode(',', (string) $requirement->allowed_mimes))->map(fn ($m) => trim($m))->filter();
                        @endphp
                        <li class="rounded-xl border {{ $docError ? 'border-danger/50' : 'border-border' }} p-4 dark:border-slate-700" wire:key="rev-doc-{{ $requirement->id }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold">{{ $requirement->name }} @if ($requirement->is_required)<span class="text-danger">*</span>@endif</p>
                                    <p class="text-xs text-text-secondary">
                                        {{ $docMimes->map(fn ($m) => strtoupper($m))->implode(', ') ?: 'Semua format' }}
                                        @if ($requirement->max_size_kb) · Maks. {{ number_format($requirement->max_size_kb) }} KB @endif
                                    </p>
                                </div>
                                @if ($doc)
                                    <x-ui.badge :variant="$status->color()">{{ $status === $documentStatuses::Approved ? '✓ Disetujui' : $status->label() }}</x-ui.badge>
                                @else
                                    <x-ui.badge :variant="$requirement->is_required ? 'danger' : 'gray'">Belum Diupload</x-ui.badge>
                                @endif
                            </div>

                            @if ($doc)
                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-text-secondary">
                                    <span class="min-w-0 flex-1 truncate">{{ $doc->original_name }} · Versi {{ $doc->version }}</span>
                                    <button type="button" class="font-medium text-primary hover:underline"
                                        x-on:click="$dispatch('magang-preview', {{ $preview(route('magang.peserta.dokumen', $doc), $doc->original_name, $doc->mime_type) }})">Lihat</button>
                                </div>
                                @if (filled($doc->verification_notes) && $status !== $documentStatuses::Approved)
                                    <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm dark:bg-amber-950/30"><span class="font-medium">Catatan Verifikasi:</span> {{ $doc->verification_notes }}</p>
                                @endif
                            @endif

                            @if ($replaceable)
                                <div class="mt-3">
                                    @if ($pending)
                                        <div class="flex items-center gap-3 rounded-[var(--radius-md)] bg-slate-50 p-3 text-sm dark:bg-slate-900">
                                            <x-heroicon-o-document-check class="h-4 w-4 text-success" />
                                            <span class="min-w-0 flex-1 truncate">File baru siap dikirim</span>
                                            <button type="button" class="text-xs font-medium text-danger hover:underline" wire:click="clearDocument('{{ $requirement->id }}')">Batal</button>
                                        </div>
                                    @else
                                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-[var(--radius-md)] border border-dashed border-border px-3 py-3 text-sm text-text-secondary transition hover:border-primary/40 hover:bg-primary/5 dark:border-slate-700">
                                            <x-heroicon-o-cloud-arrow-up class="h-4 w-4 text-primary" />
                                            <span wire:loading.remove wire:target="documents.{{ $requirement->id }}">{{ $doc ? 'Upload Ulang (versi baru)' : 'Pilih file' }}</span>
                                            <span wire:loading wire:target="documents.{{ $requirement->id }}">Mengunggah...</span>
                                            <input type="file" class="sr-only" accept="{{ $docMimes->map(fn ($m) => '.'.$m)->implode(',') }}" wire:model="documents.{{ $requirement->id }}" />
                                        </label>
                                    @endif
                                </div>
                            @endif

                            @if ($docError)
                                <p class="ds-error">{{ $docError }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>

            <div class="sticky bottom-0 z-10 -mx-4 flex items-center justify-end gap-2 border-t border-border bg-white/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-[var(--radius-lg)] sm:border dark:border-slate-800 dark:bg-slate-900/95">
                <x-ui.button variant="ghost" :href="route('magang.peserta.show', $record)" wire:navigate>Batal</x-ui.button>
                @can('submitRevision', $record)
                    <x-ui.button type="submit" icon="heroicon-o-paper-airplane" wireTarget="submit">Kirim Perbaikan</x-ui.button>
                @endcan
            </div>
        </form>
    @endif

    @include('livewire.magang.partials.preview-modal')
</div>
