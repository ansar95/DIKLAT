<div>
    <x-ui.form wire:submit="save" class="ds-stack">
        <div class="ds-grid-2">
            <x-ui.input
                label="Nama Lengkap"
                name="fullName"
                wire:model.live.debounce.400ms="fullName"
                placeholder="Contoh: Andi Pratama"
                hint="Minimal 3 karakter"
                :error="$errors->first('fullName')"
                required
            />

            <x-ui.input
                label="Email"
                name="email"
                type="email"
                wire:model.live.debounce.400ms="email"
                placeholder="nama@institusi.ac.id"
                hint="Gunakan email aktif"
                :error="$errors->first('email')"
                required
            />
        </div>

        <x-ui.select
            label="Jenis Pengajuan"
            name="applicationType"
            wire:model.live="applicationType"
            placeholder="Pilih jenis pengajuan"
            hint="Pilih sesuai keperluan izin"
            :error="$errors->first('applicationType')"
            required
        >
            <option value="research_permit">Izin Penelitian</option>
            <option value="data_collection_permit">Izin Pengambilan Data</option>
        </x-ui.select>

        <x-ui.textarea
            label="Catatan"
            name="notes"
            wire:model.live.debounce.500ms="notes"
            placeholder="Tambahkan catatan pendukung (opsional)"
            hint="Maksimal 500 karakter"
            :error="$errors->first('notes')"
            :rows="4"
        />

        <x-ui.file-upload
            label="Dokumen Pendukung"
            name="document"
            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
            wire:model="document"
            hint="Maksimal 5 MB"
            :error="$errors->first('document')"
        />

        @if ($document)
            <x-ui.file-preview
                :name="$document->getClientOriginalName()"
                :size="$document->getSize()"
                :type="$document->getMimeType()"
            />
        @endif

        <x-ui.checkbox
            label="Saya menyetujui ketentuan pengajuan DIKLAT"
            name="agree"
            wire:model.live="agree"
            :error="$errors->first('agree')"
        />

        <div class="flex flex-wrap items-center gap-2 pt-2">
            <x-ui.button type="submit" wireTarget="save" icon="heroicon-o-check">
                Validasi Form
            </x-ui.button>
            <x-ui.button type="button" variant="outline" wire:click="$refresh">
                Reset Tampilan
            </x-ui.button>
        </div>
    </x-ui.form>
</div>
