@props([
    'options' => [],
    'showAudit' => false,
    'showSearch' => true,
    'showType' => true,
])

<x-ui.card class="mb-4 print:hidden" title="Filter Laporan" subtitle="Sesuaikan rentang data laporan">
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
        <x-ui.select label="Periode" wire:model.live="period">
            @foreach ($options['periods'] ?? [] as $item)
                <option value="{{ $item['value'] }}">{{ $item['label'] }}</option>
            @endforeach
        </x-ui.select>

        @if ($period === 'custom')
            <x-ui.input label="Mulai" type="date" wire:model.live="period_start" />
            <x-ui.input label="Selesai" type="date" wire:model.live="period_end" />
        @endif

        @if ($showType)
            <x-ui.select label="Jenis Layanan" wire:model.live="type">
                <option value="">Semua jenis</option>
                @foreach ($options['types'] ?? [] as $item)
                    <option value="{{ $item['value'] }}">{{ $item['label'] }}</option>
                @endforeach
            </x-ui.select>
        @endif

        <x-ui.select label="Status Permohonan" wire:model.live="status">
            <option value="">Semua status</option>
            @foreach ($options['statuses'] ?? [] as $item)
                <option value="{{ $item['value'] }}">{{ $item['label'] }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select label="Kampus" wire:model.live="campus_id">
            <option value="">Semua kampus</option>
            @foreach ($options['campuses'] ?? [] as $item)
                <option value="{{ $item->id }}">{{ $item->name }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select label="Program Studi" wire:model.live="study_program_id">
            <option value="">Semua program studi</option>
            @foreach ($options['studyPrograms'] ?? [] as $item)
                <option value="{{ $item->id }}">{{ $item->name }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select label="Jurusan" wire:model.live="major_id">
            <option value="">Semua jurusan</option>
            @foreach ($options['majors'] ?? [] as $item)
                <option value="{{ $item->id }}">{{ $item->name }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select label="Jenjang Pendidikan" wire:model.live="education_level_id">
            <option value="">Semua jenjang</option>
            @foreach ($options['educationLevels'] ?? [] as $item)
                <option value="{{ $item->id }}">{{ $item->name }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select label="Unit Tujuan" wire:model.live="hospital_unit_id">
            <option value="">Semua unit</option>
            @foreach ($options['hospitalUnits'] ?? [] as $item)
                <option value="{{ $item->id }}">{{ $item->name }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select label="Petugas Verifikator" wire:model.live="verified_by">
            <option value="">Semua petugas</option>
            @foreach ($options['verifiers'] ?? [] as $item)
                <option value="{{ $item->id }}">{{ $item->name }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select label="Penandatangan Surat" wire:model.live="signatory_id">
            <option value="">Semua penandatangan</option>
            @foreach ($options['signatories'] ?? [] as $item)
                <option value="{{ $item->id }}">{{ $item->name }}</option>
            @endforeach
        </x-ui.select>

        @if ($showAudit)
            <x-ui.select label="Modul Audit" wire:model.live="module">
                @foreach ($options['auditModules'] ?? [] as $item)
                    <option value="{{ $item['value'] }}">{{ $item['label'] }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.select label="Pengguna" wire:model.live="user_id">
                <option value="">Semua pengguna</option>
                @foreach ($users ?? [] as $item)
                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.input label="Tipe Aktivitas" wire:model.live.debounce.400ms="activity_type" placeholder="Filter tipe aktivitas..." />
        @endif

        @if ($showSearch)
            <div class="md:col-span-2 xl:col-span-3 2xl:col-span-2">
                <x-ui.search-box placeholder="Cari nomor registrasi, pemohon, judul..." wire:model.live.debounce.400ms="search" />
            </div>
        @endif
    </div>

    <div class="mt-4 flex justify-end">
        <x-ui.button variant="outline" icon="heroicon-o-arrow-path" wire:click="resetFilters">Reset Filter</x-ui.button>
    </div>
</x-ui.card>
