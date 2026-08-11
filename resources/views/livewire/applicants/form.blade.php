<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pemohon', 'url' => route('applicants.index')],
            ['label' => $applicantId ? 'Ubah' : 'Tambah'],
        ]"
    >
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('applicants.index')">Kembali</x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.card class="mb-6">
        <x-ui.wizard-step
            :steps="['Data Pribadi', 'Data Pendidikan', 'Kontak', 'Pas Foto']"
            :current="$step"
        />
    </x-ui.card>

    <x-ui.card>
        <form wire:submit="save" class="ds-stack-lg">
            @if ($step === 1)
                <div class="ds-grid-2">
                    <x-ui.input label="Nama Lengkap" wire:model="full_name" required :error="$errors->first('full_name')" />
                    <x-ui.input label="Tempat Lahir" wire:model="birth_place" required :error="$errors->first('birth_place')" />
                    <x-ui.date-picker label="Tanggal Lahir" wire:model="birth_date" required :error="$errors->first('birth_date')" />
                    <div>
                        <p class="ds-label">Jenis Kelamin <span class="text-danger">*</span></p>
                        <div class="mt-2 flex flex-wrap gap-4">
                            @foreach ($genders as $item)
                                <x-ui.radio
                                    :label="$item->label()"
                                    name="gender"
                                    :value="$item->value"
                                    wire:model="gender"
                                />
                            @endforeach
                        </div>
                        @error('gender') <p class="ds-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endif

            @if ($step === 2)
                <div class="ds-grid-2">
                    <x-ui.select label="Asal Kampus" wire:model.live="campus_id" required :error="$errors->first('campus_id')">
                        <option value="">Pilih kampus</option>
                        @foreach ($campuses as $campus)
                            <option value="{{ $campus->id }}">{{ $campus->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select label="Jenjang Pendidikan" wire:model="education_level_id" required :error="$errors->first('education_level_id')">
                        <option value="">Pilih jenjang</option>
                        @foreach ($educationLevels as $level)
                            <option value="{{ $level->id }}">{{ $level->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select label="Program Studi" wire:model.live="study_program_id" required :error="$errors->first('study_program_id')">
                        <option value="">Pilih program studi</option>
                        @foreach ($studyPrograms as $program)
                            <option value="{{ $program->id }}">{{ $program->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select label="Jurusan" wire:model="major_id" required :error="$errors->first('major_id')">
                        <option value="">Pilih jurusan</option>
                        @foreach ($majors as $major)
                            <option value="{{ $major->id }}">{{ $major->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
            @endif

            @if ($step === 3)
                <div class="ds-grid-2">
                    <x-ui.input label="Email" type="email" wire:model="email" required :error="$errors->first('email')" />
                    <x-ui.input label="Nomor Handphone" wire:model="phone" required hint="Contoh: 081234567890" :error="$errors->first('phone')" />
                    <x-ui.textarea label="Alamat Domisili / Saat Ini" wire:model="domicile_address" required :rows="3" :error="$errors->first('domicile_address')" />
                    <x-ui.textarea label="Alamat Sesuai KTP" wire:model="identity_address" required :rows="3" :error="$errors->first('identity_address')" />
                    <x-ui.toggle label="Status Aktif" wire:model="is_active" description="Pemohon aktif dapat digunakan pada pengajuan." />
                    <x-ui.textarea label="Catatan Internal" wire:model="internal_notes" hint="Hanya terlihat oleh admin." :rows="3" :error="$errors->first('internal_notes')" />
                </div>
            @endif

            @if ($step === 4)
                <div class="grid gap-6 lg:grid-cols-2">
                    <div>
                        <x-ui.file-upload
                            label="Pas Foto"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            wire:model="photo"
                            :hint="'Format JPG/JPEG/PNG. Maksimal '.$maxUploadKb.' KB.'"
                            :error="$errors->first('photo')"
                        />
                        <div class="mt-3 flex flex-wrap gap-2">
                            @if ($photo || $existingPhotoUrl)
                                <x-ui.button type="button" size="sm" variant="danger" wire:click="clearPhoto">Hapus Foto</x-ui.button>
                            @endif
                        </div>
                        <div wire:loading wire:target="photo" class="mt-3">
                            <x-ui.spinner size="sm" /> <span class="ds-caption">Mengunggah preview...</span>
                        </div>
                    </div>
                    <div class="flex flex-col items-center justify-center rounded-[var(--radius-lg)] border border-dashed border-border bg-slate-50/70 p-6 dark:border-slate-800 dark:bg-slate-900/40">
                        @if ($photo)
                            <img src="{{ $photo->temporaryUrl() }}" alt="Preview pas foto" class="h-48 w-40 rounded-xl object-cover shadow-soft">
                            <p class="mt-3 text-sm font-medium">Preview foto baru</p>
                        @elseif ($existingPhotoUrl && ! $remove_photo)
                            <img src="{{ $existingPhotoUrl }}" alt="Pas foto saat ini" class="h-48 w-40 rounded-xl object-cover shadow-soft">
                            <p class="mt-3 text-sm font-medium">Pas foto saat ini</p>
                        @else
                            <x-ui.empty-state
                                title="Belum ada foto"
                                description="Unggah pas foto pemohon pada panel kiri."
                                icon="heroicon-o-camera"
                            />
                        @endif
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-5 dark:border-slate-800">
                <div>
                    @if ($step > 1)
                        <x-ui.button type="button" variant="outline" wire:click="previousStep">Sebelumnya</x-ui.button>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($step < 4)
                        <x-ui.button type="button" wire:click="nextStep">Lanjut</x-ui.button>
                    @else
                        <x-ui.button type="submit" wireTarget="save" icon="heroicon-o-check">
                            {{ $applicantId ? 'Simpan Perubahan' : 'Simpan Pemohon' }}
                        </x-ui.button>
                    @endif
                </div>
            </div>
        </form>
    </x-ui.card>
</div>
