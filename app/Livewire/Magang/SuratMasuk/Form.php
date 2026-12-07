<?php

namespace App\Livewire\Magang\SuratMasuk;

use App\Actions\Magang\SaveMagangSuratMasukAction;
use App\Http\Requests\Magang\SaveMagangSuratMasukRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangSuratMasuk;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\Major;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\StudyProgram;
use App\Services\Magang\MagangSuratMasukService;
use App\Support\Enums\Gender;
use App\Support\Enums\MagangPesertaStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Surat Masuk Magang')]
class Form extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithFileUploads;
    use WithPageMeta;

    protected const PARTICIPANT_FIELDS = [
        'id', 'full_name', 'nim', 'birth_place', 'birth_date', 'gender', 'address',
        'phone', 'email', 'education_level_id', 'study_program_id', 'major_id',
    ];

    public string $title = 'Tambah Surat Masuk';

    public string $description = 'Catat surat masuk dari institusi beserta daftar mahasiswa yang diajukan untuk magang.';

    public ?string $suratId = null;

    public string $letter_number = '';

    public string $letter_date = '';

    public string $received_date = '';

    public string $campus_id = '';

    public string $subject = '';

    public string $notes = '';

    public $letter_file = null;

    public ?string $existingFileName = null;

    /** @var list<array<string, mixed>> */
    public array $participants = [];

    /** @var array<string, array<string, mixed>> */
    public array $documents = [];

    /** @var array<string, array<string, array<string, mixed>>> */
    public array $existingDocuments = [];

    public ?string $focusKey = null;

    public function mount(?string $suratMasuk = null): void
    {
        if ($suratMasuk === null) {
            Gate::authorize('create', MagangSuratMasuk::class);

            $this->received_date = today()->toDateString();
            $this->addParticipant(notify: false);

            return;
        }

        $record = app(MagangSuratMasukService::class)->find($suratMasuk);
        Gate::authorize('update', $record);

        $this->suratId = $record->id;
        $this->title = 'Ubah Surat Masuk';
        $this->description = 'Perbarui data surat masuk, peserta, dan dokumen persyaratan.';
        $this->letter_number = (string) $record->letter_number;
        $this->letter_date = (string) $record->letter_date?->toDateString();
        $this->received_date = (string) $record->received_date?->toDateString();
        $this->campus_id = (string) $record->campus_id;
        $this->subject = (string) $record->subject;
        $this->notes = (string) $record->notes;
        $this->existingFileName = $record->file_original_name ?: null;

        foreach ($record->peserta as $peserta) {
            $key = $this->newKey();

            $this->participants[] = [
                'key' => $key,
                'id' => $peserta->id,
                'registration_number' => $peserta->registration_number,
                'status_label' => $peserta->status?->label(),
                'status_color' => $peserta->status?->color(),
                'locked' => $peserta->isLockedForRegistrationEdit(),
                'data_locked' => ! $peserta->canEditData() || $peserta->isLockedForRegistrationEdit(),
                'revision' => $peserta->status === MagangPesertaStatus::RevisionRequired,
                'full_name' => (string) $peserta->full_name,
                'nim' => (string) $peserta->nim,
                'birth_place' => (string) $peserta->birth_place,
                'birth_date' => (string) $peserta->birth_date?->toDateString(),
                'gender' => (string) $peserta->gender?->value,
                'address' => (string) $peserta->address,
                'phone' => (string) $peserta->phone,
                'email' => (string) $peserta->email,
                'education_level_id' => (string) $peserta->education_level_id,
                'study_program_id' => (string) $peserta->study_program_id,
                'major_id' => (string) $peserta->major_id,
            ];

            foreach ($peserta->dokumenAktif as $dokumen) {
                $this->existingDocuments[$key][$dokumen->service_requirement_id] = [
                    'id' => $dokumen->id,
                    'name' => $dokumen->original_name,
                    'version' => $dokumen->version,
                    'status_label' => $dokumen->statusOrPending()->label(),
                    'status_color' => $dokumen->statusOrPending()->color(),
                    'replaceable' => ! $peserta->isLockedForRegistrationEdit() && $peserta->canReplaceDocument($dokumen),
                ];
            }

            if (request()->query('peserta') === $peserta->id) {
                $this->focusKey = $key;
            }
        }

        if (request()->boolean('tambah-peserta') || $this->participants === []) {
            $this->addParticipant(notify: false);
            $this->focusKey = $this->participants[array_key_last($this->participants)]['key'];
        }
    }

    public function render()
    {
        $programIds = collect($this->participants)->pluck('study_program_id')->filter()->unique()->values();

        return view('livewire.magang.surat-masuk.form', [
            'campuses' => Campus::query()->active()->orderBy('name')->get(['id', 'name']),
            'educationLevels' => EducationLevel::query()->active()->orderBy('sort_order')->get(['id', 'name']),
            'studyPrograms' => $this->campus_id !== ''
                ? StudyProgram::query()->where('campus_id', $this->campus_id)->active()->orderBy('name')->get(['id', 'name'])
                : collect(),
            'majorsByProgram' => $programIds->isNotEmpty()
                ? Major::query()->whereIn('study_program_id', $programIds)->active()->orderBy('name')->get(['id', 'name', 'study_program_id'])->groupBy('study_program_id')
                : collect(),
            'requirements' => $this->requirements(),
            'genders' => Gender::cases(),
            'letterMimes' => (array) config('diklat.magang.letter_mimes', []),
            'maxKb' => (int) config('diklat.uploads.max_kb', 2048),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function addParticipant(bool $notify = true): void
    {
        $key = $this->newKey();

        $this->participants[] = [
            'key' => $key,
            'id' => null,
            'registration_number' => null,
            'status_label' => null,
            'status_color' => null,
            'locked' => false,
            'data_locked' => false,
            'revision' => false,
            'full_name' => '',
            'nim' => '',
            'birth_place' => '',
            'birth_date' => '',
            'gender' => '',
            'address' => '',
            'phone' => '',
            'email' => '',
            'education_level_id' => '',
            'study_program_id' => '',
            'major_id' => '',
        ];

        $this->focusKey = $key;

        if ($notify) {
            $this->dispatch('magang-participant-added', key: $key);
        }
    }

    public function removeParticipant(int $index): void
    {
        if (! isset($this->participants[$index])) {
            return;
        }

        if (! empty($this->participants[$index]['locked'])) {
            $this->toastWarning('Tidak dapat dihapus', 'Peserta sudah diproses verifikasi.');

            return;
        }

        if (count($this->participants) <= 1) {
            $this->toastWarning('Minimal satu peserta', 'Surat masuk harus memiliki minimal satu peserta magang.');

            return;
        }

        $key = $this->participants[$index]['key'];
        unset($this->participants[$index], $this->documents[$key], $this->existingDocuments[$key]);
        $this->participants = array_values($this->participants);
        $this->resetValidation();
    }

    public function updatedCampusId(): void
    {
        $validIds = $this->campus_id !== ''
            ? StudyProgram::query()->where('campus_id', $this->campus_id)->pluck('id')->all()
            : [];

        foreach ($this->participants as $index => $participant) {
            if (! empty($participant['data_locked'])) {
                continue;
            }

            if ($participant['study_program_id'] !== '' && ! in_array($participant['study_program_id'], $validIds, true)) {
                $this->participants[$index]['study_program_id'] = '';
                $this->participants[$index]['major_id'] = '';
            }
        }
    }

    public function updatedParticipants(mixed $value, string $key): void
    {
        if (str_ends_with($key, '.study_program_id')) {
            $index = (int) Str::before($key, '.');
            $this->participants[$index]['major_id'] = '';
        }
    }

    public function updatedLetterFile(): void
    {
        $this->resetErrorBag('letter_file');

        $request = new SaveMagangSuratMasukRequest;
        $rules = array_values(array_filter(
            $request->rules()['letter_file'],
            fn ($rule) => ! in_array($rule, ['required', 'nullable'], true),
        ));

        $validator = Validator::make(
            ['letter_file' => $this->letter_file],
            ['letter_file' => $rules],
            $request->messages(),
            $request->attributes(),
        );

        if ($validator->fails()) {
            $this->letter_file = null;
            $this->addError('letter_file', $validator->errors()->first('letter_file'));
        }
    }

    public function updatedDocuments(mixed $value, string $key): void
    {
        [$rowKey, $requirementId] = array_pad(explode('.', $key, 2), 2, null);
        $requirement = $this->requirements()->firstWhere('id', $requirementId);
        $errorKey = "documents.{$rowKey}.{$requirementId}";

        $this->resetErrorBag($errorKey);

        if (! $requirement) {
            unset($this->documents[$rowKey][$requirementId]);

            return;
        }

        if (($this->existingDocuments[$rowKey][$requirementId]['replaceable'] ?? true) === false) {
            unset($this->documents[$rowKey][$requirementId]);
            $this->addError($errorKey, '"'.$requirement->name.'" sudah diverifikasi dan tidak dapat diganti.');

            return;
        }

        $rules = ['file'];
        $mimes = collect(explode(',', (string) $requirement->allowed_mimes))->map(fn ($m) => trim($m))->filter()->implode(',');

        if ($mimes !== '') {
            $rules[] = 'mimes:'.$mimes;
        }

        if ((int) $requirement->max_size_kb > 0) {
            $rules[] = 'max:'.(int) $requirement->max_size_kb;
        }

        $validator = Validator::make(['file' => $value], ['file' => $rules], [
            'file.file' => 'File tidak valid.',
            'file.mimes' => '"'.$requirement->name.'" harus berformat: :values.',
            'file.max' => '"'.$requirement->name.'" maksimal :max KB.',
        ]);

        if ($validator->fails()) {
            unset($this->documents[$rowKey][$requirementId]);
            $this->addError($errorKey, $validator->errors()->first('file'));
        }
    }

    public function clearDocument(string $rowKey, string $requirementId): void
    {
        unset($this->documents[$rowKey][$requirementId]);
        $this->resetErrorBag("documents.{$rowKey}.{$requirementId}");
    }

    public function clearLetterFile(): void
    {
        $this->letter_file = null;
        $this->resetErrorBag('letter_file');
    }

    public function save(SaveMagangSuratMasukAction $action): void
    {
        $existing = $this->suratId ? MagangSuratMasuk::query()->findOrFail($this->suratId) : null;
        $existing ? Gate::authorize('update', $existing) : Gate::authorize('create', MagangSuratMasuk::class);

        $this->resetValidation();

        $payload = [
            'letter_number' => $this->letter_number,
            'letter_date' => $this->letter_date,
            'received_date' => $this->received_date,
            'campus_id' => $this->campus_id,
            'subject' => $this->subject,
            'notes' => $this->notes,
            'has_existing_file' => $existing !== null && filled($existing->file_path),
            'letter_file' => $this->letter_file,
            'participants' => array_map(
                fn (array $participant) => array_map(
                    fn ($value) => $value === '' ? null : $value,
                    array_intersect_key($participant, array_flip(self::PARTICIPANT_FIELDS)),
                ),
                $this->participants,
            ),
        ];

        try {
            $validated = $this->validateFormRequest(SaveMagangSuratMasukRequest::class, $payload);

            $documents = array_map(
                fn (array $participant) => array_filter($this->documents[$participant['key']] ?? []),
                $this->participants,
            );

            $surat = $action->execute($this->suratId, $validated, $this->letter_file, $documents);
        } catch (ValidationException $e) {
            $this->setErrorBag($this->remapErrors($e->errors()));
            $this->toastError('Data belum lengkap', 'Periksa kembali isian yang ditandai merah.');

            return;
        }

        $this->toastSuccess($existing ? 'Surat masuk berhasil diperbarui.' : 'Surat masuk dan peserta berhasil disimpan.');
        $this->redirect(route('magang.surat-masuk.show', $surat->id), navigate: true);
    }

    /**
     * @return Collection<int, ServiceRequirement>
     */
    protected function requirements(): Collection
    {
        return app(MagangSuratMasukService::class)->requirements();
    }

    /**
     * Error dokumen dari service memakai indeks peserta; form memakai kunci baris yang stabil.
     *
     * @param  array<string, list<string>>  $errors
     */
    protected function remapErrors(array $errors): MessageBag
    {
        $bag = new MessageBag;

        foreach ($errors as $key => $messages) {
            if (preg_match('/^participants\.(\d+)\.documents\.(.+)$/', $key, $match)) {
                $rowKey = $this->participants[(int) $match[1]]['key'] ?? null;
                $key = $rowKey ? "documents.{$rowKey}.{$match[2]}" : 'participants';
            }

            foreach ((array) $messages as $message) {
                $bag->add($key, $message);
            }
        }

        return $bag;
    }

    protected function newKey(): string
    {
        return 'p'.Str::lower(Str::random(10));
    }
}
