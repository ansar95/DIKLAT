<div>
    <x-layout.page-header :title="$title" :description="$description" :breadcrumbs="[['label' => 'Profil']]" />

    <x-ui.card>
        <form wire:submit="save" class="mx-auto max-w-3xl space-y-5">
            <div class="flex items-center gap-4">
                <x-ui.avatar :name="$isPemohon ? $full_name : $user->name" :src="$user->avatarUrl()" size="xl" />
                <div>
                    <p class="font-semibold">{{ $isPemohon ? $full_name : $user->name }}</p>
                    <p class="text-sm text-text-secondary">{{ $isPemohon ? $email : $user->email }}</p>
                    @if ($isPemohon && $nim)
                        <p class="mt-1 text-xs text-text-secondary">NIM: {{ $nim }}</p>
                    @endif
                </div>
            </div>

            <x-ui.file-upload label="Avatar" wire:model="avatar" :error="$errors->first('avatar')" />
            <x-ui.checkbox label="Hapus avatar saat ini" wire:model="remove_avatar" />

            @if ($isPemohon)
                <div>
                    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-text-secondary">Data Diri</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-ui.input label="Nama Lengkap" wire:model="full_name" required :error="$errors->first('full_name')" />
                        </div>
                        <x-ui.input label="NIM" wire:model="nim" required :error="$errors->first('nim')" />
                        <x-ui.input label="Nomor HP" wire:model="phone" required :error="$errors->first('phone')" />
                        <div class="sm:col-span-2">
                            <x-ui.input label="Email" type="email" wire:model="email" required :error="$errors->first('email')" />
                        </div>
                        <x-ui.input label="Tempat Lahir" wire:model="birth_place" required :error="$errors->first('birth_place')" />
                        <x-ui.input label="Tanggal Lahir" type="date" wire:model="birth_date" required :error="$errors->first('birth_date')" />
                        <div class="sm:col-span-2">
                            <x-ui.select label="Jenis Kelamin" wire:model="gender" required :error="$errors->first('gender')">
                                <option value="">Pilih jenis kelamin</option>
                                @foreach ($genders as $item)
                                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                                @endforeach
                            </x-ui.select>
                        </div>
                    </div>
                </div>

                <div class="border-t border-border pt-5 dark:border-slate-800">
                    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-text-secondary">Data Akademik</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-ui.select label="Asal Kampus" wire:model.live="campus_id" required :error="$errors->first('campus_id')">
                                <option value="">Pilih kampus</option>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}">{{ $campus->name }}</option>
                                @endforeach
                            </x-ui.select>
                        </div>
                        <x-ui.select label="Program Studi" wire:model.live="study_program_id" required :error="$errors->first('study_program_id')" :disabled="! $campus_id">
                            <option value="">Pilih program studi</option>
                            @foreach ($studyPrograms as $program)
                                <option value="{{ $program->id }}">{{ $program->name }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.select label="Jurusan" wire:model="major_id" required :error="$errors->first('major_id')" :disabled="! $study_program_id">
                            <option value="">Pilih jurusan</option>
                            @foreach ($majors as $major)
                                <option value="{{ $major->id }}">{{ $major->name }}</option>
                            @endforeach
                        </x-ui.select>
                        <div class="sm:col-span-2">
                            <x-ui.textarea label="Alamat Domisili" wire:model="domicile_address" required :error="$errors->first('domicile_address')" rows="3" />
                        </div>
                    </div>
                </div>
            @else
                <x-ui.input label="Nama" wire:model="name" required :error="$errors->first('name')" />
                <x-ui.input label="Nomor HP" wire:model="phone" :error="$errors->first('phone')" />
            @endif

            <x-ui.toggle label="Notifikasi Email" wire:model="email_notifications" :checked="$email_notifications" />

            <div class="border-t border-border pt-5 dark:border-slate-800">
                <p class="mb-3 text-sm font-medium text-text-primary dark:text-white">Ubah Password (opsional)</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input label="Password Baru" type="password" wire:model="password" :error="$errors->first('password')" autocomplete="new-password" />
                    <x-ui.input label="Konfirmasi Password" type="password" wire:model="password_confirmation" autocomplete="new-password" />
                </div>
            </div>

            <div class="flex justify-end">
                <x-ui.button type="submit" wire:loading.attr="disabled">Simpan Profil</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
