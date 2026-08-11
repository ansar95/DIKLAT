<div class="landing-auth-shell">
    <div class="landing-bg-base"></div>
    <div class="landing-bg-gradient landing-drift"></div>
    <div class="landing-bg-fade"></div>

    <div class="landing-auth-center landing-fade-up">
        <div class="landing-auth-top">
            <a href="{{ route('home') }}" class="landing-auth-brand" wire:navigate>
                <span class="landing-mark">RD</span>
                <span>DIKLAT RSUD Daya</span>
            </a>
            <a href="{{ route('login') }}" class="landing-link-muted" wire:navigate>
                Masuk
            </a>
        </div>

        <div class="landing-auth-card">
            <h2>Buat Akun Pemohon</h2>
            <p class="landing-auth-desc">
                Lengkapi data diri untuk mendaftar layanan izin penelitian / pengambilan data.
            </p>

            <form wire:submit="register" class="mt-6 space-y-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-ui.input
                            label="Nama Lengkap"
                            wire:model="full_name"
                            autocomplete="name"
                            required
                            :error="$errors->first('full_name')"
                        />
                    </div>

                    <x-ui.input
                        label="NIM"
                        wire:model="nim"
                        required
                        :error="$errors->first('nim')"
                    />

                    <x-ui.input
                        label="No. HP"
                        wire:model="phone"
                        autocomplete="tel"
                        required
                        :error="$errors->first('phone')"
                    />

                    <div class="sm:col-span-2">
                        <x-ui.input
                            label="Email"
                            type="email"
                            wire:model="email"
                            autocomplete="email"
                            required
                            :error="$errors->first('email')"
                        />
                    </div>

                    <x-ui.input
                        label="Tempat Lahir"
                        wire:model="birth_place"
                        required
                        :error="$errors->first('birth_place')"
                    />

                    <x-ui.input
                        label="Tanggal Lahir"
                        type="date"
                        wire:model="birth_date"
                        required
                        :error="$errors->first('birth_date')"
                    />

                    <div class="sm:col-span-2">
                        <x-ui.select label="Jenis Kelamin" wire:model="gender" required :error="$errors->first('gender')">
                            <option value="">Pilih jenis kelamin</option>
                            @foreach ($genders as $item)
                                <option value="{{ $item->value }}">{{ $item->label() }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div class="sm:col-span-2">
                        <x-ui.select label="Asal Kampus" wire:model.live="campus_id" required :error="$errors->first('campus_id')">
                            <option value="">Pilih kampus</option>
                            @foreach ($campuses as $campus)
                                <option value="{{ $campus->id }}">{{ $campus->name }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <x-ui.select label="Program Studi" wire:model.live="study_program_id" required :error="$errors->first('study_program_id')" :disabled="! $campus_id">
                        <option value="">{{ $campus_id ? 'Pilih program studi' : 'Pilih kampus terlebih dahulu' }}</option>
                        @foreach ($studyPrograms as $program)
                            <option value="{{ $program->id }}">{{ $program->name }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select label="Jurusan" wire:model="major_id" required :error="$errors->first('major_id')" :disabled="! $study_program_id">
                        <option value="">{{ $study_program_id ? 'Pilih jurusan' : 'Pilih program studi terlebih dahulu' }}</option>
                        @foreach ($majors as $major)
                            <option value="{{ $major->id }}">{{ $major->name }}</option>
                        @endforeach
                    </x-ui.select>

                    <div class="sm:col-span-2">
                        <x-ui.textarea
                            label="Alamat Domisili"
                            wire:model="domicile_address"
                            rows="3"
                            required
                            :error="$errors->first('domicile_address')"
                        />
                    </div>

                    <x-ui.input
                        label="Password"
                        type="password"
                        wire:model="password"
                        autocomplete="new-password"
                        required
                        :error="$errors->first('password')"
                    />

                    <x-ui.input
                        label="Konfirmasi Password"
                        type="password"
                        wire:model="password_confirmation"
                        autocomplete="new-password"
                        required
                    />
                </div>

                <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="register">
                    <span wire:loading.remove wire:target="register">Daftar Sekarang</span>
                    <span wire:loading wire:target="register">Memproses...</span>
                </x-ui.button>
            </form>

            <div class="landing-auth-footer-links">
                Sudah punya akun?
                <a href="{{ route('login') }}" wire:navigate>Masuk</a>
            </div>
        </div>

        <p class="landing-auth-back">
            <a href="{{ route('home') }}" wire:navigate>← Kembali ke beranda</a>
        </p>
    </div>
</div>
