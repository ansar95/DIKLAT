<?php

namespace App\Livewire\Settings;

use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Services\Settings\LetterNumberSettingService;
use App\Services\Settings\LetterheadService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Pengaturan')]
class Index extends Component
{
    use InteractsWithToast;
    use WithFileUploads;
    use WithPageMeta;

    public string $title = 'Pengaturan';

    public string $description = 'Kelola kop surat dan format nomor surat izin.';

    public $letterhead = null;

    public string $letter_number_format = '';

    public string $letter_number_prefix = '';

    public int $letter_number_seq_padding = 4;

    public function mount(LetterNumberSettingService $letterNumberSettings): void
    {
        Gate::authorize('settings.view');

        $settings = $letterNumberSettings->all();
        $this->letter_number_format = $settings['format'];
        $this->letter_number_prefix = $settings['prefix'];
        $this->letter_number_seq_padding = $settings['sequence_padding'];
    }

    public function render(LetterheadService $letterheadService, LetterNumberSettingService $letterNumberSettings)
    {
        $maxKb = (int) config('diklat.letter.letterhead_max_kb', 2048);

        return view('livewire.settings.index', [
            'institution' => config('diklat.institution'),
            'hasLetterhead' => $letterheadService->hasLetterhead(),
            'letterheadUrl' => $letterheadService->url(),
            'letterheadPath' => $letterheadService->path(),
            'canUpdate' => Gate::allows('settings.update'),
            'proofMaxMb' => max(1, (int) ceil($maxKb / 1024)),
            'letterNumberPreview' => $letterNumberSettings->preview(
                $this->letter_number_format,
                $this->letter_number_prefix,
                $this->letter_number_seq_padding,
            ),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function updatedLetterhead(): void
    {
        $maxKb = (int) config('diklat.letter.letterhead_max_kb', 2048);

        $this->validate([
            'letterhead' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.$maxKb],
        ], [
            'letterhead.image' => 'Kop surat harus berupa gambar.',
            'letterhead.mimes' => 'Format kop surat harus JPG, JPEG, atau PNG.',
            'letterhead.max' => 'Ukuran kop surat maksimal '.$maxKb.' KB.',
        ]);
    }

    public function saveLetterhead(LetterheadService $service): void
    {
        Gate::authorize('settings.update');

        if (! $this->letterhead) {
            $this->addError('letterhead', 'Pilih file kop surat terlebih dahulu.');

            return;
        }

        $maxKb = (int) config('diklat.letter.letterhead_max_kb', 2048);
        $this->validate([
            'letterhead' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:'.$maxKb],
        ]);

        try {
            $service->store($this->letterhead);
            $this->letterhead = null;
            $this->toastSuccess('Kop surat berhasil disimpan. Surat izin baru akan memakai kop ini.');
        } catch (\Throwable $e) {
            $this->toastError($e->getMessage());
        }
    }

    public function removeLetterhead(LetterheadService $service): void
    {
        Gate::authorize('settings.update');

        try {
            $service->remove();
            $this->letterhead = null;
            $this->toastSuccess('Kop surat dihapus. Surat izin baru memakai header teks institusi.');
        } catch (\Throwable $e) {
            $this->toastError($e->getMessage());
        }
    }

    public function saveLetterNumberFormat(LetterNumberSettingService $service): void
    {
        Gate::authorize('settings.update');

        $validated = $this->validate([
            'letter_number_format' => ['required', 'string', 'max:120'],
            'letter_number_prefix' => ['required', 'string', 'max:50'],
            'letter_number_seq_padding' => ['required', 'integer', 'min:1', 'max:8'],
        ], [
            'letter_number_format.required' => 'Format nomor surat wajib diisi.',
            'letter_number_prefix.required' => 'Prefix nomor surat wajib diisi.',
            'letter_number_seq_padding.min' => 'Panjang urutan minimal 1 digit.',
            'letter_number_seq_padding.max' => 'Panjang urutan maksimal 8 digit.',
        ], [
            'letter_number_format' => 'Format nomor surat',
            'letter_number_prefix' => 'Prefix',
            'letter_number_seq_padding' => 'Panjang nomor urut',
        ]);

        if (! str_contains($validated['letter_number_format'], '{SEQ}')) {
            $this->addError('letter_number_format', 'Format harus mengandung placeholder {SEQ}.');

            return;
        }

        $saved = $service->save([
            'format' => $validated['letter_number_format'],
            'prefix' => $validated['letter_number_prefix'],
            'sequence_padding' => $validated['letter_number_seq_padding'],
        ]);

        $this->letter_number_format = $saved['format'];
        $this->letter_number_prefix = $saved['prefix'];
        $this->letter_number_seq_padding = $saved['sequence_padding'];

        $this->toastSuccess('Format nomor surat disimpan. Berlaku untuk surat yang diterbitkan setelah ini.');
    }

    public function resetLetterNumberFormat(LetterNumberSettingService $service): void
    {
        Gate::authorize('settings.update');

        $defaults = [
            'format' => (string) config('diklat.letter.format', '{PREFIX}/SRT/{SERVICE}/{YEAR}/{SEQ}'),
            'prefix' => (string) config('diklat.letter.prefix', 'DIKLAT'),
            'sequence_padding' => (int) config('diklat.letter.sequence_padding', 4),
        ];

        $saved = $service->save($defaults);
        $this->letter_number_format = $saved['format'];
        $this->letter_number_prefix = $saved['prefix'];
        $this->letter_number_seq_padding = $saved['sequence_padding'];

        $this->toastSuccess('Format nomor surat dikembalikan ke default sistem.');
    }
}
